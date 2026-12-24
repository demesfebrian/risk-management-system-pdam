import { useForm } from '@inertiajs/react';
import { Database, Plus } from 'lucide-react';
import { Fragment, useState } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { ActiveCheckbox, FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';
import { cn } from 'cn';

type CategoryRow = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    parentId: string;
    appetite: number | null;
    tolerance: string | null;
    inherited: boolean;
    hasChildren: boolean;
    allowsAcceptance: boolean;
    isActive: boolean;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type ParentOption = Option & { isActive: boolean };

type Props = {
    filters: { search: string; status: string };
    options: { statuses: Option[]; parents: ParentOption[] };
    groups: Array<{ parent: CategoryRow; children: CategoryRow[] }>;
    maxScore: number;
    can: { create: boolean };
    urls: { index: string; store: string };
};

type Editing = { category: CategoryRow | null; parentId: string };

const NO_PARENT = 'none';

// FR-MD-02, FR-MD-04: kategori dua level; sub-kategori mewarisi appetite dan toleransi induknya.
export default function Categories({ filters, options, groups, maxScore, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);
    const [editing, setEditing] = useState<Editing | null>(null);

    return (
        <MasterDataLayout
            title={t('master-data.categories.title')}
            description={t('master-data.categories.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setEditing({ category: null, parentId: '' })}>
                        <Plus aria-hidden="true" />
                        {t('master-data.categories.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <FilterBar searchId="category-search" searchLabel={t('master-data.categories.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="category-status" label={t('master-data.categories.fields.status')} allLabel={t('master-data.org_units.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                </FilterBar>
                <p className="border-b px-4 py-2 text-sm text-muted-foreground">{t('master-data.categories.help.appetite')}</p>

                {groups.length === 0 ? (
                    <EmptyState icon={Database} title={t('master-data.categories.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('master-data.categories.fields.code')}</TableHead>
                                <TableHead>{t('master-data.categories.fields.name')}</TableHead>
                                <TableHead className="text-right">{t('master-data.categories.fields.appetite')}</TableHead>
                                <TableHead>{t('master-data.categories.fields.tolerance')}</TableHead>
                                <TableHead>{t('master-data.categories.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {groups.map((group) => (
                                <Fragment key={group.parent.id}>
                                    {[group.parent, ...group.children].map((category) => {
                                        const isParent = category.parentId === '';

                                        return (
                                            <TableRow key={category.id} className={cn(isParent && 'bg-muted/40')}>
                                                <TableCell className="tabular-nums">{category.code}</TableCell>
                                                <TableCell className="min-w-56 whitespace-normal">
                                                    <div className={cn(isParent ? 'font-semibold' : 'pl-5')}>
                                                        {!isParent && (
                                                            <span className="mr-1 text-muted-foreground" aria-hidden="true">
                                                                ↳
                                                            </span>
                                                        )}
                                                        {category.name}
                                                    </div>
                                                    {category.description && <div className={cn('text-xs text-muted-foreground', !isParent && 'pl-5')}>{category.description}</div>}
                                                </TableCell>
                                                <TableCell className={cn('text-right tabular-nums', category.inherited && 'text-muted-foreground')} title={category.inherited ? t('master-data.categories.inherited') : undefined}>
                                                    {category.appetite ?? '–'}
                                                </TableCell>
                                                <TableCell className={cn('min-w-64 text-sm whitespace-normal', category.inherited && 'text-muted-foreground')} title={category.inherited ? t('master-data.categories.inherited') : undefined}>
                                                    {category.tolerance ?? '–'}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge tone={category.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${category.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex justify-end gap-1">
                                                        {isParent && can.create && (
                                                            <Button variant="ghost" size="sm" onClick={() => setEditing({ category: null, parentId: String(category.id) })}>
                                                                {t('master-data.categories.actions.add_child')}
                                                                <span className="sr-only">: {category.name}</span>
                                                            </Button>
                                                        )}
                                                        <RowActions
                                                            name={category.name}
                                                            canEdit={category.can.update}
                                                            canDelete={category.can.delete}
                                                            onEdit={() => setEditing({ category, parentId: category.parentId })}
                                                            deleteUrl={category.urls.destroy}
                                                            confirm={t('master-data.categories.confirm_delete', { name: category.name })}
                                                        />
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </Fragment>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            {editing !== null && (
                <CategoryForm
                    key={editing.category?.id ?? `new-${editing.parentId}`}
                    category={editing.category}
                    initialParentId={editing.parentId}
                    parents={options.parents}
                    maxScore={maxScore}
                    storeUrl={urls.store}
                    onClose={() => setEditing(null)}
                />
            )}
        </MasterDataLayout>
    );
}

type FormProps = { category: CategoryRow | null; initialParentId: string; parents: ParentOption[]; maxScore: number; storeUrl: string; onClose: () => void };

function CategoryForm({ category, initialParentId, parents, maxScore, storeUrl, onClose }: FormProps) {
    const { t } = useTranslation();
    const form = useForm({
        code: category?.code ?? '',
        name: category?.name ?? '',
        description: category?.description ?? '',
        parent_id: initialParentId,
        appetite: category && !category.inherited && category.appetite !== null ? String(category.appetite) : '',
        tolerance_description: category && !category.inherited && category.tolerance !== null ? category.tolerance : '',
        allows_acceptance: category?.allowsAcceptance ?? true,
        is_active: category?.isActive ?? true,
    });
    const isTopLevel = form.data.parent_id === '';
    const parentOptions = parents.filter((parent) => parent.value !== String(category?.id) && (parent.isActive || parent.value === initialParentId));

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (category) {
            form.put(category.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={category ? t('master-data.categories.actions.edit') : t('master-data.categories.actions.create')} onSubmit={submit} processing={form.processing}>
            <Field
                id="category-parent"
                label={t('master-data.categories.fields.parent')}
                help={category?.hasChildren ? t('master-data.categories.has_children') : t('master-data.categories.help.parent')}
                error={form.errors.parent_id}
            >
                {(aria) => (
                    <SelectField
                        {...aria}
                        value={form.data.parent_id === '' ? NO_PARENT : form.data.parent_id}
                        onChange={(value) => form.setData('parent_id', value === NO_PARENT ? '' : value)}
                        options={[{ value: NO_PARENT, label: t('master-data.categories.no_parent') }, ...parentOptions]}
                        placeholder={t('master-data.categories.no_parent')}
                        disabled={category?.hasChildren}
                    />
                )}
            </Field>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="category-code" label={t('master-data.categories.fields.code')} required error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="category-name" label={t('master-data.categories.fields.name')} required error={form.errors.name} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
            </div>
            <Field id="category-description" label={t('master-data.categories.fields.description')} error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            {isTopLevel ? (
                <div className="grid gap-4">
                    <Field id="category-appetite" label={t('master-data.categories.fields.appetite')} help={t('master-data.categories.help.appetite_field')} error={form.errors.appetite}>
                        {(aria) => <Input {...aria} type="number" min={1} max={maxScore} step={1} inputMode="numeric" value={form.data.appetite} onChange={(event) => form.setData('appetite', event.target.value)} />}
                    </Field>
                    <Field id="category-tolerance" label={t('master-data.categories.fields.tolerance')} help={t('master-data.categories.help.tolerance_field')} error={form.errors.tolerance_description}>
                        {(aria) => <Textarea {...aria} rows={3} value={form.data.tolerance_description} onChange={(event) => form.setData('tolerance_description', event.target.value)} />}
                    </Field>
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">{t('master-data.categories.help.child_inherits')}</p>
            )}
            {!form.data.parent_id && <ActiveCheckbox id="category-acceptance" checked={form.data.allows_acceptance} onChange={(checked) => form.setData('allows_acceptance', checked)} label={t('master-data.categories.fields.allows_acceptance')} help={t('master-data.categories.help.allows_acceptance')} />}
            <ActiveCheckbox id="category-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} />
        </FormDialog>
    );
}
