import { Link, useForm } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useRef, type FormEvent } from 'react';
import { Field } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';

type Props = {
    maxRows: number;
    rules: string[];
    report: { total: number; checkedRows: number; errors: Array<{ row: number; column: string; message: string }> } | null;
    failure: string | null;
    summary: { created: number; corrected: number; statuses: Array<{ value: string; label: string; tone: string; count: number }> } | null;
    urls: { kri: string; template: string; store: string };
};

// FR-KRI-03: file diperiksa seluruhnya dulu; satu baris error berarti tidak ada nilai yang disimpan.
export default function KriImport({ maxRows, rules, report, failure, summary, urls }: Props) {
    const { t } = useTranslation();
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ file: File | null }>({ file: null });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(urls.store, {
            forceFormData: true,
            onFinish: () => {
                form.reset();
                if (input.current) {
                    input.current.value = '';
                }
            },
        });
    };

    return (
        <AppLayout title={t('kri.import.title')}>
            <PageHeader title={t('kri.import.title')} description={t('kri.import.subtitle', { max: maxRows })} crumbs={[{ label: t('kri.title'), href: urls.kri }, { label: t('kri.import.title') }]} />

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <SectionCard title={t('kri.import.steps.template_title')}>
                        <CardContent className="grid gap-4 py-4">
                            <p className="text-sm text-muted-foreground">{t('kri.import.steps.template_help')}</p>
                            <div>
                                <Button variant="outline" asChild>
                                    <a href={urls.template}>
                                        <Download aria-hidden="true" />
                                        {t('kri.import.actions.template')}
                                    </a>
                                </Button>
                            </div>
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('kri.import.steps.upload_title')}>
                        <CardContent className="py-4">
                            <form onSubmit={submit} noValidate className="grid gap-4">
                                <Field id="kri-import-file" label={t('kri.import.file')} help={t('kri.import.file_help')} error={form.errors.file}>
                                    {(aria) => <Input {...aria} ref={input} type="file" accept=".xlsx" onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)} />}
                                </Field>
                                <div>
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Spinner aria-hidden="true" />}
                                        {form.processing ? t('kri.import.checking') : t('kri.import.actions.import')}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    {report && report.total > 0 && (
                        <div role="alert">
                            <SectionCard title={<span className="text-destructive">{t('kri.import.report.title')}</span>}>
                                <CardContent className="grid gap-1 py-4 text-sm">
                                    <p>{t('kri.import.report.summary', { errors: report.total, rows: report.checkedRows })}</p>
                                    {report.total > report.errors.length && <p className="text-muted-foreground">{t('kri.import.report.truncated', { shown: report.errors.length })}</p>}
                                </CardContent>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('kri.import.report.row')}</TableHead>
                                            <TableHead>{t('kri.import.report.column')}</TableHead>
                                            <TableHead>{t('kri.import.report.message')}</TableHead>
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

                    {failure && (
                        <div role="alert">
                            <SectionCard title={<span className="text-destructive">{t('kri.import.result.failed')}</span>}>
                                <CardContent className="py-4 text-sm">{failure}</CardContent>
                            </SectionCard>
                        </div>
                    )}

                    {summary && (
                        <SectionCard title={t('kri.import.result.title')}>
                            <CardContent className="grid gap-3 py-4 text-sm" role="status">
                                <p>{t('kri.import.result.completed', { count: summary.created + summary.corrected, created: summary.created, corrected: summary.corrected })}</p>
                                <ul className="flex flex-wrap gap-2">
                                    {summary.statuses.map((status) => (
                                        <li key={status.value}>
                                            <StatusBadge tone={status.tone}>
                                                {status.label}: <span className="tabular-nums">{status.count}</span>
                                            </StatusBadge>
                                        </li>
                                    ))}
                                </ul>
                                <div>
                                    <Button variant="outline" asChild>
                                        <Link href={urls.kri}>{t('kri.import.result.open_list')}</Link>
                                    </Button>
                                </div>
                            </CardContent>
                        </SectionCard>
                    )}

                    {!(report && report.total > 0) && !failure && !summary && (
                        <SectionCard title={t('kri.import.rules.title')}>
                            <CardContent className="py-4">
                                <ul className="grid list-disc gap-1 pl-5 text-sm">
                                    {rules.map((rule) => (
                                        <li key={rule}>{rule}</li>
                                    ))}
                                </ul>
                            </CardContent>
                        </SectionCard>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
