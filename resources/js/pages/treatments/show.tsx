import { Link, router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Progress } from '@/components/ui/progress';
import { Download, Info, Pencil } from 'lucide-react';
import type { FormEvent } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status, StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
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

type Props = {
    treatment: {
        id: number;
        heading: string;
        response: string;
        isPlan: boolean;
        actionPlan: string;
        needsDireksi: boolean;
        pic: string | null;
        startDate: string | null;
        dueDate: string | null;
        budget: string | null;
        expectedOutput: string | null;
        validUntil: string | null;
        expired: boolean;
        optionsConsidered: string | null;
        ongoingControls: string | null;
        monitoredKris: string | null;
        residual: string | null;
        progress: number;
        completedAt: string | null;
        creator: string;
        createdAt: string;
        status: StatusValue;
        monitoring: StatusValue | null;
    };
    risk: { code: string; title: string; href: string | null };
    opinion: OpinionData | null;
    progressUpdates: Array<{ id: number; href: string; progress: number; note: string; creator: string; at: string; status: StatusValue }>;
    extensions: Array<{ id: number; href: string; previousDueDate: string; requestedDueDate: string; reason: string; status: StatusValue }>;
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean; addProgress: boolean; requestExtension: boolean; giveOpinion: boolean };
    urls: { index: string; edit: string; destroy: string; storeProgress: string; storeExtension: string; storeOpinion: string; pdf: string | null };
};

type OpinionData = {
    awaiting: boolean;
    givers: string[];
    entries: Array<{ id: number; text: string; user: string; capacity: string; at: string; current: boolean }>;
};

