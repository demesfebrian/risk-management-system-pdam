import { useForm } from '@inertiajs/react';
import { Plus, Workflow } from 'lucide-react';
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

type AreaRow = {
    id: number;
    name: string;
    scope: string | null;
    isActive: boolean;
    used: number;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type Props = {
    filters: { search: string };
    areas: AreaRow[];
    can: { create: boolean };
    urls: { index: string; store: string };
};

// Area Proses: dimensi risiko terpisah dari kategori (Buku Pedoman v8, Tabel 65).
export default function ProcessAreas({ filters, areas, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<AreaRow | 'new' | null>(null);

    return (
        <MasterDataLayout
            title={t('master-data.process_areas.title')}
            description={t('master-data.process_areas.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setEditing('new')}>
                        <Plus aria-hidden="true" />
                        {t('master-data.process_areas.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <FilterBar searchId="process-area-search" searchLabel={t('master-data.process_areas.search')} search={search} onSearch={setSearch} onReset={reset} />

                {areas.length === 0 ? (
                    <EmptyState icon={Workflow} title={t('master-data.process_areas.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('master-data.process_areas.fields.name')}</TableHead>
                                <TableHead>{t('master-data.process_areas.fields.scope')}</TableHead>
                                <TableHead className="text-right">{t('master-data.process_areas.used')}</TableHead>
                                <TableHead>{t('master-data.categories.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {areas.map((area) => (
                                <TableRow key={area.id}>
                                    <TableCell className="min-w-48 font-medium whitespace-normal">{area.name}</TableCell>
                                    <TableCell className="min-w-64 text-sm whitespace-normal">{area.scope ?? '–'}</TableCell>
                                    <TableCell className="text-right tabular-nums">{area.used}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={area.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${area.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                    </TableCell>
                                    <TableCell>
                                        <RowActions
                                            name={area.name}
                                            canEdit={area.can.update}
                                            canDelete={area.can.delete}
                                            onEdit={() => setEditing(area)}
                                            deleteUrl={area.urls.destroy}
                                            confirm={t('master-data.process_areas.confirm_delete', { name: area.name })}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            {editing !== null && <AreaForm key={editing === 'new' ? 'new' : editing.id} area={editing === 'new' ? null : editing} storeUrl={urls.store} onClose={() => setEditing(null)} />}
        </MasterDataLayout>
    );
}

function AreaForm({ area, storeUrl, onClose }: { area: AreaRow | null; storeUrl: string; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ name: area?.name ?? '', scope: area?.scope ?? '', is_active: area?.isActive ?? true });

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (area) {
            form.put(area.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={area ? t('master-data.process_areas.actions.edit') : t('master-data.process_areas.actions.create')} onSubmit={submit} processing={form.processing}>
            <Field id="process-area-name" label={t('master-data.process_areas.fields.name')} required error={form.errors.name}>
                {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
            </Field>
            <Field id="process-area-scope" label={t('master-data.process_areas.fields.scope')} error={form.errors.scope}>
                {(aria) => <Textarea {...aria} rows={3} value={form.data.scope} onChange={(event) => form.setData('scope', event.target.value)} />}
            </Field>
            <ActiveCheckbox id="process-area-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('master-data.process_areas.help_inactive')} />
        </FormDialog>
    );
}
