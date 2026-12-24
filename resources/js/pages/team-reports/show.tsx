import { router, useForm } from '@inertiajs/react';
import { cn } from 'cn';
import { Download, Info } from 'lucide-react';
import type { FormEvent } from 'react';
import { AttachmentsCard } from '@/components/attachments-card';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status, StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { AttachmentsData, StatusValue } from '@/types';

type Cell = { text: string; background: string | null; color: string | null };

type Section = {
    title: string;
    columns: Array<{ label: string; numeric: boolean }>;
    rows: Cell[][];
    footer: Cell[] | null;
    note: string | null;
    text: string | null;
};

type NarrativeField = { name: string; label: string; value: string };
type TopRisk = { risk_id: number; code: string; title: string; text: string };

type Props = {
    report: {
        title: string;
        status: StatusValue;
        due: string | null;
        late: boolean;
        hasEnded: boolean;
        isMonthly: boolean;
        narrative: NarrativeField[];
        topRisks: TopRisk[];
    };
    document: { meta: Array<{ label: string; value: string }>; sections: Section[]; attachments: Array<{ title: string; rows: number }> };
    attachments: AttachmentsData | null;
    can: { edit: boolean; publish: boolean; delete: boolean };
    urls: { index: string; update: string; publish: string; destroy: string; pdf: string; xlsx: string };
};

