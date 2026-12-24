import { Link, useForm } from '@inertiajs/react';
import { Info, Plus, Trash2 } from 'lucide-react';
import { useRef, type FormEvent, type ReactNode } from 'react';
import { FieldError } from '@/components/field-error';
import { Field, FormSection, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option } from '@/types';

type Objective = { id: number | null; description: string; target: string; measure_unit: string; source: string };
type Stakeholder = { id: number | null; name: string; type: string; relationship: string };
type Regulation = { id: number | null; name: string; provision: string };

type Values = {
    org_unit_id: string;
    risk_period_id: string;
    owner_id: string;
    objectives: Objective[];
    stakeholders: Stakeholder[];
    regulations: Regulation[];
};

type Props = {
    context: { name: string } | null;
    copiedFrom: string | null;
    values: Values;
    maxRows: number;
    options: { units: Option[]; periods: Option[]; owners: Record<string, Option[]>; sources: Option[]; stakeholderTypes: Option[] };
    urls: { submit: string; cancel: string };
};

const EMPTY_OBJECTIVE: Objective = { id: null, description: '', target: '', measure_unit: '', source: '' };
const EMPTY_STAKEHOLDER: Stakeholder = { id: null, name: '', type: '', relationship: '' };
const EMPTY_REGULATION: Regulation = { id: null, name: '', provision: '' };

type RowsProps<T> = {
    rows: T[];
    empty: T;
    max: number;
    addLabel: string;
    removeLabel: string;
    onChange: (rows: T[]) => void;
    children: (row: T, index: number, set: (patch: Partial<T>) => void) => ReactNode;
};

function RowList<T>({ rows, empty, max, addLabel, removeLabel, onChange, children }: RowsProps<T>) {
    const nextKey = useRef(rows.length);
    const keys = useRef(rows.map((_, index) => index));

    return (
        <>
            <ol className="grid gap-4">
                {rows.map((row, index) => (
                    <li key={keys.current[index]} className="flex items-start gap-2 border-b pb-4 last:border-b-0 last:pb-0">
                        <span className="w-6 pt-8 text-right text-sm text-muted-foreground tabular-nums" aria-hidden="true">
                            {index + 1}.
                        </span>
                        <div className="grid flex-1 gap-3 md:grid-cols-6">{children(row, index, (patch) => onChange(rows.map((item, i) => (i === index ? { ...item, ...patch } : item))))}</div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="mt-6 text-destructive"
                            disabled={rows.length <= 1}
                            onClick={() => {
                                keys.current = keys.current.filter((_, i) => i !== index);
                                onChange(rows.filter((_, i) => i !== index));
                            }}
                        >
                            <Trash2 aria-hidden="true" />
                            <span className="sr-only">
                                {removeLabel} {index + 1}
                            </span>
                        </Button>
                    </li>
                ))}
            </ol>
            {rows.length < max && (
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => {
                            keys.current = [...keys.current, nextKey.current++];
                            onChange([...rows, empty]);
                        }}
                    >
                        <Plus aria-hidden="true" />
                        {addLabel}
                    </Button>
                </div>
            )}
        </>
    );
}

