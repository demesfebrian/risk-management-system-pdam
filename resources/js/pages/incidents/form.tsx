import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field, FormSection, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option } from '@/types';

type Values = {
    title: string;
    description: string;
    cause: string;
    location: string;
    immediate_action: string;
    disruption_hours: string;
    affected_customers: string;
    org_unit_id: string;
    incident_type_id: string;
    risk_category_id: string;
    risk_id: string;
    occurred_at: string;
    occurred_time: string;
    discovered_at: string;
    potential_loss: string;
    actual_loss: string;
    recovery_amount: string;
    verifier_id: string;
};

type Props = {
    incident: { code: string; title: string } | null;
    values: Values;
    options: { units: Option[]; types: Option[]; categories: Option[]; verifiers: Record<string, Option[]>; risks: Record<string, Option[]> };
    urls: { submit: string; cancel: string };
};

// Radix Select tidak menerima nilai kosong, jadi "tidak terkait risiko" memakai nilai pengganti ini.
const NO_RISK = 'none';

// FR-LE-01, FR-LE-02: laporan insiden disimpan sebagai draf lalu diverifikasi Risk Owner unit.
export default function IncidentForm({ incident, values, options, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const verifiers = options.verifiers[form.data.org_unit_id] ?? [];
    const risks = options.risks[form.data.org_unit_id] ?? [];
    const title = incident ? t('incidents.actions.edit') : t('incidents.actions.create');

    // Risiko terkait harus satu unit, dan verifikator dipilih otomatis bila unit hanya punya satu calon.
    const changeUnit = (unit: string) => {
        const candidates = options.verifiers[unit] ?? [];
        form.setData((data) => ({ ...data, org_unit_id: unit, risk_id: '', verifier_id: candidates.length === 1 ? candidates[0].value : '' }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (incident) {
            form.put(urls.submit);
        } else {
            form.post(urls.submit);
        }
    };

    const text = (key: 'title' | 'description' | 'cause' | 'location' | 'immediate_action' | 'disruption_hours' | 'affected_customers') => (event: { target: { value: string } }) => form.setData(key, event.target.value);
    const amountFields = ['potential_loss', 'actual_loss', 'recovery_amount'] as const;

    return (
        <AppLayout title={title}>
            <PageHeader
                title={title}
                description={incident ? `${incident.code} · ${incident.title}` : t('incidents.form_subtitle')}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                    </Button>
                }
            />

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('incidents.sections.event')} description={t('incidents.help.code')}>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field id="incident-title" label={t('incidents.fields.title')} required error={form.errors.title} className="md:col-span-2">
                                {(aria) => <Input {...aria} autoComplete="off" value={form.data.title} onChange={text('title')} />}
                            </Field>
                            <Field id="incident-unit" label={t('incidents.fields.unit')} required help={t('incidents.help.unit')} error={form.errors.org_unit_id}>
                                {(aria) => <SelectField {...aria} value={form.data.org_unit_id} onChange={changeUnit} options={options.units} placeholder={t('master-data.choose')} />}
                            </Field>
                            <Field id="incident-type" label={t('incidents.fields.type')} required error={form.errors.incident_type_id}>
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.incident_type_id}
                                        onChange={(value) => form.setData('incident_type_id', value)}
                                        options={options.types}
                                        placeholder={t('master-data.choose')}
                                    />
                                )}
                            </Field>
                            <Field id="incident-category" label={t('incidents.fields.category')} required error={form.errors.risk_category_id}>
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.risk_category_id}
                                        onChange={(value) => form.setData('risk_category_id', value)}
                                        options={options.categories}
                                        placeholder={t('master-data.choose')}
                                    />
                                )}
                            </Field>
                            <div className="grid gap-4 sm:grid-cols-3 md:col-span-2">
                                <Field id="incident-occurred" label={t('incidents.fields.occurred_at')} required error={form.errors.occurred_at}>
                                    {(aria) => <Input {...aria} type="date" value={form.data.occurred_at} onChange={(event) => form.setData('occurred_at', event.target.value)} />}
                                </Field>
                                <Field id="incident-occurred-time" label={t('incidents.fields.occurred_time')} help={t('incidents.help.occurred_time')} error={form.errors.occurred_time}>
                                    {(aria) => <Input {...aria} type="time" value={form.data.occurred_time} onChange={(event) => form.setData('occurred_time', event.target.value)} />}
                                </Field>
                                <Field id="incident-discovered" label={t('incidents.fields.discovered_at')} required error={form.errors.discovered_at}>
                                    {(aria) => <Input {...aria} type="date" value={form.data.discovered_at} onChange={(event) => form.setData('discovered_at', event.target.value)} />}
                                </Field>
                            </div>
                            <Field id="incident-location" label={t('incidents.fields.location')} help={t('incidents.help.location')} error={form.errors.location} className="md:col-span-2">
                                {(aria) => <Input {...aria} autoComplete="off" value={form.data.location} onChange={text('location')} />}
                            </Field>
                            <Field id="incident-description" label={t('incidents.fields.description')} required help={t('incidents.help.description')} error={form.errors.description} className="md:col-span-2">
                                {(aria) => <Textarea {...aria} rows={4} value={form.data.description} onChange={text('description')} />}
                            </Field>
                            <Field id="incident-cause" label={t('incidents.fields.cause')} required error={form.errors.cause} className="md:col-span-2">
                                {(aria) => <Textarea {...aria} rows={3} value={form.data.cause} onChange={text('cause')} />}
                            </Field>
                            <Field id="incident-immediate-action" label={t('incidents.fields.immediate_action')} help={t('incidents.help.immediate_action')} error={form.errors.immediate_action} className="md:col-span-2">
                                {(aria) => <Textarea {...aria} rows={3} value={form.data.immediate_action} onChange={text('immediate_action')} />}
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection title={t('incidents.sections.disruption')} description={t('incidents.help.disruption')}>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field id="incident-disruption-hours" label={t('incidents.fields.disruption_hours')} error={form.errors.disruption_hours}>
                                {(aria) => <Input {...aria} inputMode="decimal" autoComplete="off" className="text-right tabular-nums" value={form.data.disruption_hours} onChange={text('disruption_hours')} />}
                            </Field>
                            <Field id="incident-affected-customers" label={t('incidents.fields.affected_customers')} error={form.errors.affected_customers}>
                                {(aria) => <Input {...aria} inputMode="numeric" autoComplete="off" className="text-right tabular-nums" value={form.data.affected_customers} onChange={text('affected_customers')} />}
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection title={t('incidents.sections.loss')} description={t('incidents.help.loss')}>
                        <div className="grid gap-4 md:grid-cols-3">
                            {amountFields.map((key) => (
                                <Field key={key} id={`incident-${key}`} label={t(`incidents.fields.${key}`)} error={form.errors[key]}>
                                    {(aria) => (
                                        <div className="relative">
                                            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground" aria-hidden="true">
                                                Rp
                                            </span>
                                            <Input {...aria} inputMode="decimal" autoComplete="off" className="pl-9 text-right tabular-nums" value={form.data[key]} onChange={(event) => form.setData(key, event.target.value)} />
                                        </div>
                                    )}
                                </Field>
                            ))}
                        </div>
                    </FormSection>

                    <FormSection title={t('incidents.sections.follow_up')}>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                id="incident-verifier"
                                label={t('incidents.fields.verifier')}
                                required
                                error={form.errors.verifier_id}
                                help={form.data.org_unit_id !== '' && verifiers.length === 0 ? t('incidents.help.no_verifier') : t('incidents.help.verifier')}
                            >
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.verifier_id}
                                        onChange={(value) => form.setData('verifier_id', value)}
                                        options={verifiers}
                                        placeholder={t('master-data.choose')}
                                        disabled={form.data.org_unit_id === '' || verifiers.length === 0}
                                    />
                                )}
                            </Field>
                            <Field id="incident-risk" label={t('incidents.fields.risk')} help={t('incidents.help.risk')} error={form.errors.risk_id}>
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.risk_id === '' ? NO_RISK : form.data.risk_id}
                                        onChange={(value) => form.setData('risk_id', value === NO_RISK ? '' : value)}
                                        options={[{ value: NO_RISK, label: t('incidents.no_risk') }, ...risks]}
                                        placeholder={t('incidents.no_risk')}
                                        disabled={form.data.org_unit_id === ''}
                                    />
                                )}
                            </Field>
                        </div>
                    </FormSection>

                    <div className="sticky bottom-0 flex justify-end gap-2 rounded-b-xl border-t bg-background/95 p-4 backdrop-blur">
                        <Button variant="outline" asChild>
                            <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('incidents.actions.save_draft')}
                        </Button>
                    </div>
                </Card>
            </form>
        </AppLayout>
    );
}