// FR-RP-08: angka di halaman ini berasal dari dokumen yang sama dengan PDF dan Excel.
export default function TeamReportShow({ report, document, attachments, can, urls }: Props) {
    const { t } = useTranslation();

    return (
        <AppLayout title={report.title}>
            <PageHeader
                title={report.title}
                description={report.due ? t('team-reports.due_on', { date: report.due }) : undefined}
                crumbs={[{ label: t('team-reports.title'), href: urls.index }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton destructive className="text-destructive" description={t('team-reports.confirm.delete')} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        <Button variant="outline" asChild>
                            <a href={urls.xlsx}>
                                <Download aria-hidden="true" />
                                {t('team-reports.actions.xlsx')}
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={urls.pdf}>
                                <Download aria-hidden="true" />
                                {t('team-reports.actions.pdf')}
                            </a>
                        </Button>
                        {can.publish && (
                            <ConfirmButton description={t('team-reports.confirm.publish')} confirmLabel={t('team-reports.actions.publish')} onConfirm={() => router.post(urls.publish, {}, { preserveScroll: true })}>
                                {t('team-reports.actions.publish')}
                            </ConfirmButton>
                        )}
                    </>
                }
            >
                <div className="flex flex-wrap gap-1 pt-1">
                    <Status status={report.status} />
                    {report.late && <StatusBadge tone="warning">{t('team-reports.late')}</StatusBadge>}
                </div>
            </PageHeader>

            <div className="grid grid-cols-[minmax(0,1fr)] gap-6">
                {can.edit && !report.hasEnded && <Notice text={t('team-reports.not_ended')} />}
                {report.status.value === 'published' && <Notice text={t('team-reports.published_note')} />}

                {can.edit && <NarrativeForm report={report} url={urls.update} />}
                {attachments && <AttachmentsCard attachments={attachments} />}

                <SectionCard title={t('team-reports.fields.report')}>
                    <CardContent className="py-4">
                        <DetailList items={document.meta} />
                    </CardContent>
                </SectionCard>

                {document.sections.map((section, index) => (
                    <ReportSection key={`${index}-${section.title}`} section={section} emptyText={t('reports.empty')} />
                ))}

                <SectionCard title={t('team-reports.attachments')}>
                    <CardContent className="grid gap-3 py-4 text-sm">
                        <p className="text-muted-foreground">{t('team-reports.attachments_help')}</p>
                        <ul className="grid gap-1">
                            {document.attachments.map((attachment, index) => (
                                <li key={`${index}-${attachment.title}`}>
                                    {attachment.title} · <span className="text-muted-foreground tabular-nums">{t('team-reports.rows', { count: attachment.rows })}</span>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </SectionCard>
            </div>
        </AppLayout>
    );
}

function Notice({ text }: { text: string }) {
    return (
        <Alert role="status">
            <Info />
            <AlertDescription>{text}</AlertDescription>
        </Alert>
    );
}

function NarrativeForm({ report, url }: { report: Props['report']; url: string }) {
    const { t } = useTranslation();
    const form = useForm({
        fields: Object.fromEntries(report.narrative.map((field) => [field.name, field.value])) as Record<string, string>,
        risks: report.topRisks,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform(({ fields, risks }) => ({
            ...fields,
            ...(report.isMonthly ? {} : { risk_decisions: risks.map(({ risk_id, text }) => ({ risk_id, text })) }),
        }));
        form.put(url, { preserveScroll: true });
    };

    return (
        <SectionCard title={t('team-reports.form.narrative')}>
            <form onSubmit={submit} noValidate className="grid gap-4 p-6">
                <p className="text-sm text-muted-foreground">{t('team-reports.form.narrative_help')}</p>
                {report.narrative.map((field) => (
                    <Field key={field.name} id={`team-report-${field.name}`} label={field.label} required error={errors[field.name]}>
                        {(aria) => (
                            <Textarea
                                {...aria}
                                rows={4}
                                maxLength={report.isMonthly ? 1000 : 5000}
                                value={form.data.fields[field.name]}
                                onChange={(event) => form.setData('fields', { ...form.data.fields, [field.name]: event.target.value })}
                            />
                        )}
                    </Field>
                ))}
                {form.data.risks.length > 0 && (
                    <fieldset className="grid gap-4 border-t pt-4">
                        <legend className="sr-only">{t('team-reports.form.per_risk')}</legend>
                        <div className="space-y-1">
                            <h3 className="text-sm font-semibold" aria-hidden="true">
                                {t('team-reports.form.per_risk')}
                            </h3>
                            <p className="text-sm text-muted-foreground">{t('team-reports.form.per_risk_help')}</p>
                        </div>
                        <div className="grid gap-4 lg:grid-cols-2">
                            {form.data.risks.map((risk, index) => (
                                <Field key={risk.risk_id} id={`team-report-risk-${risk.risk_id}`} label={`${risk.code} · ${risk.title}`} error={errors[`risk_decisions.${index}.text`]}>
                                    {(aria) => (
                                        <Textarea
                                            {...aria}
                                            rows={2}
                                            maxLength={500}
                                            value={risk.text}
                                            onChange={(event) =>
                                                form.setData(
                                                    'risks',
                                                    form.data.risks.map((row) => (row.risk_id === risk.risk_id ? { ...row, text: event.target.value } : row)),
                                                )
                                            }
                                        />
                                    )}
                                </Field>
                            ))}
                        </div>
                    </fieldset>
                )}
                <div>
                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <Spinner aria-hidden="true" />}
                        {t('team-reports.actions.save')}
                    </Button>
                </div>
            </form>
        </SectionCard>
    );
}

function ReportSection({ section, emptyText }: { section: Section; emptyText: string }) {
    if (section.text !== null) {
        return (
            <SectionCard title={section.title}>
                <CardContent className="py-4 text-sm whitespace-pre-line">{section.text}</CardContent>
            </SectionCard>
        );
    }

    return (
        <SectionCard title={section.title} empty={section.rows.length === 0 && emptyText}>
            <Table>
                <TableHeader>
                    <TableRow>
                        {section.columns.map((column, index) => (
                            <TableHead key={index} className={cn('whitespace-normal', column.numeric && 'text-right')}>
                                {column.label}
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {section.rows.map((row, index) => (
                        <TableRow key={index}>
                            <Cells row={row} columns={section.columns} />
                        </TableRow>
                    ))}
                </TableBody>
                {section.footer && (
                    <TableFooter>
                        <TableRow>
                            <Cells row={section.footer} columns={section.columns} />
                        </TableRow>
                    </TableFooter>
                )}
            </Table>
            {section.note && <p className="border-t px-6 py-3 text-sm text-muted-foreground">{section.note}</p>}
        </SectionCard>
    );
}

function Cells({ row, columns }: { row: Cell[]; columns: Section['columns'] }) {
    return row.map((cell, index) => (
        <TableCell
            key={index}
            className={cn('min-w-24 align-top whitespace-pre-line', columns[index]?.numeric && 'text-right tabular-nums')}
            style={cell.background ? { backgroundColor: cell.background, color: cell.color ?? undefined } : undefined}
        >
            {cell.text}
        </TableCell>
    ));
}
