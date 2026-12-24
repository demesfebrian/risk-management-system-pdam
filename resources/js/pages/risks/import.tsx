import { Link, useForm, usePoll } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useEffect, useRef, type FormEvent } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { StatusValue } from '@/types';

type Props = {
    maxRows: number;
    periods: Array<{ value: string; label: string }>;
    report: { total: number; checkedRows: number; errors: Array<{ row: number; column: string; message: string }> } | null;
    current: { id: number; status: StatusValue; finished: boolean; completed: boolean; rowCount: number; createdCodes: string[]; error: string | null } | null;
    recent: Array<{ id: number; at: string; name: string; rows: number; status: StatusValue }>;
    urls: { risks: string; template: string; store: string; drafts: string };
};

// FR-RR-05: file diperiksa seluruhnya dulu; hanya file tanpa kesalahan yang disimpan oleh queue worker.
export default function RiskImport({ maxRows, periods, report, current, recent, urls }: Props) {
    const { t } = useTranslation();
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ file: File | null; risk_period_id: string }>({ file: null, risk_period_id: '' });
    const waiting = current !== null && !current.finished;

    // Status impor diperbarui otomatis selama queue worker masih memproses.
    const { stop, start } = usePoll(2000, { only: ['current', 'recent'] }, { autoStart: false });
    useEffect(() => {
        if (waiting) {
            start();
        }
        return stop;
    }, [waiting, start, stop]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(urls.store, {
            forceFormData: true,
            onFinish: () => {
                form.reset('file');
                if (input.current) {
                    input.current.value = '';
                }
            },
        });
    };

    return (
        <AppLayout title={t('risks.import.title')}>
            <PageHeader
                title={t('risks.import.title')}
                description={t('risks.import.subtitle', { max: maxRows })}
                crumbs={[{ label: t('risks.title'), href: urls.risks }, { label: t('risks.import.title') }]}
            />

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <SectionCard title={t('risks.import.steps.template_title')}>
                        <CardContent className="grid gap-4 py-4">
                            <p className="text-sm text-muted-foreground">{t('risks.import.steps.template_help')}</p>
                            <div>
                                <Button variant="outline" asChild>
                                    <a href={urls.template}>
                                        <Download aria-hidden="true" />
                                        {t('risks.import.actions.template')}
                                    </a>
                                </Button>
                            </div>
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('risks.import.steps.upload_title')}>
                        <CardContent className="py-4">
                            <form onSubmit={submit} noValidate className="grid gap-4">
                                <Field id="import-file" label={t('risks.import.file')} help={t('risks.import.file_help')} error={form.errors.file}>
                                    {(aria) => <Input {...aria} ref={input} type="file" accept=".xlsx" onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)} />}
                                </Field>
                                <Field id="import-period" label={t('risks.import.period')} help={t('risks.import.period_help')} error={form.errors.risk_period_id}>
                                    {(aria) => <SelectField {...aria} value={form.data.risk_period_id} onChange={(value) => form.setData('risk_period_id', value)} options={periods} placeholder={t('risks.import.period_placeholder')} />}
                                </Field>
                                <div>
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Spinner aria-hidden="true" />}
                                        {form.processing ? t('risks.import.checking') : t('risks.import.actions.check')}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    {report && report.total > 0 && (
                        <div role="alert">
                            <SectionCard title={<span className="text-destructive">{t('risks.import.report.title')}</span>}>
                                <CardContent className="grid gap-1 py-4 text-sm">
                                    <p>{t('risks.import.report.summary', { errors: report.total, rows: report.checkedRows })}</p>
                                    {report.total > report.errors.length && <p className="text-muted-foreground">{t('risks.import.report.truncated', { shown: report.errors.length })}</p>}
                                </CardContent>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('risks.import.report.row')}</TableHead>
                                            <TableHead>{t('risks.import.report.column')}</TableHead>
                                            <TableHead>{t('risks.import.report.message')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {report.errors.map((error, index) => (
                                            <TableRow key={index}>
                                                <TableCell className="tabular-nums">{error.row}</TableCell>
                                                <TableCell>{error.column}</TableCell>
                                                <TableCell className="whitespace-normal">{error.message}</TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </SectionCard>
                        </div>
                    )}

                    {current && (
                        <SectionCard title={t('risks.import.result.title')} action={<Status status={current.status} />}>
                            <CardContent className="grid gap-3 py-4 text-sm" role="status">
                                {!current.finished ? (
                                    <p>{t('risks.import.result.waiting', { rows: current.rowCount })}</p>
                                ) : current.completed ? (
                                    <>
                                        <p>{t('risks.import.result.completed', { count: current.createdCodes.length })}</p>
                                        <p className="text-muted-foreground tabular-nums">
                                            {current.createdCodes.slice(0, 30).join(', ')}
                                            {current.createdCodes.length > 30 && ', …'}
                                        </p>
                                        <div>
                                            <Button variant="outline" asChild>
                                                <Link href={urls.drafts}>{t('risks.import.result.open_register')}</Link>
                                            </Button>
                                        </div>
                                    </>
                                ) : (
                                    <>
                                        <p className="text-destructive">{t('risks.import.result.failed')}</p>
                                        <p>{current.error}</p>
                                    </>
                                )}
                            </CardContent>
                        </SectionCard>
                    )}

                    <SectionCard title={t('risks.import.history.title')} empty={recent.length === 0 && t('risks.import.history.empty')}>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('risks.import.history.time')}</TableHead>
                                    <TableHead>{t('risks.import.file')}</TableHead>
                                    <TableHead>{t('risks.import.history.rows')}</TableHead>
                                    <TableHead>{t('risks.fields.status')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {recent.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="tabular-nums">{item.at}</TableCell>
                                        <TableCell className="break-all whitespace-normal">{item.name}</TableCell>
                                        <TableCell className="tabular-nums">{item.rows}</TableCell>
                                        <TableCell>
                                            <Status status={item.status} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </SectionCard>
                </div>
            </div>
        </AppLayout>
    );
}
