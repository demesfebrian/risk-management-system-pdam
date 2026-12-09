import { useForm } from '@inertiajs/react';
import { Plus, Siren } from 'lucide-react';
import { useState } from 'react';
import { Field } from '@/components/form-field';
import { EmptyState, FilterBar, useListFilters } from '@/components/list-filters';
import { ActiveCheckbox, FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';

type TypeRow = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    isActive: boolean;
    used: number;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type Props = {
    filters: { search: string };
    types: TypeRow[];
    can: { create: boolean };
    urls: { index: string; store: string };
};

// FR-LE-03: jenis kejadian untuk klasifikasi insiden.
export default function IncidentTypes({ filters, types, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<TypeRow | 'new' | null>(null);

    return (
        <MasterDataLayout
            title={t('incidents.types.title')}
            description={t('incidents.types.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setEditing('new')}>
                        <Plus aria-hidden="true" />
                        {t('incidents.types.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <FilterBar searchId="incident-type-search" searchLabel={t('incidents.types.search')} search={search} onSearch={setSearch} onReset={reset} />

                {types.length === 0 ? (
                    <EmptyState icon={Siren} title={t('incidents.types.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('incidents.types.fields.code')}</TableHead>
                                <TableHead>{t('incidents.types.fields.name')}</TableHead>
                                <TableHead className="text-right">{t('incidents.types.used')}</TableHead>
                                <TableHead>{t('incidents.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {types.map((type) => (
                                <TableRow key={type.id}>
                                    <TableCell className="tabular-nums">{type.code}</TableCell>
                                    <TableCell className="min-w-56 whitespace-normal">
                                        <div className="font-medium">{type.name}</div>
                                        {type.description && <div className="text-xs text-muted-foreground">{type.description}</div>}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">{type.used}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={type.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${type.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                    </TableCell>
                                    <TableCell>
                                        <RowActions
                                            name={type.name}
                                            canEdit={type.can.update}
                                            canDelete={type.can.delete}
                                            onEdit={() => setEditing(type)}
                                            deleteUrl={type.urls.destroy}
                                            confirm={t('incidents.types.confirm_delete', { name: type.name })}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            {editing !== null && <TypeForm key={editing === 'new' ? 'new' : editing.id} type={editing === 'new' ? null : editing} storeUrl={urls.store} onClose={() => setEditing(null)} />}
        </MasterDataLayout>
    );
}

function TypeForm({ type, storeUrl, onClose }: { type: TypeRow | null; storeUrl: string; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ code: type?.code ?? '', name: type?.name ?? '', description: type?.description ?? '', is_active: type?.isActive ?? true });

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (type) {
            form.put(type.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={type ? t('incidents.types.actions.edit') : t('incidents.types.actions.create')} onSubmit={submit} processing={form.processing}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="incident-type-code" label={t('incidents.types.fields.code')} required error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="incident-type-name" label={t('incidents.types.fields.name')} required error={form.errors.name} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
            </div>
            <Field id="incident-type-description" label={t('incidents.types.fields.description')} error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            <ActiveCheckbox id="incident-type-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('incidents.types.help_inactive')} />
        </FormDialog>
    );
}
