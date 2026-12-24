import { router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import type { FormEvent } from 'react';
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
import type { StatusValue, WorkflowData } from '@/types';

type Props = {
    extension: {
        id: number;
        title: string;
        currentDueDate: string | null;
        previousDueDate: string;
        requestedDueDate: string;
        reason: string;
        creator: string;
        createdAt: string;
        status: StatusValue;
    };
    values: { requested_due_date: string; reason: string };
    treatment: { label: string; href: string };
    risk: { code: string; href: string };
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean };
    urls: { update: string; destroy: string };
};

// FR-RT-06: perpanjangan tenggat dengan persetujuan Risk Owner.
export default function ExtensionShow({ extension, values, treatment, risk, workflow, can, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm(values);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { preserveScroll: true });
    };

    return (
        <AppLayout title={extension.title}>
            <PageHeader
                title={extension.title}
                crumbs={[
                    { label: risk.code, href: risk.href },
                    { label: treatment.label, href: treatment.href },
                ]}
                actions={
                    can.delete && (
                        <ConfirmButton destructive className="text-destructive" description={t('treatments.extensions.confirm_delete')} confirmLabel={t('app.actions.delete')} onConfirm={() => router.delete(urls.destroy)}>
                            {t('app.actions.delete')}
                        </ConfirmButton>
                    )
                }
            >
                <div className="pt-1">
                    <Status status={extension.status} />
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={t('treatments.extensions.title')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('treatments.fields.due_date'), value: <span className="tabular-nums">{extension.currentDueDate ?? '–'}</span> },
                                    { label: t('treatments.fields.previous_due_date'), value: <span className="tabular-nums">{extension.previousDueDate}</span> },
                                    ...(can.update
                                        ? []
                                        : [
                                              { label: t('treatments.fields.requested_due_date'), value: <span className="tabular-nums">{extension.requestedDueDate}</span> },
                                              { label: t('treatments.fields.reason'), value: extension.reason },
                                          ]),
                                    {
                                        label: t('treatments.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={extension.creator} /> · <span className="tabular-nums">{extension.createdAt}</span>
                                            </>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>

                        {can.update && (
                            <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
                                <p className="text-sm text-muted-foreground">{t('treatments.help.extension')}</p>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field id="extension-date" label={t('treatments.fields.requested_due_date')} required error={form.errors.requested_due_date}>
                                        {(aria) => <Input {...aria} type="date" value={form.data.requested_due_date} onChange={(event) => form.setData('requested_due_date', event.target.value)} />}
                                    </Field>
                                    <Field id="extension-reason" label={t('treatments.fields.reason')} required error={form.errors.reason} className="sm:col-span-2">
                                        {(aria) => <Textarea {...aria} rows={3} value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} />}
                                    </Field>
                                </div>
                                <div>
                                    <Button type="submit" variant="outline" disabled={form.processing}>
                                        {form.processing && <Spinner aria-hidden="true" />}
                                        {t('app.actions.save')}
                                    </Button>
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