export default function TreatmentShow({ treatment, risk, opinion, progressUpdates, extensions, workflow, can, urls }: Props) {
    const { t } = useTranslation();

    const details = treatment.isPlan
        ? [
              { label: t('treatments.fields.pic'), value: treatment.pic ?? '–' },
              { label: t('treatments.fields.start_date'), value: <span className="tabular-nums">{treatment.startDate ?? '–'}</span> },
              { label: t('treatments.fields.due_date'), value: <span className="tabular-nums">{treatment.dueDate ?? '–'}</span> },
              { label: t('treatments.fields.budget'), value: <span className="tabular-nums">{treatment.budget ?? '–'}</span> },
              { label: t('treatments.fields.expected_output'), value: treatment.expectedOutput ?? '–' },
              {
                  label: t('treatments.fields.progress'),
                  value: (
                      <div className="grid gap-1">
                          <ProgressBar value={treatment.progress} label={t('treatments.fields.progress')} />
                          <span className="text-muted-foreground">{t('treatments.help.verified_progress')}</span>
                      </div>
                  ),
              },
              ...(treatment.completedAt ? [{ label: t('treatments.fields.completed_at'), value: <span className="tabular-nums">{treatment.completedAt}</span> }] : []),
          ]
        : [
              { label: t('treatments.fields.residual'), value: treatment.residual ?? '–' },
              { label: t('treatments.fields.options_considered'), value: treatment.optionsConsidered ?? '–' },
              { label: t('treatments.fields.ongoing_controls'), value: treatment.ongoingControls ?? '–' },
              { label: t('treatments.fields.monitored_kris'), value: treatment.monitoredKris ?? '–' },
              { label: t('treatments.fields.valid_until'), value: <span className="tabular-nums">{treatment.validUntil ?? '–'}</span> },
              { label: t('treatments.acceptance.route'), value: treatment.needsDireksi ? t('treatments.acceptance.route_direksi') : t('treatments.acceptance.route_owner') },
          ];

    return (
        <AppLayout title={`${t('treatments.title')} · ${risk.code}`}>
            <PageHeader
                title={treatment.heading}
                description={risk.title}
                crumbs={[{ label: t('treatments.title'), href: urls.index }, { label: risk.code, href: risk.href ?? undefined }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton destructive className="text-destructive" description={t('treatments.confirm_delete')} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        {urls.pdf && (
                            <Button variant="outline" asChild>
                                <a href={urls.pdf}>
                                    <Download aria-hidden="true" />
                                    {t('treatments.actions.pdf')}
                                </a>
                            </Button>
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
                    <Status status={treatment.status} />
                    {treatment.monitoring && <Status status={treatment.monitoring} />}
                    {treatment.expired && <StatusBadge tone="warning">{t('treatments.acceptance.expired')}</StatusBadge>}
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={treatment.isPlan ? t('treatments.fields.action_plan') : t('treatments.acceptance.title')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('treatments.fields.response'), value: treatment.response },
                                    { label: treatment.isPlan ? t('treatments.fields.action_plan') : t('treatments.fields.acceptance_justification'), value: treatment.actionPlan },
                                    ...details,
                                    {
                                        label: t('treatments.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={treatment.creator} /> · <span className="tabular-nums">{treatment.createdAt}</span>
                                            </>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>
                    </SectionCard>

                    {treatment.isPlan && (
                        <>
                            <SectionCard title={t('treatments.progress.title')}>
                                {progressUpdates.length === 0 ? (
                                    <CardContent className="py-4">
                                        <p className="text-sm text-muted-foreground">{t('treatments.progress.empty')}</p>
                                    </CardContent>
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{t('treatments.fields.progress')}</TableHead>
                                                <TableHead>{t('treatments.fields.note')}</TableHead>
                                                <TableHead>{t('treatments.fields.created_by')}</TableHead>
                                                <TableHead>{t('treatments.fields.status')}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {progressUpdates.map((update) => (
                                                <TableRow key={update.id}>
                                                    <TableCell className="tabular-nums">
                                                        <Link href={update.href} className="font-medium hover:underline">
                                                            {update.progress}%
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell className="min-w-48 whitespace-normal">{update.note}</TableCell>
                                                    <TableCell>
                                                        <Person name={update.creator} /> · <span className="tabular-nums">{update.at}</span>
                                                    </TableCell>
                                                    <TableCell>
                                                        <Status status={update.status} />
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                )}
                                {can.addProgress && <ProgressForm url={urls.storeProgress} />}
                            </SectionCard>

                            <SectionCard title={t('treatments.extensions.title')}>
                                {extensions.length === 0 ? (
                                    <CardContent className="py-4">
                                        <p className="text-sm text-muted-foreground">{t('treatments.extensions.empty')}</p>
                                    </CardContent>
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{t('treatments.fields.previous_due_date')}</TableHead>
                                                <TableHead>{t('treatments.fields.requested_due_date')}</TableHead>
                                                <TableHead>{t('treatments.fields.reason')}</TableHead>
                                                <TableHead>{t('treatments.fields.status')}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {extensions.map((extension) => (
                                                <TableRow key={extension.id}>
                                                    <TableCell className="tabular-nums">{extension.previousDueDate}</TableCell>
                                                    <TableCell className="tabular-nums">
                                                        <Link href={extension.href} className="font-medium hover:underline">
                                                            {extension.requestedDueDate}
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell className="min-w-48 whitespace-normal">{extension.reason}</TableCell>
                                                    <TableCell>
                                                        <Status status={extension.status} />
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                )}
                                {can.requestExtension && <ExtensionForm url={urls.storeExtension} />}
                            </SectionCard>
                        </>
                    )}
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    {opinion && (opinion.awaiting || opinion.entries.length > 0) && <OpinionCard opinion={opinion} canGive={can.giveOpinion} url={urls.storeOpinion} />}
                    <WorkflowPanel workflow={workflow} />
                </div>
            </div>
        </AppLayout>
    );
}

// FR-RT-08: pendapat Ketua Tim MR mendahului keputusan Direksi, tetapi bukan persetujuan.
function OpinionCard({ opinion, canGive, url }: { opinion: OpinionData; canGive: boolean; url: string }) {
    const { t } = useTranslation();
    const form = useForm({ opinion: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <SectionCard title={t('treatments.opinion.title')}>
            <CardContent className="grid gap-4 py-4">
                {opinion.awaiting && !canGive && (
                    <Alert role="status">
                        <Info />
                        <AlertDescription>{opinion.givers.length > 0 ? t('treatments.opinion.waiting', { names: opinion.givers.join(', ') }) : t('treatments.opinion.no_giver')}</AlertDescription>
                    </Alert>
                )}
                {canGive && (
                    <form onSubmit={submit} noValidate className="grid gap-4">
                        <Field id="acceptance-opinion" label={t('treatments.opinion.field')} required help={t('treatments.opinion.help')} error={form.errors.opinion}>
                            {(aria) => <Textarea {...aria} rows={4} maxLength={5000} value={form.data.opinion} onChange={(event) => form.setData('opinion', event.target.value)} />}
                        </Field>
                        <div>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <Spinner aria-hidden="true" />}
                                {t('treatments.opinion.save')}
                            </Button>
                        </div>
                    </form>
                )}
                {opinion.entries.length > 0 && (
                    <ol className="grid gap-4">
                        {opinion.entries.map((entry) => (
                            <li key={entry.id} className="grid gap-1 text-sm">
                                <p className="text-muted-foreground">
                                    {entry.user} · {entry.capacity} · <span className="tabular-nums">{entry.at}</span>
                                    {!entry.current && ` · ${t('treatments.opinion.previous')}`}
                                </p>
                                <p className="whitespace-pre-line">{entry.text}</p>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </SectionCard>
    );
}

function ProgressBar({ value, label }: { value: number; label: string }) {
    return (
        <div className="flex items-center gap-2">
            <Progress value={value} aria-label={label} className="max-w-64" />

            <span className="tabular-nums">{value}%</span>
        </div>
    );
}

function ProgressForm({ url }: { url: string }) {
    const { t } = useTranslation();
    const form = useForm({ progress: '', note: '', realization: '', obstacles: '', follow_up: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
            <h3 className="text-sm font-semibold">{t('treatments.progress.new')}</h3>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="progress-value" label={t('treatments.fields.progress')} required help={t('treatments.help.progress')} error={form.errors.progress}>
                    {(aria) => <Input {...aria} type="number" min={0} max={100} step={1} value={form.data.progress} onChange={(event) => form.setData('progress', event.target.value)} />}
                </Field>
                <Field id="progress-note" label={t('treatments.fields.note')} required error={form.errors.note} className="sm:col-span-2">
                    {(aria) => <Textarea {...aria} rows={2} value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} />}
                </Field>
            </div>
            <div className="grid gap-4 sm:grid-cols-3">
                {(['realization', 'obstacles', 'follow_up'] as const).map((name) => (
                    <Field key={name} id={`progress-${name}`} label={t(`treatments.fields.${name}`)} error={form.errors[name]}>
                        {(aria) => <Textarea {...aria} rows={3} maxLength={2000} value={form.data[name]} onChange={(event) => form.setData(name, event.target.value)} />}
                    </Field>
                ))}
            </div>
            <div>
                <Button type="submit" variant="outline" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {t('treatments.actions.add_progress')}
                </Button>
            </div>
        </form>
    );
}

function ExtensionForm({ url }: { url: string }) {
    const { t } = useTranslation();
    const form = useForm({ requested_due_date: '', reason: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
            <div className="space-y-1">
                <h3 className="text-sm font-semibold">{t('treatments.extensions.new')}</h3>
                <p className="text-sm text-muted-foreground">{t('treatments.help.extension')}</p>
            </div>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field id="extension-date" label={t('treatments.fields.requested_due_date')} required error={form.errors.requested_due_date}>
                    {(aria) => <Input {...aria} type="date" value={form.data.requested_due_date} onChange={(event) => form.setData('requested_due_date', event.target.value)} />}
                </Field>
                <Field id="extension-reason" label={t('treatments.fields.reason')} required error={form.errors.reason} className="sm:col-span-2">
                    {(aria) => <Textarea {...aria} rows={2} value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} />}
                </Field>
            </div>
            <div>
                <Button type="submit" variant="outline" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {t('treatments.actions.request_extension')}
                </Button>
            </div>
        </form>
    );
}
