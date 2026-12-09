import { useForm } from '@inertiajs/react';
import { Gauge, Plus } from 'lucide-react';
import { useState } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState, FilterBar, useListFilters } from '@/components/list-filters';
import { ActiveCheckbox, FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type KriRow = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    unit: string;
    frequency: string;
    frequencyLabel: string;
    direction: string;
    directionLabel: string;
    source: string | null;
    used: number;
    isActive: boolean;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type Props = {
    filters: { search: string };
    options: { frequencies: Option[]; directions: Option[] };
    kris: KriRow[];
    can: { create: boolean };
    urls: { index: string; store: string };
};

// FR-KRI-01: pustaka definisi KRI yang dapat dipasang ke risiko.
export default function KriLibrary({ filters, options, kris, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<KriRow | 'new' | null>(null);

    return (
        <MasterDataLayout
            title={t('kri.library.title')}
            description={t('kri.library.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setEditing('new')}>
                        <Plus aria-hidden="true" />
                        {t('kri.library.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <FilterBar searchId="kri-search" searchLabel={t('kri.library.search')} search={search} onSearch={setSearch} onReset={reset} />

                {kris.length === 0 ? (
                    <EmptyState icon={Gauge} title={t('kri.library.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('kri.fields.code')}</TableHead>
                                <TableHead>{t('kri.fields.name')}</TableHead>
                                <TableHead>{t('kri.fields.unit')}</TableHead>
                                <TableHead>{t('kri.fields.frequency')}</TableHead>
                                <TableHead>{t('kri.fields.direction')}</TableHead>
                                <TableHead className="text-right">{t('kri.library.used')}</TableHead>
                                <TableHead>{t('kri.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {kris.map((kri) => (
                                <TableRow key={kri.id}>
                                    <TableCell className="tabular-nums">{kri.code}</TableCell>
                                    <TableCell className="min-w-56 whitespace-normal">
                                        <div className="font-medium">{kri.name}</div>
                                        {kri.source && <div className="text-xs text-muted-foreground">{kri.source}</div>}
                                    </TableCell>
                                    <TableCell>{kri.unit}</TableCell>
                                    <TableCell>{kri.frequencyLabel}</TableCell>
                                    <TableCell>{kri.directionLabel}</TableCell>
                                    <TableCell className="text-right tabular-nums">{kri.used}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={kri.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${kri.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                    </TableCell>
                                    <TableCell>
                                        <RowActions
                                            name={kri.name}
                                            canEdit={kri.can.update}
                                            canDelete={kri.can.delete}
                                            onEdit={() => setEditing(kri)}
                                            deleteUrl={kri.urls.destroy}
                                            confirm={t('kri.library.confirm_delete', { name: kri.name })}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            {editing !== null && <KriForm key={editing === 'new' ? 'new' : editing.id} kri={editing === 'new' ? null : editing} options={options} storeUrl={urls.store} onClose={() => setEditing(null)} />}
        </MasterDataLayout>
    );
}

function KriForm({ kri, options, storeUrl, onClose }: { kri: KriRow | null; options: Props['options']; storeUrl: string; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({
        code: kri?.code ?? '',
        name: kri?.name ?? '',
        description: kri?.description ?? '',
        unit: kri?.unit ?? '',
        frequency: kri?.frequency ?? '',
        direction: kri?.direction ?? '',
        source: kri?.source ?? '',
        is_active: kri?.isActive ?? true,
    });

    const submit = () => {
        const callbacks = { preserveScroll: true, onSuccess: onClose };
        if (kri) {
            form.put(kri.urls.update, callbacks);
        } else {
            form.post(storeUrl, callbacks);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={kri ? t('kri.library.actions.edit') : t('kri.library.actions.create')} onSubmit={submit} processing={form.processing} className="sm:max-w-2xl">
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="kri-code" label={t('kri.fields.code')} required error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="kri-name" label={t('kri.fields.name')} required error={form.errors.name} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
            </div>
            <Field id="kri-description" label={t('kri.fields.description')} help={t('kri.help.description')} error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="kri-unit" label={t('kri.fields.unit')} required error={form.errors.unit}>
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.unit} onChange={(event) => form.setData('unit', event.target.value)} />}
                </Field>
                <Field id="kri-frequency" label={t('kri.fields.frequency')} required error={form.errors.frequency}>
                    {(aria) => <SelectField {...aria} value={form.data.frequency} onChange={(value) => form.setData('frequency', value)} options={options.frequencies} placeholder={t('master-data.choose')} />}
                </Field>
                <Field id="kri-direction" label={t('kri.fields.direction')} required error={form.errors.direction}>
                    {(aria) => <SelectField {...aria} value={form.data.direction} onChange={(value) => form.setData('direction', value)} options={options.directions} placeholder={t('master-data.choose')} />}
                </Field>
            </div>
            <Field id="kri-source" label={t('kri.fields.source')} error={form.errors.source}>
                {(aria) => <Input {...aria} autoComplete="off" value={form.data.source} onChange={(event) => form.setData('source', event.target.value)} />}
            </Field>
            <ActiveCheckbox id="kri-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('kri.help.inactive')} />
        </FormDialog>
    );
}
