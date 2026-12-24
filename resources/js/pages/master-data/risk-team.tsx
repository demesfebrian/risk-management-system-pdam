import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { MasterDataLayout } from '@/components/master-data';
import { SectionCard } from '@/components/section-card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type Props = {
    chairs: Array<{ name: string; units: string }>;
    alternateId: string;
    candidates: Option[];
    monthlyDueDay: number;
    maxDueDay: number;
    can: { update: boolean };
    urls: { update: string };
};

// Radix Select tidak menerima nilai kosong, jadi "belum ditunjuk" memakai nilai pengganti ini.
const NONE = 'none';

// FR-RT-08: pemberi pendapat atas penerimaan risiko; FR-RP-08: batas penerbitan laporan bulanan.
export default function RiskTeam({ chairs, alternateId, candidates, monthlyDueDay, maxDueDay, can, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm({ alternate_id: alternateId, monthly_due_day: String(monthlyDueDay) });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { preserveScroll: true });
    };

    return (
        <MasterDataLayout title={t('master-data.risk_team.title')} description={t('master-data.risk_team.subtitle')}>
            <div className="grid gap-6 lg:grid-cols-12">
                <SectionCard title={t('master-data.risk_team.title')} className="gap-0 py-0 lg:col-span-7">
                    <CardContent className="grid gap-2 py-4 text-sm">
                        <h3 className="text-muted-foreground">{t('master-data.risk_team.chairs')}</h3>
                        {chairs.length === 0 ? (
                            <p>{t('master-data.risk_team.no_chair')}</p>
                        ) : (
                            <ul className="grid gap-1">
                                {chairs.map((chair) => (
                                    <li key={chair.name + chair.units}>
                                        {chair.name}
                                        {chair.units && <span className="text-muted-foreground"> · {chair.units}</span>}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                    <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
                        <Field id="risk-team-alternate" label={t('master-data.risk_team.alternate')} help={t('master-data.risk_team.alternate_help')} error={form.errors.alternate_id}>
                            {(aria) => (
                                <SelectField
                                    {...aria}
                                    value={form.data.alternate_id === '' ? NONE : form.data.alternate_id}
                                    onChange={(value) => form.setData('alternate_id', value === NONE ? '' : value)}
                                    options={[{ value: NONE, label: t('master-data.risk_team.none') }, ...candidates]}
                                    placeholder={t('master-data.risk_team.none')}
                                    disabled={!can.update}
                                />
                            )}
                        </Field>
                        <Field id="risk-team-due-day" label={t('master-data.risk_team.due_day')} required help={t('master-data.risk_team.due_day_help', { max: maxDueDay })} error={form.errors.monthly_due_day}>
                            {(aria) => (
                                <Input {...aria} type="number" min={1} max={maxDueDay} className="max-w-32" value={form.data.monthly_due_day} onChange={(event) => form.setData('monthly_due_day', event.target.value)} disabled={!can.update} />
                            )}
                        </Field>
                        {can.update && (
                            <div>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Spinner aria-hidden="true" />}
                                    {t('app.actions.save')}
                                </Button>
                            </div>
                        )}
                    </form>
                </SectionCard>

                <Card className="lg:col-span-5">
                    <CardContent className="grid gap-2">
                        <h2 className="text-sm font-semibold">{t('master-data.risk_team.how_title')}</h2>
                        <p className="text-sm text-muted-foreground">{t('master-data.risk_team.how')}</p>
                    </CardContent>
                </Card>
            </div>
        </MasterDataLayout>
    );
}
