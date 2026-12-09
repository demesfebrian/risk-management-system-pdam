import { useForm } from '@inertiajs/react';
import { BookOpen, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState } from '@/components/list-filters';
import { ActiveCheckbox, FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { SectionCard } from '@/components/section-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type RiskRow = {
    id: number;
    code: string;
    title: string;
    description: string | null;
    categoryId: string;
    category: string | null;
    causes: string[];
    impacts: string[];
    isActive: boolean;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type ControlRow = {
    id: number;
    code: string;
    name: string;
    type: string;
    typeLabel: string;
    description: string | null;
    isActive: boolean;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

type Props = {
    riskTemplates: RiskRow[];
    controlTemplates: ControlRow[];
    options: { categories: Option[]; controlTypes: Option[] };
    maxFactors: number;
    can: { create: boolean };
    urls: { storeRisk: string; storeControl: string };
};

// FR-MD-06: pustaka risiko dan kontrol sebagai templat.
export default function Library({ riskTemplates, controlTemplates, options, maxFactors, can, urls }: Props) {
    const { t } = useTranslation();
    const [risk, setRisk] = useState<RiskRow | 'new' | null>(null);
    const [control, setControl] = useState<ControlRow | 'new' | null>(null);

    return (
        <MasterDataLayout title={t('master-data.library.title')} description={t('master-data.library.subtitle')}>
            <div className="grid gap-6">
                <SectionCard
                    title={t('master-data.library.risks.title')}
                    action={
                        can.create && (
                            <Button size="sm" onClick={() => setRisk('new')}>
                                <Plus aria-hidden="true" />
                                {t('master-data.library.actions.create_risk')}
                            </Button>
                        )
                    }
                >
                    {riskTemplates.length === 0 ? (
                        <EmptyState icon={BookOpen} title={t('master-data.library.risks.empty')} />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('master-data.library.fields.code')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.title')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.category')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.status')}</TableHead>
                                    <TableHead>
                                        <span className="sr-only">{t('app.actions.label')}</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {riskTemplates.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="tabular-nums">{row.code}</TableCell>
                                        <TableCell className="min-w-56 whitespace-normal font-medium">{row.title}</TableCell>
                                        <TableCell className="whitespace-normal">{row.category ?? t('master-data.library.help.no_category')}</TableCell>
                                        <TableCell>
                                            <StatusBadge tone={row.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${row.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                        </TableCell>
                                        <TableCell>
                                            <RowActions name={row.title} canEdit={row.can.update} canDelete={row.can.delete} onEdit={() => setRisk(row)} deleteUrl={row.urls.destroy} confirm={t('master-data.library.risks.confirm_delete', { name: row.title })} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </SectionCard>

                <SectionCard
                    title={t('master-data.library.controls.title')}
                    action={
                        can.create && (
                            <Button size="sm" onClick={() => setControl('new')}>
                                <Plus aria-hidden="true" />
                                {t('master-data.library.actions.create_control')}
                            </Button>
                        )
                    }
                >
                    {controlTemplates.length === 0 ? (
                        <EmptyState icon={BookOpen} title={t('master-data.library.controls.empty')} />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('master-data.library.fields.code')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.name')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.type')}</TableHead>
                                    <TableHead>{t('master-data.library.fields.status')}</TableHead>
                                    <TableHead>
                                        <span className="sr-only">{t('app.actions.label')}</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {controlTemplates.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="tabular-nums">{row.code}</TableCell>
                                        <TableCell className="min-w-56 whitespace-normal">
                                            <div className="font-medium">{row.name}</div>
                                            {row.description && <div className="text-xs text-muted-foreground">{row.description}</div>}
                                        </TableCell>
                                        <TableCell>{row.typeLabel}</TableCell>
                                        <TableCell>
                                            <StatusBadge tone={row.isActive ? 'success' : 'neutral'}>{t(`master-data.status.${row.isActive ? 'active' : 'inactive'}`)}</StatusBadge>
                                        </TableCell>
                                        <TableCell>
                                            <RowActions name={row.name} canEdit={row.can.update} canDelete={row.can.delete} onEdit={() => setControl(row)} deleteUrl={row.urls.destroy} confirm={t('master-data.library.controls.confirm_delete', { name: row.name })} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </SectionCard>
            </div>

            {risk !== null && <RiskForm key={risk === 'new' ? 'new' : risk.id} row={risk === 'new' ? null : risk} storeUrl={urls.storeRisk} categories={options.categories} maxFactors={maxFactors} onClose={() => setRisk(null)} />}
            {control !== null && <ControlForm key={control === 'new' ? 'new' : control.id} row={control === 'new' ? null : control} storeUrl={urls.storeControl} types={options.controlTypes} onClose={() => setControl(null)} />}
        </MasterDataLayout>
    );
}

function FactorList({ id, label, items, max, error, onChange }: { id: string; label: string; items: string[]; max: number; error?: string; onChange: (items: string[]) => void }) {
    const { t } = useTranslation();

    return (
        <Field id={id} label={label} error={error}>
            {() => (
                <div className="grid gap-2">
                    {items.map((item, index) => (
                        <div key={index} className="flex items-center gap-2">
                            <Input aria-label={`${label} ${index + 1}`} value={item} onChange={(event) => onChange(items.map((value, i) => (i === index ? event.target.value : value)))} />
                            <Button type="button" variant="ghost" size="icon" onClick={() => onChange(items.filter((_, i) => i !== index))} disabled={items.length === 1}>
                                <Trash2 aria-hidden="true" />
                                <span className="sr-only">
                                    {t('app.actions.delete')}: {label} {index + 1}
                                </span>
                            </Button>
                        </div>
                    ))}
                    {items.length < max && (
                        <div>
                            <Button type="button" variant="outline" size="sm" onClick={() => onChange([...items, ''])}>
                                <Plus aria-hidden="true" />
                                {t('master-data.library.actions.add')}
                            </Button>
                        </div>
                    )}
                </div>
            )}
        </Field>
    );
}

function RiskForm({ row, storeUrl, categories, maxFactors, onClose }: { row: RiskRow | null; storeUrl: string; categories: Option[]; maxFactors: number; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({
        code: row?.code ?? '',
        title: row?.title ?? '',
        description: row?.description ?? '',
        risk_category_id: row?.categoryId ?? '',
        causes: row?.causes ?? [''],
        impacts: row?.impacts ?? [''],
        is_active: row?.isActive ?? true,
    });
    const error = (key: string) => (form.errors as Record<string, string | undefined>)[key];

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (row) {
            form.put(row.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={row ? t('master-data.library.actions.edit_risk') : t('master-data.library.actions.create_risk')} onSubmit={submit} processing={form.processing} className="sm:max-w-2xl">
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="risk-template-code" label={t('master-data.library.fields.code')} required error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="risk-template-title" label={t('master-data.library.fields.title')} required error={form.errors.title} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} />}
                </Field>
            </div>
            <Field id="risk-template-category" label={t('master-data.library.fields.category')} error={form.errors.risk_category_id}>
                {(aria) => <SelectField {...aria} value={form.data.risk_category_id} onChange={(value) => form.setData('risk_category_id', value)} options={categories} placeholder={t('master-data.library.help.no_category')} />}
            </Field>
            <Field id="risk-template-description" label={t('master-data.library.fields.description')} error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            <FactorList id="risk-template-causes" label={t('risks.fields.cause')} items={form.data.causes} max={maxFactors} error={form.errors.causes ?? error('causes.0')} onChange={(items) => form.setData('causes', items)} />
            <FactorList id="risk-template-impacts" label={t('risks.fields.impact')} items={form.data.impacts} max={maxFactors} error={form.errors.impacts ?? error('impacts.0')} onChange={(items) => form.setData('impacts', items)} />
            <ActiveCheckbox id="risk-template-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('master-data.library.help.inactive')} />
        </FormDialog>
    );
}

function ControlForm({ row, storeUrl, types, onClose }: { row: ControlRow | null; storeUrl: string; types: Option[]; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ code: row?.code ?? '', name: row?.name ?? '', type: row?.type ?? types[0]?.value ?? '', description: row?.description ?? '', is_active: row?.isActive ?? true });

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };
        if (row) {
            form.put(row.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={row ? t('master-data.library.actions.edit_control') : t('master-data.library.actions.create_control')} onSubmit={submit} processing={form.processing}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="control-template-code" label={t('master-data.library.fields.code')} required error={form.errors.code}>
                    {(aria) => <Input {...aria} autoComplete="off" spellCheck={false} className="uppercase" value={form.data.code} onChange={(event) => form.setData('code', event.target.value)} />}
                </Field>
                <Field id="control-template-name" label={t('master-data.library.fields.name')} required error={form.errors.name} className="sm:col-span-2">
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
            </div>
            <Field id="control-template-type" label={t('master-data.library.fields.type')} required error={form.errors.type}>
                {(aria) => <SelectField {...aria} value={form.data.type} onChange={(value) => form.setData('type', value)} options={types} placeholder={t('master-data.choose')} />}
            </Field>
            <Field id="control-template-description" label={t('master-data.library.fields.description')} error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            <ActiveCheckbox id="control-template-active" checked={form.data.is_active} onChange={(checked) => form.setData('is_active', checked)} label={t('master-data.status.active')} help={t('master-data.library.help.inactive')} />
        </FormDialog>
    );
}