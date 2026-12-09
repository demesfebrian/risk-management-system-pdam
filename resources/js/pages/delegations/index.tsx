import { router, useForm } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Plus, UserCheck } from 'lucide-react';
import { useState } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState } from '@/components/list-filters';
import { FormDialog } from '@/components/master-data';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option } from '@/types';

type DelegationRow = {
    id: number;
    delegator: string;
    delegate: string;
    startsOn: string | null;
    endsOn: string | null;
    reason: string | null;
    status: 'active' | 'scheduled' | 'ended' | 'revoked';
    statusLabel: string;
    isMine: boolean;
    can: { revoke: boolean };
    urls: { revoke: string };
};

type Props = {
    delegations: DelegationRow[];
    delegates: Option[];
    today: string;
    can: { create: boolean };
    urls: { store: string };
};

// FR-UM-08: delegasi wewenang approval sementara.
export default function Delegations({ delegations, delegates, today, can, urls }: Props) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const form = useForm({ delegate_id: '', starts_on: today, ends_on: today, reason: '' });

    const submit = () =>
        form.post(urls.store, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });

    return (
        <AppLayout title={t('delegations.title')}>
            <PageHeader
                title={t('delegations.title')}
                description={t('delegations.subtitle')}
                actions={
                    can.create && (
                        <Button onClick={() => setOpen(true)}>
                            <Plus aria-hidden="true" />
                            {t('delegations.actions.create')}
                        </Button>
                    )
                }
            />
            <p className="mb-4 text-sm text-muted-foreground">{t('delegations.help')}</p>

            <Card className="gap-0 py-0">
                {delegations.length === 0 ? (
                    <EmptyState icon={UserCheck} title={t('delegations.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('delegations.fields.delegator')}</TableHead>
                                <TableHead>{t('delegations.fields.delegate')}</TableHead>
                                <TableHead>{t('delegations.fields.period')}</TableHead>
                                <TableHead>{t('delegations.fields.reason')}</TableHead>
                                <TableHead>{t('delegations.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {delegations.map((row) => (
                                <TableRow key={row.id}>
                                    <TableCell className="font-medium">
                                        {row.delegator}
                                        {row.isMine && <span className="ml-1 text-xs font-normal text-muted-foreground">({t('delegations.mine')})</span>}
                                    </TableCell>
                                    <TableCell><Person name={row.delegate} /></TableCell>
                                    <TableCell className="tabular-nums">
                                        {row.startsOn} - {row.endsOn}
                                    </TableCell>
                                    <TableCell className="min-w-40 whitespace-normal">{row.reason}</TableCell>
                                    <TableCell>
                                        <Badge variant={row.status === 'active' ? 'default' : 'outline'}>{row.statusLabel}</Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {row.can.revoke && (
                                            <ConfirmButton variant="outline" size="sm" destructive description={t('delegations.confirm_revoke')} confirmLabel={t('delegations.actions.revoke')} onConfirm={() => router.delete(row.urls.revoke, { preserveScroll: true })}>
                                                {t('delegations.actions.revoke')}
                                                <span className="sr-only">: {row.delegate}</span>
                                            </ConfirmButton>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Card>

            <FormDialog open={open} onOpenChange={setOpen} title={t('delegations.actions.create')} onSubmit={submit} processing={form.processing} submitLabel={t('delegations.actions.save')}>
                <Field id="delegation-delegate" label={t('delegations.fields.delegate')} required error={form.errors.delegate_id}>
                    {(aria) => <SelectField {...aria} value={form.data.delegate_id} onChange={(value) => form.setData('delegate_id', value)} options={delegates} placeholder={t('delegations.select_delegate')} />}
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field id="delegation-start" label={t('delegations.fields.starts_on')} required error={form.errors.starts_on}>
                        {(aria) => <Input {...aria} type="date" min={today} value={form.data.starts_on} onChange={(event) => form.setData('starts_on', event.target.value)} />}
                    </Field>
                    <Field id="delegation-end" label={t('delegations.fields.ends_on')} required error={form.errors.ends_on}>
                        {(aria) => <Input {...aria} type="date" min={form.data.starts_on || today} value={form.data.ends_on} onChange={(event) => form.setData('ends_on', event.target.value)} />}
                    </Field>
                </div>
                <Field id="delegation-reason" label={t('delegations.fields.reason')} error={form.errors.reason}>
                    {(aria) => <Textarea {...aria} rows={2} maxLength={255} value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} />}
                </Field>
            </FormDialog>
        </AppLayout>
    );
}