// FR-CTX-01, FR-CTX-02: konteks disimpan sebagai Draft; unit dan periode tidak dapat diganti setelah dibuat.
export default function ContextForm({ context, copiedFrom, values, maxRows, options, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>({
        ...values,
        objectives: values.objectives.length > 0 ? values.objectives : [EMPTY_OBJECTIVE],
        stakeholders: values.stakeholders.length > 0 ? values.stakeholders : [EMPTY_STAKEHOLDER],
        regulations: values.regulations.length > 0 ? values.regulations : [EMPTY_REGULATION],
    });
    const owners = options.owners[form.data.org_unit_id] ?? [];
    const title = context ? t('contexts.actions.edit') : t('contexts.actions.create');
    const error = (key: string) => (form.errors as Record<string, string | undefined>)[key];
    const remove = t('app.actions.delete');

    const changeUnit = (unit: string) => {
        const candidates = options.owners[unit] ?? [];
        form.setData((data) => ({ ...data, org_unit_id: unit, owner_id: candidates.length === 1 ? candidates[0].value : '' }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (context) {
            form.put(urls.submit);
        } else {
            form.post(urls.submit);
        }
    };

    return (
        <AppLayout title={title}>
            <PageHeader
                title={title}
                description={context ? context.name : t('contexts.form_subtitle')}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                    </Button>
                }
            />

            {copiedFrom && (
                <Alert className="mb-4" role="status">
                    <Info />
                    <AlertDescription>{t('contexts.copied_from', { period: copiedFrom })}</AlertDescription>
                </Alert>
            )}

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('contexts.sections.identity')}>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field id="context-unit" label={t('contexts.fields.unit')} required error={form.errors.org_unit_id}>
                                {(aria) => <SelectField {...aria} value={form.data.org_unit_id} onChange={changeUnit} options={options.units} placeholder={t('master-data.choose')} disabled={context !== null} />}
                            </Field>
                            <Field
                                id="context-period"
                                label={t('contexts.fields.period')}
                                required
                                help={options.periods.length === 0 ? t('contexts.help.no_period') : t('contexts.help.period')}
                                error={form.errors.risk_period_id}
                            >
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.risk_period_id}
                                        onChange={(value) => form.setData('risk_period_id', value)}
                                        options={options.periods}
                                        placeholder={t('master-data.choose')}
                                        disabled={context !== null || options.periods.length === 0}
                                    />
                                )}
                            </Field>
                            <Field
                                id="context-owner"
                                label={t('contexts.fields.owner')}
                                required
                                help={form.data.org_unit_id !== '' && owners.length === 0 ? t('contexts.help.no_owner') : t('contexts.help.owner')}
                                error={form.errors.owner_id}
                            >
                                {(aria) => (
                                    <SelectField {...aria} value={form.data.owner_id} onChange={(value) => form.setData('owner_id', value)} options={owners} placeholder={t('master-data.choose')} disabled={owners.length === 0} />
                                )}
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection title={t('contexts.sections.objectives')} description={t('contexts.help.objectives')} required>
                        <FieldError id="objectives-error" message={error('objectives')} />
                        <RowList rows={form.data.objectives} empty={EMPTY_OBJECTIVE} max={maxRows} addLabel={t('contexts.actions.add_objective')} removeLabel={`${remove}: ${t('contexts.fields.objective')}`} onChange={(rows) => form.setData('objectives', rows)}>
                            {(row, index, set) => (
                                <>
                                    <Field id={`objective-${index}`} label={t('contexts.fields.objective')} required error={error(`objectives.${index}.description`)} className="md:col-span-6">
                                        {(aria) => <Textarea {...aria} rows={2} value={row.description} onChange={(event) => set({ description: event.target.value })} />}
                                    </Field>
                                    <Field id={`objective-${index}-target`} label={t('contexts.fields.target')} required error={error(`objectives.${index}.target`)} className="md:col-span-2">
                                        {(aria) => <Input {...aria} maxLength={100} value={row.target} onChange={(event) => set({ target: event.target.value })} />}
                                    </Field>
                                    <Field id={`objective-${index}-unit`} label={t('contexts.fields.measure_unit')} error={error(`objectives.${index}.measure_unit`)} className="md:col-span-2">
                                        {(aria) => <Input {...aria} maxLength={50} value={row.measure_unit} onChange={(event) => set({ measure_unit: event.target.value })} />}
                                    </Field>
                                    <Field id={`objective-${index}-source`} label={t('contexts.fields.source')} required error={error(`objectives.${index}.source`)} className="md:col-span-2">
                                        {(aria) => <SelectField {...aria} value={row.source} onChange={(source) => set({ source })} options={options.sources} placeholder={t('master-data.choose')} />}
                                    </Field>
                                </>
                            )}
                        </RowList>
                    </FormSection>

                    <FormSection title={t('contexts.sections.stakeholders')} description={t('contexts.help.stakeholders')} required>
                        <FieldError id="stakeholders-error" message={error('stakeholders')} />
                        <RowList rows={form.data.stakeholders} empty={EMPTY_STAKEHOLDER} max={maxRows} addLabel={t('contexts.actions.add_stakeholder')} removeLabel={`${remove}: ${t('contexts.fields.stakeholder')}`} onChange={(rows) => form.setData('stakeholders', rows)}>
                            {(row, index, set) => (
                                <>
                                    <Field id={`stakeholder-${index}`} label={t('contexts.fields.stakeholder')} required error={error(`stakeholders.${index}.name`)} className="md:col-span-4">
                                        {(aria) => <Input {...aria} value={row.name} onChange={(event) => set({ name: event.target.value })} />}
                                    </Field>
                                    <Field id={`stakeholder-${index}-type`} label={t('contexts.fields.stakeholder_type')} required error={error(`stakeholders.${index}.type`)} className="md:col-span-2">
                                        {(aria) => <SelectField {...aria} value={row.type} onChange={(type) => set({ type })} options={options.stakeholderTypes} placeholder={t('master-data.choose')} />}
                                    </Field>
                                    <Field id={`stakeholder-${index}-relationship`} label={t('contexts.fields.relationship')} required error={error(`stakeholders.${index}.relationship`)} className="md:col-span-6">
                                        {(aria) => <Textarea {...aria} rows={2} value={row.relationship} onChange={(event) => set({ relationship: event.target.value })} />}
                                    </Field>
                                </>
                            )}
                        </RowList>
                    </FormSection>

                    <FormSection title={t('contexts.sections.regulations')} description={t('contexts.help.regulations')} required>
                        <FieldError id="regulations-error" message={error('regulations')} />
                        <RowList rows={form.data.regulations} empty={EMPTY_REGULATION} max={maxRows} addLabel={t('contexts.actions.add_regulation')} removeLabel={`${remove}: ${t('contexts.fields.regulation')}`} onChange={(rows) => form.setData('regulations', rows)}>
                            {(row, index, set) => (
                                <>
                                    <Field id={`regulation-${index}`} label={t('contexts.fields.regulation')} required error={error(`regulations.${index}.name`)} className="md:col-span-6">
                                        {(aria) => <Input {...aria} value={row.name} onChange={(event) => set({ name: event.target.value })} />}
                                    </Field>
                                    <Field id={`regulation-${index}-provision`} label={t('contexts.fields.provision')} required error={error(`regulations.${index}.provision`)} className="md:col-span-6">
                                        {(aria) => <Textarea {...aria} rows={2} value={row.provision} onChange={(event) => set({ provision: event.target.value })} />}
                                    </Field>
                                </>
                            )}
                        </RowList>
                    </FormSection>

                    <div className="sticky bottom-0 flex justify-end gap-2 rounded-b-xl border-t bg-background/95 p-4 backdrop-blur">
                        <Button variant="outline" asChild>
                            <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('contexts.actions.save_draft')}
                        </Button>
                    </div>
                </Card>
            </form>
        </AppLayout>
    );
}
