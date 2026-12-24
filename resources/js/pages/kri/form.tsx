import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field, FormSection, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option } from '@/types';

type Values = { kri_id: string; yellow_threshold: string; red_threshold: string; responsible_id: string };

type KriOption = { value: string; label: string; unit: string; frequency: string; direction: string; description: string | null; thresholdHelp: string };

type Props = {
    isEdit: boolean;
    risk: { code: string; title: string };
    values: Values;
    kris: KriOption[];
    responsibles: Option[];
    owner: string;
    urls: { submit: string; cancel: string };
};

// Radix Select tidak menerima nilai kosong, jadi "tanpa penunjukan khusus" memakai penanda ini.
const RISK_OWNER = 'owner';

// FR-KRI-01, FR-KRI-02: memasang KRI dari pustaka ke risiko beserta ambang batasnya.
export default function RiskKriForm({ isEdit, risk, values, kris, responsibles, owner, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const title = isEdit ? t('kri.actions.edit') : t('kri.actions.assign');
    const selected = kris.find((kri) => kri.value === form.data.kri_id) ?? null;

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
                crumbs={[{ label: risk.code, href: urls.cancel }, { label: t('kri.title') }]}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={urls.cancel}>{t('app.actions.cancel')}</Link>
                    </Button>
                }
            />

            <form onSubmit={submit} noValidate>
                <Card className="gap-0 py-0">
                    <FormSection title={t('kri.fields.kri')} description={t('kri.form_subtitle')}>
                        {isEdit ? (
                            <p className="font-medium">{selected?.label}</p>
                        ) : (
                            <Field id="kri-select" label={t('kri.fields.kri')} required error={form.errors.kri_id} help={kris.length === 0 ? t('kri.help.no_kri') : t('kri.help.kri')}>
                                {(aria) => (
                                    <SelectField {...aria} value={form.data.kri_id} onChange={(value) => form.setData('kri_id', value)} options={kris} placeholder={t('master-data.choose')} disabled={kris.length === 0} />
                                )}
                            </Field>
                        )}

                        {selected && (
                            <DetailList
                                items={[
                                    { label: t('kri.fields.unit'), value: selected.unit },
                                    { label: t('kri.fields.frequency'), value: selected.frequency },
                                    { label: t('kri.fields.direction'), value: selected.direction },
                                    ...(selected.description ? [{ label: t('kri.fields.description'), value: selected.description }] : []),
                                ]}
                            />
                        )}
                    </FormSection>

                    <FormSection title={t('kri.thresholds')} description={selected ? selected.thresholdHelp : t('kri.help.thresholds_generic')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field id="kri-yellow" label={t('kri.fields.yellow_threshold')} error={form.errors.yellow_threshold}>
                                {(aria) => (
                                    <Input {...aria} type="text" inputMode="decimal" autoComplete="off" value={form.data.yellow_threshold} onChange={(event) => form.setData('yellow_threshold', event.target.value)} />
                                )}
                            </Field>
                            <Field id="kri-red" label={t('kri.fields.red_threshold')} error={form.errors.red_threshold}>
                                {(aria) => (
                                    <Input {...aria} type="text" inputMode="decimal" autoComplete="off" value={form.data.red_threshold} onChange={(event) => form.setData('red_threshold', event.target.value)} />
                                )}
                            </Field>
                        </div>
                        <p className="text-sm text-muted-foreground">{t('kri.help.threshold_blank')}</p>
                    </FormSection>

                    <FormSection title={t('kri.fields.responsible')} description={t('kri.help.responsible')}>
                        <Field id="kri-responsible" label={t('kri.fields.responsible')} error={form.errors.responsible_id}>
                            {(aria) => (
                                <SelectField
                                    {...aria}
                                    value={form.data.responsible_id === '' ? RISK_OWNER : form.data.responsible_id}
                                    onChange={(value) => form.setData('responsible_id', value === RISK_OWNER ? '' : value)}
                                    options={[{ value: RISK_OWNER, label: t('kri.responsible_owner', { name: owner }) }, ...responsibles]}
                                    placeholder={t('kri.fields.responsible')}
                                />
                            )}
                        </Field>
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
