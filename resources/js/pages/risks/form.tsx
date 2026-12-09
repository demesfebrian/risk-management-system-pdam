import { Link, useForm } from '@inertiajs/react';
import { Info, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, FormSection, SelectField } from '@/components/form-field';
import { FieldError } from '@/components/field-error';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
    org_unit_id: string;
    risk_category_id: string;
    objective: string;
    sop_code: string;
    sop_reference: string;
    owner_id: string;
    identified_at: string;
    causes: string[];
    impacts: string[];
    incident: number | null;
};

type Props = {
    risk: { code: string; title: string } | null;
    values: Values;
    fromIncident: boolean;
    maxFactors: number;
    library: Array<Option & { title: string; description: string; categoryId: string; causes: string[]; impacts: string[] }>;
    options: { units: Option[]; categories: Option[]; owners: Record<string, Option[]> };
    urls: { submit: string; cancel: string };
};

// FR-RR-01, FR-RR-02: risiko disimpan sebagai Draft dan dapat diubah sampai diajukan.
export default function RiskForm({ risk, values, fromIncident, maxFactors, library, options, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const owners = options.owners[form.data.org_unit_id] ?? [];
    const title = risk ? t('risks.actions.edit') : t('risks.actions.create');

    // Risk Owner dipilih otomatis bila unit hanya punya satu calon.
    const changeUnit = (unit: string) => {
        const candidates = options.owners[unit] ?? [];
        form.setData((data) => ({ ...data, org_unit_id: unit, owner_id: candidates.length === 1 ? candidates[0].value : '' }));
    };

    const applyTemplate = (id: string) => {
        const template = library.find((item) => item.value === id);
        if (!template) {
            return;
        }
        form.setData((data) => ({
            ...data,
            title: template.title,
            description: template.description,
            risk_category_id: options.categories.some((category) => category.value === template.categoryId) ? template.categoryId : data.risk_category_id,
            causes: template.causes.length > 0 ? template.causes : [''],
            impacts: template.impacts.length > 0 ? template.impacts : [''],
        }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (risk) {
            form.put(urls.submit);
        } else {
            form.post(urls.submit);
        }
    };

    const error = (key: string) => (form.errors as Record<string, string | undefined>)[key];

    return (
        <AppLayout title={title}>
            <PageHeader
                title={title}
                description={risk ? `${risk.code} · ${risk.title}` : t('risks.form_subtitle')}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                    </Button>
                }
            />

            {fromIncident && (
                <Alert className="mb-4" role="status">
                    <Info />
                    <AlertDescription>{t('incidents.proposal_notice')}</AlertDescription>
                </Alert>
            )}

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('risks.sections.identity')} description={t('risks.help.code')}>
                        <div className="grid gap-4 md:grid-cols-2">
                            {library.length > 0 && (
                                <Field id="risk-library" label={t('risks.library.pick')} help={t('risks.library.help')} className="md:col-span-2">
                                    {(aria) => <SelectField {...aria} value="" onChange={applyTemplate} options={library} placeholder={t('risks.library.choose')} />}
                                </Field>
                            )}
                            <Field id="risk-title" label={t('risks.fields.title')} required error={form.errors.title} className="md:col-span-2">
                                {(aria) => <Input {...aria} autoComplete="off" value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} />}
                            </Field>
                            <Field id="risk-description" label={t('risks.fields.description')} error={form.errors.description} className="md:col-span-2">
                                {(aria) => <Textarea {...aria} rows={3} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
                            </Field>
                            <Field id="risk-unit" label={t('risks.fields.unit')} required error={form.errors.org_unit_id}>
                                {(aria) => <SelectField {...aria} value={form.data.org_unit_id} onChange={changeUnit} options={options.units} placeholder={t('master-data.choose')} />}
                            </Field>
                            <Field id="risk-category" label={t('risks.fields.category')} required error={form.errors.risk_category_id}>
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
                            <Field
                                id="risk-owner"
                                label={t('risks.fields.owner')}
                                required
                                error={form.errors.owner_id}
                                help={form.data.org_unit_id !== '' && owners.length === 0 ? t('risks.help.no_owner') : t('risks.help.owner')}
                            >
                                {(aria) => (
                                    <SelectField
                                        {...aria}
                                        value={form.data.owner_id}
                                        onChange={(value) => form.setData('owner_id', value)}
                                        options={owners}
                                        placeholder={t('master-data.choose')}
                                        disabled={form.data.org_unit_id === '' || owners.length === 0}
                                    />
                                )}
                            </Field>
                            <Field id="risk-identified" label={t('risks.fields.identified_at')} required error={form.errors.identified_at}>
                                {(aria) => <Input {...aria} type="date" value={form.data.identified_at} onChange={(event) => form.setData('identified_at', event.target.value)} />}
                            </Field>
                            <Field id="risk-objective" label={t('risks.fields.objective')} help={t('risks.help.objective')} error={form.errors.objective} className="md:col-span-2">
                                {(aria) => <Textarea {...aria} rows={2} value={form.data.objective} onChange={(event) => form.setData('objective', event.target.value)} />}
                            </Field>
                            <Field id="risk-sop-code" label={t('risks.fields.sop_code')} help={t('risks.help.sop_code')} error={form.errors.sop_code}>
                                {(aria) => <Input {...aria} maxLength={50} value={form.data.sop_code} onChange={(event) => form.setData('sop_code', event.target.value)} />}
                            </Field>
                            <Field id="risk-sop-reference" label={t('risks.fields.sop_reference')} help={t('risks.help.sop_reference')} error={form.errors.sop_reference}>
                                {(aria) => <Input {...aria} maxLength={100} value={form.data.sop_reference} onChange={(event) => form.setData('sop_reference', event.target.value)} />}
                            </Field>
                        </div>
                    </FormSection>

                    {(['causes', 'impacts'] as const).map((property) => {
                        const singular = property === 'causes' ? 'cause' : 'impact';
                        const items = form.data[property];
                        const setItems = (next: string[]) => form.setData(property, next.length > 0 ? next : ['']);

                        return (
                            <FormSection key={property} title={t(`risks.fields.${property}`)} description={t(`risks.help.${property}`)} required>
                                <FieldError id={`${property}-error`} message={error(property)} />
                                <ol className="grid gap-3">
                                    {items.map((value, index) => {
                                        const id = `${singular}-${index}`;
                                        const itemError = error(`${property}.${index}`);

                                        return (
                                            <li key={index} className="flex items-start gap-2">
                                                <span className="w-6 pt-2 text-right text-sm text-muted-foreground tabular-nums" aria-hidden="true">
                                                    {index + 1}.
                                                </span>
                                                <div className="grid flex-1 gap-1">
                                                    <label htmlFor={id} className="sr-only">
                                                        {t(`risks.fields.${singular}`)} {index + 1}
                                                    </label>
                                                    <Textarea
                                                        id={id}
                                                        rows={2}
                                                        value={value}
                                                        aria-invalid={itemError ? true : undefined}
                                                        aria-describedby={itemError ? `${id}-error` : undefined}
                                                        onChange={(event) => setItems(items.map((item, i) => (i === index ? event.target.value : item)))}
                                                    />
                                                    <FieldError id={`${id}-error`} message={itemError} />
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="text-destructive"
                                                    disabled={items.length <= 1}
                                                    onClick={() => setItems(items.filter((_, i) => i !== index))}
                                                >
                                                    <Trash2 aria-hidden="true" />
                                                    <span className="sr-only">
                                                        {t('app.actions.delete')}: {t(`risks.fields.${singular}`)} {index + 1}
                                                    </span>
                                                </Button>
                                            </li>
                                        );
                                    })}
                                </ol>
                                {items.length < maxFactors && (
                                    <div>
                                        <Button type="button" variant="outline" size="sm" onClick={() => form.setData(property, [...items, ''])}>
                                            <Plus aria-hidden="true" />
                                            {t(`risks.actions.add_${singular}`)}
                                        </Button>
                                    </div>
                                )}
                            </FormSection>
                        );
                    })}

                    <div className="sticky bottom-0 flex justify-end gap-2 rounded-b-xl border-t bg-background/95 p-4 backdrop-blur">
                        <Button variant="outline" asChild>
                            <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('risks.actions.save_draft')}
                        </Button>
                    </div>
                </Card>
            </form>
        </AppLayout>
    );
}
