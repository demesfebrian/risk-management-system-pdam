import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Field } from '@/components/form-field';
import { MasterDataLayout } from '@/components/master-data';
import { DetailList, SectionCard } from '@/components/section-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    current: string | null;
    threshold: string;
    updatedAt: string | null;
    escalatedCount: number;
    can: { update: boolean };
    urls: { update: string };
};

// FR-LE-06: ambang kerugian aktual yang memicu eskalasi ke Direksi dan Risk Admin.
export default function IncidentEscalation({ current, threshold, updatedAt, escalatedCount, can, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm({ threshold });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { preserveScroll: true });
    };

    return (
        <MasterDataLayout title={t('incidents.escalation.title')} description={t('incidents.escalation.subtitle')}>
            <div className="grid gap-6 lg:grid-cols-12">
                <SectionCard title={t('incidents.escalation.title')} className="gap-0 py-0 lg:col-span-7">
                    <CardContent className="py-4">
                        <DetailList
                            items={[
                                {
                                    label: t('incidents.escalation.current'),
                                    value: current ? <span className="tabular-nums">{current}</span> : <StatusBadge tone="neutral">{t('incidents.escalation.disabled')}</StatusBadge>,
                                },
                                ...(updatedAt ? [{ label: t('incidents.escalation.updated_at'), value: <span className="tabular-nums">{updatedAt}</span> }] : []),
                                { label: t('incidents.escalation.count'), value: <span className="tabular-nums">{escalatedCount}</span> },
                            ]}
                        />
                    </CardContent>
                    {can.update && (
                        <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
                            <Field id="escalation-threshold" label={t('incidents.escalation.threshold')} help={t('incidents.escalation.help')} error={form.errors.threshold} className="max-w-sm">
                                {(aria) => (
                                    <div className="relative">
                                        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground" aria-hidden="true">
                                            Rp
                                        </span>
                                        <Input {...aria} inputMode="decimal" autoComplete="off" className="pl-9 text-right tabular-nums" value={form.data.threshold} onChange={(event) => form.setData('threshold', event.target.value)} />
                                    </div>
                                )}
                            </Field>
                            <div>
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Spinner aria-hidden="true" />}
                                    {t('app.actions.save')}
                                </Button>
                            </div>
                        </form>
                    )}
                </SectionCard>

                <Card className="lg:col-span-5">
                    <CardContent className="grid gap-2">
                        <h2 className="text-sm font-semibold">{t('incidents.escalation.how_title')}</h2>
                        <p className="text-sm text-muted-foreground">{t('incidents.escalation.how')}</p>
                    </CardContent>
                </Card>
            </div>
        </MasterDataLayout>
    );
}
