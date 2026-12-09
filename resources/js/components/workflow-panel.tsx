import { useForm } from '@inertiajs/react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field } from '@/components/form-field';
import { Status } from '@/components/status-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { WorkflowData } from '@/types';

const variants = { submit: 'default', approve: 'default', return: 'outline', reject: 'outline', revise: 'outline' } as const;

// FR-WF-02, FR-WF-03: aksi persetujuan dan riwayatnya. Komentar wajib untuk Return, Reject, dan Revise (divalidasi server).
export function WorkflowPanel({ workflow }: { workflow: WorkflowData }) {
    const { t } = useTranslation();
    const form = useForm({ comment: '' });

    const run = (action: WorkflowData['actions'][number]) => {
        form.post(workflow.url.replace('__action__', action), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-0 py-0">
            <CardHeader className="flex flex-wrap items-center gap-2 border-b py-4">
                <CardTitle className="text-base">{t('workflow.title')}</CardTitle>
                <span className="ml-auto text-sm text-muted-foreground">{t('workflow.approver', { name: workflow.approverName })}</span>
            </CardHeader>

            {workflow.actions.length > 0 ? (
                <CardContent className="grid gap-4 border-b py-4">
                    <Field id="workflow-comment" label={t('workflow.comment')} help={t('workflow.comment_help')} error={form.errors.comment}>
                        {(aria) => <Textarea {...aria} rows={3} maxLength={2000} value={form.data.comment} onChange={(event) => form.setData('comment', event.target.value)} />}
                    </Field>
                    <div className="flex flex-wrap gap-2">
                        {workflow.actions.map((action) => (
                            <ConfirmButton
                                key={action}
                                variant={variants[action]}
                                className={action === 'reject' ? 'text-destructive' : undefined}
                                destructive={action === 'reject'}
                                disabled={form.processing}
                                description={t(`workflow.confirm.${action}`)}
                                confirmLabel={t(`workflow.actions.${action}`)}
                                onConfirm={() => run(action)}
                            >
                                {t(`workflow.actions.${action}`)}
                            </ConfirmButton>
                        ))}
                    </div>
                </CardContent>
            ) : (
                workflow.isOwnSubmission && (
                    <CardContent className="border-b py-4">
                        <p className="text-sm text-muted-foreground">{t('workflow.self_approval')}</p>
                    </CardContent>
                )
            )}

            <CardContent className="py-4">
                <h3 className="mb-3 text-sm font-semibold">{t('workflow.history.title')}</h3>
                {workflow.history.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('workflow.history.empty')}</p>
                ) : (
                    <ol className="grid gap-4">
                        {workflow.history.map((entry) => (
                            <li key={entry.id} className="grid gap-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Status status={entry.action} />
                                    <span className="text-sm text-muted-foreground">
                                        {entry.user} · <span className="tabular-nums">{entry.at}</span>
                                    </span>
                                </div>
                                {entry.comment && <p className="text-sm whitespace-pre-line">{entry.comment}</p>}
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}
