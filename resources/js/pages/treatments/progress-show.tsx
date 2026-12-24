import { router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import type { FormEvent } from 'react';
import { AttachmentsCard } from '@/components/attachments-card';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { AttachmentsData, StatusValue, WorkflowData } from '@/types';

type Props = {
    update: { id: number; progress: number; note: string; realization: string | null; obstacles: string | null; followUp: string | null; creator: string; createdAt: string; status: StatusValue };
    treatment: { label: string; href: string };
    risk: { code: string; href: string };
    attachments: AttachmentsData;
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

// FR-RT-03: update progres dengan bukti, diverifikasi Risk Owner.
export default function ProgressUpdateShow({ update, treatment, risk, attachments, workflow, can, urls }: Props) {
    const { t } = useTranslation();
    const title = t('treatments.progress.title_for', { progress: update.progress });
    const form = useForm({ progress: String(update.progress), note: update.note, realization: update.realization ?? '', obstacles: update.obstacles ?? '', follow_up: update.followUp ?? '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { preserveScroll: true });
    };

    return (
        <AppLayout title={title}>
            <PageHeader
                title={title}
                crumbs={[
                    { label: risk.code, href: risk.href },
                    { label: treatment.label, href: treatment.href },
                ]}
                actions={
                    can.delete && (
                        <ConfirmButton destructive className="text-destructive" description={t('treatments.progress.confirm_delete')} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                            {t('app.actions.delete')}
                        </ConfirmButton>
                    )
                }
            >
                <div className="pt-1">
                    <Status status={update.status} />
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={t('treatments.progress.title')}>
                        {can.update ? (
                            <form onSubmit={submit} noValidate className="grid gap-4 p-6">
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field id="progress-value" label={t('treatments.fields.progress')} required error={form.errors.progress}>
                                        {(aria) => <Input {...aria} type="number" min={0} max={100} step={1} value={form.data.progress} onChange={(event) => form.setData('progress', event.target.value)} />}
                                    </Field>
                                    <Field id="progress-note" label={t('treatments.fields.note')} required error={form.errors.note} className="sm:col-span-2">
                                        {(aria) => <Textarea {...aria} rows={3} value={form.data.note} onChange={(event) => form.setData('note', event.target.value)} />}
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
                                        {t('app.actions.save')}
                                    </Button>
                                </div>
                            </form>
                        ) : (
                            <CardContent className="py-4">
                                <DetailList
                                    items={[
                                        { label: t('treatments.fields.progress'), value: <span className="tabular-nums">{update.progress}%</span> },
                                        { label: t('treatments.fields.note'), value: update.note },
                                        { label: t('treatments.fields.realization'), value: update.realization ?? '–' },
                                        { label: t('treatments.fields.obstacles'), value: update.obstacles ?? '–' },
                                        { label: t('treatments.fields.follow_up'), value: update.followUp ?? '–' },
                                        {
                                            label: t('treatments.fields.created_by'),
                                            value: (
                                                <>
                                                    <Person name={update.creator} /> · <span className="tabular-nums">{update.createdAt}</span>
                                                </>
                                            ),
                                        },
                                    ]}
                                />
                            </CardContent>
                        )}
                    </SectionCard>

                    <AttachmentsCard attachments={attachments} />
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <WorkflowPanel workflow={workflow} />
                </div>
            </div>
        </AppLayout>
    );
}
