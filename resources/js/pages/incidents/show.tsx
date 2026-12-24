import { Link, router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Pencil } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { AttachmentsCard } from '@/components/attachments-card';
import { ConfirmButton } from '@/components/confirm-button';
import { Field, SelectField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { DetailList, SectionCard } from '@/components/section-card';
import { Status, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { WorkflowPanel } from '@/components/workflow-panel';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { AttachmentsData, Option, StatusValue, WorkflowData } from '@/types';

type CorrectiveAction = {
    id: number;
    description: string;
    pic: string;
    picId: string;
    dueDate: string;
    dueDateInput: string;
    completedAt: string | null;
    completionNote: string | null;
    state: 'done' | 'overdue' | 'open';
    can: { update: boolean; delete: boolean; complete: boolean };
    urls: { update: string; destroy: string; complete: string };
};

type Props = {
    incident: {
        id: number;
        code: string;
        title: string;
        unit: string;
        type: string;
        categoryParent: string | null;
        category: string;
        occurredAt: string;
        occurredTime: string | null;
        discoveredAt: string;
        description: string;
        cause: string;
        location: string | null;
        immediateAction: string | null;
        disruptionHours: string | null;
        affectedCustomers: string | null;
        risk: { code: string; title: string; href: string | null } | null;
        creator: string;
        createdAt: string;
        closer: string | null;
        closedAt: string | null;
        closingNote: string | null;
        potentialLoss: string;
        actualLoss: string;
        recoveryAmount: string;
        netLoss: string;
        status: StatusValue;
        escalatedOn: string | null;
        acceptsActions: boolean;
    };
    actions: CorrectiveAction[];
    picCandidates: Option[];
    attachments: AttachmentsData;
    workflow: WorkflowData;
    can: { update: boolean; delete: boolean; close: boolean; manageActions: boolean; proposeRisk: boolean };
    urls: { index: string; edit: string; destroy: string; close: string; storeAction: string; proposeRisk: string };
};

const stateTone = { done: 'success', overdue: 'danger', open: 'info' } as const;

// FR-LE-01..05: detail insiden, verifikasi, tindakan korektif, dan penutupan.
export default function IncidentShow({ incident, actions, picCandidates, attachments, workflow, can, urls }: Props) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<CorrectiveAction | null>(null);
    const [completingId, setCompletingId] = useState<number | null>(null);
    const multiline = (value: string) => <span className="whitespace-pre-line">{value}</span>;

    return (
        <AppLayout title={`${t('incidents.title')} · ${incident.code}`}>
            <PageHeader
                title={incident.title}
                crumbs={[{ label: t('incidents.title'), href: urls.index }, { label: incident.code }]}
                actions={
                    <>
                        {can.delete && (
                            <ConfirmButton
                                destructive
                                className="text-destructive"
                                description={t('incidents.confirm_delete', { code: incident.code })}
                                confirmLabel={t('app.actions.delete')}
                                onConfirm={() => router.delete(urls.destroy)}
                            >
                                {t('app.actions.delete')}
                            </ConfirmButton>
                        )}
                        {can.proposeRisk && (
                            <Button variant="outline" asChild>
                                <Link href={urls.proposeRisk}>{t('incidents.actions.propose_risk')}</Link>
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
                    <Status status={incident.status} />
                    {incident.escalatedOn && <StatusBadge tone="danger">{t('incidents.escalation.badge', { date: incident.escalatedOn })}</StatusBadge>}
                </div>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-7">
                    <SectionCard title={t('incidents.sections.event')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('incidents.fields.code'), value: <span className="tabular-nums">{incident.code}</span> },
                                    { label: t('incidents.fields.unit'), value: incident.unit },
                                    { label: t('incidents.fields.type'), value: incident.type },
                                    {
                                        label: t('incidents.fields.category'),
                                        value: (
                                            <>
                                                {incident.categoryParent && (
                                                    <>
                                                        {incident.categoryParent} <span className="text-muted-foreground" aria-hidden="true">›</span>{' '}
                                                    </>
                                                )}
                                                {incident.category}
                                            </>
                                        ),
                                    },
                                    { label: t('incidents.fields.occurred_at'), value: <span className="tabular-nums">{incident.occurredAt}</span> },
                                    { label: t('incidents.fields.occurred_time'), value: <span className="tabular-nums">{incident.occurredTime ?? '–'}</span> },
                                    { label: t('incidents.fields.discovered_at'), value: <span className="tabular-nums">{incident.discoveredAt}</span> },
                                    { label: t('incidents.fields.location'), value: incident.location ?? '–' },
                                    { label: t('incidents.fields.description'), value: multiline(incident.description) },
                                    { label: t('incidents.fields.cause'), value: multiline(incident.cause) },
                                    { label: t('incidents.fields.immediate_action'), value: incident.immediateAction ? multiline(incident.immediateAction) : '–' },
                                    { label: t('incidents.fields.disruption_hours'), value: <span className="tabular-nums">{incident.disruptionHours ?? '–'}</span> },
                                    { label: t('incidents.fields.affected_customers'), value: <span className="tabular-nums">{incident.affectedCustomers ?? '–'}</span> },
                                    {
                                        label: t('incidents.fields.risk'),
                                        value: incident.risk ? (
                                            <>
                                                {incident.risk.href ? (
                                                    <Link href={incident.risk.href} className="font-medium tabular-nums hover:underline">
                                                        {incident.risk.code}
                                                    </Link>
                                                ) : (
                                                    <span className="tabular-nums">{incident.risk.code}</span>
                                                )}{' '}
                                                · {incident.risk.title}
                                            </>
                                        ) : (
                                            t('incidents.no_risk')
                                        ),
                                    },
                                    {
                                        label: t('incidents.fields.created_by'),
                                        value: (
                                            <>
                                                <Person name={incident.creator} /> · <span className="tabular-nums">{incident.createdAt}</span>
                                            </>
                                        ),
                                    },
                                    ...(incident.closedAt
                                        ? [
                                              {
                                                  label: t('incidents.fields.closed_at'),
                                                  value: (
                                                      <>
                                                          {incident.closer} · <span className="tabular-nums">{incident.closedAt}</span>
                                                      </>
                                                  ),
                                              },
                                          ]
                                        : []),
                                    ...(incident.closedAt && incident.closingNote ? [{ label: t('incidents.fields.closing_note'), value: multiline(incident.closingNote) }] : []),
                                ]}
                            />
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('incidents.sections.loss')}>
                        <CardContent className="py-4">
                            <DetailList
                                items={[
                                    { label: t('incidents.fields.potential_loss'), value: <span className="tabular-nums">{incident.potentialLoss}</span> },
                                    { label: t('incidents.fields.actual_loss'), value: <span className="tabular-nums">{incident.actualLoss}</span> },
                                    { label: t('incidents.fields.recovery_amount'), value: <span className="tabular-nums">{incident.recoveryAmount}</span> },
                                    { label: t('incidents.fields.net_loss'), value: <span className="font-semibold tabular-nums">{incident.netLoss}</span> },
                                ]}
                            />
                        </CardContent>
                    </SectionCard>

                    <SectionCard title={t('incidents.corrective.title')}>
                        {actions.length === 0 ? (
                            <CardContent className="py-4">
                                <p className="text-sm text-muted-foreground">{incident.acceptsActions ? t('incidents.corrective.empty') : t('incidents.corrective.after_approval')}</p>
                            </CardContent>
                        ) : (
                            <ul className="divide-y">
                                {actions.map((action) => (
                                    <li key={action.id} className="flex items-start gap-3 px-6 py-4">
                                        <StatusBadge tone={stateTone[action.state]} className="mt-0.5">
                                            {t(`incidents.corrective.${action.state}`)}
                                        </StatusBadge>
                                        <div className="grid min-w-0 flex-1 gap-1 text-sm">
                                            <p className="whitespace-pre-line">{action.description}</p>
                                            <p className="text-muted-foreground">
                                                {t('incidents.fields.pic')}: {action.pic} · {t('incidents.fields.due_date')}: <span className="tabular-nums">{action.dueDate}</span>
                                                {action.completedAt && (
                                                    <>
                                                        {' '}
                                                        · {t('incidents.corrective.completed_on')} <span className="tabular-nums">{action.completedAt}</span>
                                                    </>
                                                )}
                                            </p>
                                            {action.completionNote && <p className="whitespace-pre-line">{action.completionNote}</p>}

                                            {completingId === action.id ? (
                                                <CompleteForm url={action.urls.complete} onDone={() => setCompletingId(null)} />
                                            ) : (
                                                <div className="flex flex-wrap gap-2 pt-1">
                                                    {action.can.complete && (
                                                        <Button type="button" variant="outline" size="sm" onClick={() => setCompletingId(action.id)}>
                                                            {t('incidents.actions.complete_action')}
                                                        </Button>
                                                    )}
                                                    {action.can.update && (
                                                        <Button type="button" variant="ghost" size="sm" onClick={() => setEditing(action)}>
                                                            {t('app.actions.edit')}
                                                        </Button>
                                                    )}
                                                    {action.can.delete && (
                                                        <ConfirmButton
                                                            destructive
                                                            size="sm"
                                                            className="text-destructive"
                                                            description={t('incidents.corrective.confirm_delete')}
                                                            confirmLabel={t('app.actions.delete')}
                                                            onConfirm={() => router.delete(action.urls.destroy, { preserveScroll: true })}
                                                        >
                                                            {t('app.actions.delete')}
                                                        </ConfirmButton>
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {can.manageActions && (
                            <ActionForm key={editing?.id ?? 'new'} action={editing} storeUrl={urls.storeAction} picCandidates={picCandidates} onDone={() => setEditing(null)} />
                        )}
                    </SectionCard>
                </div>

                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] content-start gap-6 lg:col-span-5">
                    <WorkflowPanel workflow={workflow} />
                    {can.close && <CloseForm url={urls.close} />}
                    <AttachmentsCard attachments={attachments} />
                </div>
            </div>
        </AppLayout>
    );
}

function ActionForm({ action, storeUrl, picCandidates, onDone }: { action: CorrectiveAction | null; storeUrl: string; picCandidates: Option[]; onDone: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ description: action?.description ?? '', pic_id: action?.picId ?? '', due_date: action?.dueDateInput ?? '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onDone();
            },
        };
        if (action) {
            form.put(action.urls.update, options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <form onSubmit={submit} noValidate className="grid gap-4 border-t p-6">
            <h3 className="text-sm font-semibold">{action ? t('incidents.corrective.edit') : t('incidents.corrective.new')}</h3>
            <Field id="action-description" label={t('incidents.fields.action_description')} required error={form.errors.description}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />}
            </Field>
            <div className="grid gap-4 sm:grid-cols-12">
                <Field id="action-pic" label={t('incidents.fields.pic')} required error={form.errors.pic_id} className="sm:col-span-7">
                    {(aria) => <SelectField {...aria} value={form.data.pic_id} onChange={(value) => form.setData('pic_id', value)} options={picCandidates} placeholder={t('master-data.choose')} />}
                </Field>
                <Field id="action-due" label={t('incidents.fields.due_date')} required error={form.errors.due_date} className="sm:col-span-5">
                    {(aria) => <Input {...aria} type="date" value={form.data.due_date} onChange={(event) => form.setData('due_date', event.target.value)} />}
                </Field>
            </div>
            <div className="flex gap-2">
                <Button type="submit" variant="outline" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {action ? t('app.actions.save') : t('incidents.actions.add_action')}
                </Button>
                {action && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        {t('app.actions.cancel')}
                    </Button>
                )}
            </div>
        </form>
    );
}

function CompleteForm({ url, onDone }: { url: string; onDone: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ completion_note: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, onSuccess: onDone });
    };

    return (
        <form onSubmit={submit} noValidate className="grid gap-2 pt-2">
            <Field id="completion-note" label={t('incidents.fields.completion_note')} required error={form.errors.completion_note}>
                {(aria) => <Textarea {...aria} rows={2} value={form.data.completion_note} onChange={(event) => form.setData('completion_note', event.target.value)} />}
            </Field>
            <div className="flex gap-2">
                <Button type="submit" size="sm" disabled={form.processing}>
                    {form.processing && <Spinner aria-hidden="true" />}
                    {t('incidents.actions.complete_action')}
                </Button>
                <Button type="button" variant="ghost" size="sm" onClick={onDone}>
                    {t('app.actions.cancel')}
                </Button>
            </div>
        </form>
    );
}

function CloseForm({ url }: { url: string }) {
    const { t } = useTranslation();
    const form = useForm({ closing_note: '' });

    return (
        <SectionCard title={t('incidents.close.title')}>
            <CardContent className="grid gap-4 py-4">
                <p className="text-sm text-muted-foreground">{t('incidents.close.help')}</p>
                <Field id="closing-note" label={t('incidents.fields.closing_note')} error={form.errors.closing_note}>
                    {(aria) => <Textarea {...aria} rows={2} value={form.data.closing_note} onChange={(event) => form.setData('closing_note', event.target.value)} />}
                </Field>
                <div>
                    <ConfirmButton description={t('incidents.close.confirm')} confirmLabel={t('incidents.actions.close')} disabled={form.processing} onConfirm={() => form.post(url, { preserveScroll: true })}>
                        {t('incidents.actions.close')}
                    </ConfirmButton>
                </div>
            </CardContent>
        </SectionCard>
    );
}
