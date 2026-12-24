import { Link, useForm } from '@inertiajs/react';
import { Info, TriangleAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, FormSection, SelectField } from '@/components/form-field';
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
    response: string;
    action_plan: string;
    pic_id: string;
    start_date: string;
    due_date: string;
    budget: string;
    expected_output: string;
    valid_until: string;
    options_considered: string;
    ongoing_controls: string;
    monitored_kris: string;
};

type Props = {
    isEdit: boolean;
    risk: { code: string; title: string };
    values: Values;
    needsDireksi: boolean;
    acceptValue: string;
    acceptanceAllowed: boolean;
    acceptanceMaxDate: string;
    options: { responses: Option[]; pics: Option[] };
    urls: { submit: string; cancel: string };
};

// FR-RT-01, FR-RT-02, FR-RT-07: respons Terima hanya memerlukan justifikasi, tanpa rencana aksi.
export default function TreatmentForm({ isEdit, risk, values, needsDireksi, acceptValue, acceptanceAllowed, acceptanceMaxDate, options, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const title = isEdit ? t('treatments.actions.edit') : t('treatments.actions.create');
    const isAcceptance = form.data.response === acceptValue;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (isEdit) {
            form.put(urls.submit);
        } else {
            form.post(urls.submit);
        }
    };

    return (
        <AppLayout title={title}>
            <PageHeader
                title={title}
                description={risk.title}
                crumbs={[{ label: risk.code, href: urls.cancel }, { label: t('treatments.title') }]}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                    </Button>
                }
            />

            {!acceptanceAllowed && (
                <Alert className="mb-4" role="status">
                    <Info />
                    <AlertDescription>{t('treatments.help.acceptance_not_allowed')}</AlertDescription>
                </Alert>
            )}

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('treatments.fields.action_plan')} description={t('treatments.form_subtitle')}>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field id="treatment-response" label={t('treatments.fields.response')} required error={form.errors.response}>
                                {(aria) => (
                                    <SelectField {...aria} value={form.data.response} onChange={(value) => form.setData('response', value)} options={acceptanceAllowed ? options.responses : options.responses.filter((option) => option.value !== acceptValue)} placeholder={t('master-data.choose')} />
                                )}
                            </Field>

                            {isAcceptance ? (
                                <>
                                    <Alert className="md:col-span-2" role="status">
                                        {needsDireksi ? <TriangleAlert /> : <Info />}
                                        <AlertDescription>{needsDireksi ? t('treatments.help.acceptance_direksi') : t('treatments.help.acceptance_owner')}</AlertDescription>
                                    </Alert>
                                    <Field id="treatment-valid-until" label={t('treatments.fields.valid_until')} required help={t('treatments.help.valid_until')} error={form.errors.valid_until}>
                                        {(aria) => <Input {...aria} type="date" max={acceptanceMaxDate} value={form.data.valid_until} onChange={(event) => form.setData('valid_until', event.target.value)} />}
                                    </Field>
                                </>
                            ) : (
                                <Field
                                    id="treatment-pic"
                                    label={t('treatments.fields.pic')}
                                    required
                                    error={form.errors.pic_id}
                                    help={options.pics.length === 0 ? t('treatments.help.no_pic') : t('treatments.help.pic')}
                                >
                                    {(aria) => (
                                        <SelectField
                                            {...aria}
                                            value={form.data.pic_id}
                                            onChange={(value) => form.setData('pic_id', value)}
                                            options={options.pics}
                                            placeholder={t('master-data.choose')}
                                            disabled={options.pics.length === 0}
                                        />
                                    )}
                                </Field>
                            )}

                            <Field
                                id="treatment-plan"
                                label={isAcceptance ? t('treatments.fields.acceptance_justification') : t('treatments.fields.action_plan')}
                                required
                                error={form.errors.action_plan}
                                className="md:col-span-2"
                            >
                                {(aria) => <Textarea {...aria} rows={4} value={form.data.action_plan} onChange={(event) => form.setData('action_plan', event.target.value)} />}
                            </Field>

                            {isAcceptance &&
                                (['options_considered', 'ongoing_controls', 'monitored_kris'] as const).map((key) => (
                                    <Field key={key} id={`treatment-${key}`} label={t(`treatments.fields.${key}`)} help={t(`treatments.help.${key}`)} error={form.errors[key]} className={key === 'options_considered' ? 'md:col-span-2' : undefined}>
                                        {(aria) => <Textarea {...aria} rows={3} value={form.data[key]} onChange={(event) => form.setData(key, event.target.value)} />}
                                    </Field>
                                ))}

                            {!isAcceptance && (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-3 md:col-span-2">
                                        <Field id="treatment-start" label={t('treatments.fields.start_date')} required error={form.errors.start_date}>
                                            {(aria) => <Input {...aria} type="date" value={form.data.start_date} onChange={(event) => form.setData('start_date', event.target.value)} />}
                                        </Field>
                                        <Field id="treatment-due" label={t('treatments.fields.due_date')} required error={form.errors.due_date}>
                                            {(aria) => <Input {...aria} type="date" value={form.data.due_date} onChange={(event) => form.setData('due_date', event.target.value)} />}
                                        </Field>
                                        <Field id="treatment-budget" label={t('treatments.fields.budget')} help={t('treatments.help.budget')} error={form.errors.budget}>
                                            {(aria) => (
                                                <Input {...aria} type="text" inputMode="decimal" autoComplete="off" value={form.data.budget} onChange={(event) => form.setData('budget', event.target.value)} />
                                            )}
                                        </Field>
                                    </div>
                                    <Field id="treatment-output" label={t('treatments.fields.expected_output')} required error={form.errors.expected_output} className="md:col-span-2">
                                        {(aria) => <Textarea {...aria} rows={2} value={form.data.expected_output} onChange={(event) => form.setData('expected_output', event.target.value)} />}
                                    </Field>
                                </>
                            )}
                        </div>
                    </FormSection>

                    <div className="sticky bottom-0 flex justify-end gap-2 rounded-b-xl border-t bg-background/95 p-4 backdrop-blur">
                        <Button variant="outline" asChild>
                            <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner aria-hidden="true" />}
                            {t('treatments.actions.save_draft')}
                        </Button>
                    </div>
                </Card>
            </form>
        </AppLayout>
    );
}
