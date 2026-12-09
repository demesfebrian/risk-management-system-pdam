import { useForm } from '@inertiajs/react';
import { Database, Plus } from 'lucide-react';
import { useState } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { ActiveCheckbox, FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type UnitRow = {
    id: number;
    code: string;
    name: string;
    depth: number;
    level: string;
    levelLabel: string;
    parentId: string;
    users: number;
    isActive: boolean;
    excludedParentIds: string[];
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type ParentOption = Option & { isActive: boolean };

type Props = {
    filters: { search: string; level: string; status: string };
    options: { levels: Option[]; statuses: Option[]; parents: ParentOption[] };
    units: UnitRow[];
    can: { create: boolean };
    urls: { index: string; store: string };
};

// Radix Select tidak menerima nilai kosong, jadi "tanpa induk" memakai nilai pengganti ini.
const NO_PARENT = 'none';

// FR-MD-01: struktur unit kerja berjenjang.
export default function OrgUnits({ filters, options, units, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<UnitRow | 'new' | null>(null);

    return (
        <MasterDataLayout
            title={t('master-data.org_units.title')}
            description={t('master-data.org_units.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setEditing('new')}>
                        <Plus aria-hidden="true" />
                        {t('master-data.org_units.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <FilterBar searchId="unit-search" searchLabel={t('master-data.org_units.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="unit-level-filter" label={t('master-data.org_units.fields.level')} allLabel={t('master-data.org_units.filters.all_levels')} value={filters.level} options={options.levels} onChange={(level) => apply({ level })} />
                    <FilterSelect id="unit-status-filter" label={t('master-data.org_units.fields.status')} allLabel={t('master-data.org_units.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                </FilterBar>

                {units.length === 0 ? (
                    <EmptyState icon={Database} title={t('master-data.org_units.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('master-data.org_units.fields.name')}</TableHead>
                                <TableHead>{t('master-data.org_units.fields.code')}</TableHead>
                                <TableHead>{t('master-data.org_units.fields.level')}</TableHead>
                                <TableHead className="text-right">{t('master-data.org_units.fields.users')}</TableHead>
                                <TableHead>{t('master-data.org_units.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {units.map((unit) => (
                                <TableRow key={unit.id}>
                                    <TableCell className="min-w-56 whitespace-normal">
                                        <span className="inline-block" style={{ paddingLeft: `${unit.depth * 1.25}rem` }}>
                                            {unit.depth > 0 && (
                                                <span className="mr-1 text-muted-foreground" aria-hidden="true">
                                                    ↳
                                                </span>
                                            )}
                                            <span className="font-medium">{unit.name}</span>
                                        </span>
                                    </TableCell>
                                    <TableCell className="tabular-nums">{unit.code}</TableCell>
                                    <TableCell>{unit.levelLabel}</TableCell>
                                    <TableCell className="text-right tabular-nums">{unit.users}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={unit.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${unit.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                    </TableCell>
                                    <TableCell>
                                        <RowActions
                                            name={unit.name}
                                            canEdit={unit.can.update}
                                            canDelete={unit.can.delete}
                                            onEdit={() => setEditing(unit)}
                                            deleteUrl={unit.urls.destroy}
                                            confirm={t('master-data.org_units.confirm_delete', { name: unit.name })}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            {editing !== null && (
                <UnitForm key={editing === 'new' ? 'new' : editing.id} unit={editing === 'new' ? null : editing} levels={options.levels} parents={options.parents} storeUrl={urls.store} onClose={() => setEditing(null)} />
            )}
        </MasterDataLayout>
    );
}

function UnitForm({ unit, levels, parents, storeUrl, onClose }: { unit: UnitRow | null; levels: Option[]; parents: ParentOption[]; storeUrl: string; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ code: unit?.code ?? '', name: unit?.name ?? '', level: unit?.level ?? '', parent_id: unit?.parentId ?? '', is_active: unit?.isActive ?? true });

    // Unit nonaktif tidak ditawarkan sebagai induk baru, kecuali sudah menjadi induk unit ini.
    const parentOptions = parents.filter((parent) => !unit?.excludedParentIds.includes(parent.value) && (parent.isActive || parent.value === unit?.parentId));

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (unit) {
            form.put(unit.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={unit ? t('master-data.org_units.actions.edit') : t('master-data.org_units.actions.create')} onSubmit={submit} processing={form.processing}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field id="unit-code" label={t('master-data.org_units.fields.code')} required help={t('master-data.org_units.help.code')} error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="unit-level" label={t('master-data.org_units.fields.level')} required error={form.errors.level}>
                    {(aria) => <SelectField {...aria} value={form.data.level} onChange={(value) => form.setData('level', value)} options={levels} placeholder={t('master-data.choose')} />}
                </Field>
            </div>
            <Field id="unit-name" label={t('master-data.org_units.fields.name')} required error={form.errors.name}>
                {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
            </Field>
            <Field id="unit-parent" label={t('master-data.org_units.fields.parent')} error={form.errors.parent_id}>
                {(aria) => (
                    <SelectField
                        {...aria}
                        value={form.data.parent_id === '' ? NO_PARENT : form.data.parent_id}
                        onChange={(value) => form.setData('parent_id', value === NO_PARENT ? '' : value)}
                        options={[{ value: NO_PARENT, label: t('master-data.org_units.no_parent') }, ...parentOptions]}
                        placeholder={t('master-data.org_units.no_parent')}
                    />
                )}
            </Field>
            <ActiveCheckbox id="unit-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('master-data.org_units.help.inactive')} />
        </FormDialog>
    );
}
