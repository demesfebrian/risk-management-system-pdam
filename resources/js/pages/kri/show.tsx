import { Link, router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Pencil } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { KriTrendChart } from '@/components/kri-trend-chart';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { StatusValue, WorkflowData } from '@/types';

type ValueRow = {
    id: number;
    period: string;
    periodDate: string;
    value: string;
    valueInput: string;
    signal: StatusValue;
    note: string;
    noteShort: string;
    creator: string;
    at: string | null;
};

type Props = {
    riskKri: {
        id: number;
        name: string;
        code: string;
        description: string | null;
        unit: string;
        frequency: string;
        direction: string;
        source: string | null;
        yellowThreshold: string;
        redThreshold: string;
        hasThresholds: boolean;
        responsible: string;
        responsibleIsOwner: boolean;
        creator: string;
        createdAt: string;
        status: StatusValue;
        signal: StatusValue | null;
        acceptsValues: boolean;
        periodHelp: string;
    };
    risk: { code: string; title: string; href: string };
    chart: { points: Array<{ period: string; value: number; display: string; status: string }>; yellow: number | null; red: number | null };
    values: ValueRow[];
    today: string;
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean; recordValue: boolean };
    urls: { index: string; edit: string; destroy: string; storeValue: string };
};

export default function RiskKriShow({ riskKri, risk, chart, values, today, workflow, can, urls }: Props) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<string | null>(null);
    const form = useForm({ period_date: today, value: '', note: '' });

    const startEdit = (row: ValueRow) => {
        setEditing(row.period);
        form.clearErrors();
        form.setData({ period_date: row.periodDate, value: row.valueInput, note: row.note });
        document.getElementById('kri-value')?.focus();
    };

    const cancelEdit = () => {
        setEditing(null);
        form.clearErrors();
        form.setData({ period_date: today, value: '', note: '' });
    };

    // FR-KRI-03: nilai pada periode yang sudah terisi ditimpa sebagai koreksi.
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(urls.storeValue, { preserveScroll: true, onSuccess: cancelEdit });
    };

    return (
        <AppLayout title={`${t('kri.title')} · ${risk.code}`}>
            <PageHeader
                title={riskKri.name}
                description={risk.title}
                crumbs={[{ label: t('kri.title'), href: urls.index }, { label: risk.code, href: risk.href }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton destructive className="text-destructive" description={t('kri.confirm_delete')} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        {can.update && (
                            <Button asChild>
                                <Link href={urls.edit}>
                                    <Pencil aria-hidden="true" />
                                    {t('app.actions.edit')}
                                </Link>
                            </Button>
                        )}
                    </>
                }
            >
                <div className="flex flex-wrap gap-1 pt-1">
                    <Status status={riskKri.status} />
                    {riskKri.signal && <Status status={riskKri.signal} />}
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={t('kri.definition')}>
                        <CardContent className="grid gap-3 py-4">
                            <DetailList
                                items={[
                                    { label: t('kri.fields.code'), value: <span className="tabular-nums">{riskKri.code}</span> },
                                    ...(riskKri.description ? [{ label: t('kri.fields.description'), value: riskKri.description }] : []),
                                    { label: t('kri.fields.unit'), value: riskKri.unit },
                                    { label: t('kri.fields.frequency'), value: riskKri.frequency },
                                    { label: t('kri.fields.direction'), value: riskKri.direction },
                                    ...(riskKri.source ? [{ label: t('kri.fields.source'), value: riskKri.source }] : []),
                                    { label: t('kri.fields.yellow_threshold'), value: <span className="tabular-nums">{riskKri.yellowThreshold}</span> },
                                    { label: t('kri.fields.red_threshold'), value: <span className="tabular-nums">{riskKri.redThreshold}</span> },
                                    { label: t('kri.fields.responsible'), value: riskKri.responsibleIsOwner ? t('kri.responsible_owner', { name: riskKri.responsible }) : <Person name={riskKri.responsible} /> },
                                    {
                                        label: t('treatments.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={riskKri.creator} /> · <span className="tabular-nums">{riskKri.createdAt}</span>
                                            </>
                                        ),
                                    },
                                ]}
                            />
                            {!riskKri.hasThresholds && <p className="text-sm text-muted-foreground">{t('kri.help.no_threshold_status')}</p>}
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('kri.trend.title', { unit: riskKri.unit })} empty={chart.points.length === 0 && t('kri.trend.empty')}>
                        <CardContent className="grid gap-2 py-4">
                            <KriTrendChart
                                points={chart.points}
                                yellow={chart.yellow}
                                red={chart.red}
                                unit={riskKri.unit}
                                labels={{ value: t('kri.fields.value'), yellow: t('kri.fields.yellow_threshold'), red: t('kri.fields.red_threshold'), aria: t('kri.trend.aria', { name: riskKri.name }) }}
                            />
                            <p className="text-sm text-muted-foreground">{t('kri.trend.table_hint')}</p>
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('kri.values.title')}>
                        {values.length === 0 ? (
                            <CardContent className="py-4">
                                <p className="text-sm text-muted-foreground">{riskKri.acceptsValues ? t('kri.values.empty') : t('kri.values.not_approved')}</p>
                            </CardContent>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('kri.fields.period')}</TableHead>
                                        <TableHead className="text-right">{t('kri.fields.value')}</TableHead>
                                        <TableHead>{t('kri.fields.signal')}</TableHead>
                                        <TableHead>{t('kri.fields.note')}</TableHead>
                                        <TableHead>{t('kri.fields.recorded_by')}</TableHead>
                                        {can.recordValue && (
                                            <TableHead>
                                                <span className="sr-only">{t('app.actions.label')}</span>
                                            </TableHead>
                                        )}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {values.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>{row.period}</TableCell>
                                            <TableCell className="text-right tabular-nums">{row.value}</TableCell>
                                            <TableCell>
                                                <Status status={row.signal} />
                                            </TableCell>
                                            <TableCell className="min-w-40 whitespace-normal">{row.noteShort}</TableCell>
                                            <TableCell className="whitespace-normal">
                                                <Person name={row.creator} />
                                                <span className="block text-xs text-muted-foreground tabular-nums">{row.at}</span>
                                            </TableCell>
                                            {can.recordValue && (
                                                <TableCell className="text-right">
                                                    <Button variant="outline" size="sm" onClick={() => startEdit(row)}>
                                                        {t('app.actions.edit')}
                                                        <span className="sr-only">: {row.period}</span>
                                                    </Button>
                                                </TableCell>
                                            )}
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}

                        {can.recordValue && (
                            <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
                                <div className="space-y-1">
                                    <h3 className="text-sm font-semibold">{editing ? `${t('kri.values.correct')}: ${editing}` : t('kri.values.new')}</h3>
                                    <p className="text-sm text-muted-foreground">{riskKri.periodHelp}</p>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field id="kri-period" label={t('kri.fields.period')} required error={form.errors.period_date}>
                                        {(aria) => <Input {...aria} type="date" max={today} value={form.data.period_date} onChange={(event) => form.setData('period_date', event.target.value)} />}
                                    </Field>
                                    <Field id="kri-value" label={`${t('kri.fields.value')} (${riskKri.unit})`} required error={form.errors.value}>
                                        {(aria) => <Input {...aria} type="text" inputMode="decimal" autoComplete="off" value={form.data.value} onChange={(event) => form.setData('value', event.target.value)} />}
                                    </Field>
                                    <Field id="kri-note" label={t('kri.fields.note')} error={form.errors.note} className="sm:col-span-2">
                                        {(aria) => <Textarea {...aria} rows={2} value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} />}
                                    </Field>
                                </div>
                                <div className="flex gap-2">
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Spinner aria-hidden="true" />}
                                        {t('kri.actions.record')}
                                    </Button>
                                    {editing && (
                                        <Button type="button" variant="outline" onClick={cancelEdit}>
                                            {t('app.actions.cancel')}
                                        </Button>
                                    )}
                                </div>
                            </form>
                        )}
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <WorkflowPanel workflow={workflow} />
                </div>
            </div>
        </AppLayout>
    );
}
