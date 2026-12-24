import { Link, useForm } from '@inertiajs/react';
import { BookOpenCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { SectionCard } from '@/components/section-card';
import { Status, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';

type ReportRow = {
    id: number;
    href: string;
    title: string;
    range: string;
    due: string | null;
    late: boolean;
    publishedAt: string | null;
    publisher: string | null;
    scans: number;
    status: StatusValue;
};

type TypeOption = Option & { periods: Option[] };

type Props = {
    reports: { data: ReportRow[]; meta: PaginationMeta };
    types: TypeOption[];
    can: { create: boolean };
    urls: { store: string };
};

// FR-RP-08: laporan bulanan, triwulanan, dan tahunan Tim MR.
export default function TeamReportIndex({ reports, types, can, urls }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout title={t('team-reports.title')}>
            <PageHeader title={t('team-reports.title')} description={t('team-reports.subtitle')} />

            <div className="grid grid-cols-[minmax(0,1fr)] gap-6">
                {can.create && <CreateForm types={types} url={urls.store} />}

                <Card className="gap-0 py-0">
                    {reports.data.length === 0 ? (
                        <EmptyState icon={BookOpenCheck} title={t('team-reports.empty')} />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('team-reports.fields.report')}</TableHead>
                                    <TableHead>{t('team-reports.fields.due')}</TableHead>
                                    <TableHead>{t('team-reports.fields.published')}</TableHead>
                                    <TableHead className="text-right">{t('team-reports.fields.scans')}</TableHead>
                                    <TableHead>{t('team-reports.fields.status')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {reports.data.map((report) => (
                                    <TableRow key={report.id}>
                                        <TableCell className="min-w-56 whitespace-normal">
                                            <Link href={report.href} className="font-medium hover:underline">
                                                {report.title}
                                            </Link>
                                            <p className="text-sm text-muted-foreground tabular-nums">{report.range}</p>
                                        </TableCell>
                                        <TableCell className="tabular-nums">{report.due ?? '–'}</TableCell>
                                        <TableCell>
                                            {report.publishedAt ? (
                                                <>
                                                    <span className="tabular-nums">{report.publishedAt}</span> · {report.publisher}
                                                </>
                                            ) : (
                                                '–'
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{report.scans}</TableCell>
                                        <TableCell>
                                            <div className="flex flex-wrap gap-1">
                                                <Status status={report.status} />
                                                {report.late && <StatusBadge tone="warning">{t('team-reports.late')}</StatusBadge>}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                    {(reports.meta.prev || reports.meta.next) && <Pagination meta={reports.meta} />}
                </Card>
            </div>
        </AppLayout>
    );
}

function CreateForm({ types, url }: { types: TypeOption[]; url: string }) {
    const { t } = useTranslation();
    const form = useForm({ type: 'monthly', start_date: '' });
    const periods = types.find((type) => type.value === form.data.type)?.periods ?? [];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url);
    };

    return (
        <SectionCard title={t('team-reports.form.new')}>
            <form onSubmit={submit} noValidate className="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto]">
                <Field id="team-report-type" label={t('team-reports.fields.type')} required error={form.errors.type} help={t('team-reports.form.new_help')}>
                    {(aria) => <SelectField {...aria} value={form.data.type} onChange={(type) => form.setData({ type, start_date: '' })} options={types} placeholder="" />}
                </Field>
                <Field id="team-report-period" label={t('team-reports.fields.period')} required error={form.errors.start_date} help={periods.length === 0 ? t('team-reports.form.no_periods') : undefined}>
                    {(aria) => (
                        <SelectField
                            {...aria}
                            value={form.data.start_date}
                            onChange={(value) => form.setData('start_date', value)}
                            options={periods}
                            placeholder={t('team-reports.form.choose_period')}
                            disabled={periods.length === 0}
                        />
                    )}
                </Field>
                <div className="lg:pt-[1.375rem]">
                    <Button type="submit" disabled={form.processing || periods.length === 0}>
                        {form.processing && <Spinner aria-hidden="true" />}
                        {t('team-reports.actions.create')}
                    </Button>
                </div>
            </form>
        </SectionCard>
    );
}
