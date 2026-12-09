import { useForm } from '@inertiajs/react';
import { CalendarRange, Plus } from 'lucide-react';
import { useState } from 'react';
import { Field, SelectField } from '@/components/form-field';
import { EmptyState, FilterSelect, useListFilters } from '@/components/list-filters';
import { FormDialog, MasterDataLayout, RowActions } from '@/components/master-data';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import type { Option, StatusValue } from '@/types';

type PeriodRow = {
    id: number;
    name: string;
    type: string;
    typeLabel: string;
    startDate: string;
    endDate: string;
    range: string;
    status: StatusValue;
    closedMeta: string | null;
    history: Array<{ id: number; action: string; at: string | null; user: string; reason: string | null }>;
    can: { update: boolean; delete: boolean; close: boolean; reopen: boolean };
    urls: { update: string; destroy: string; close: string; reopen: string };
};

type Props = {
    filters: { type: string; status: string };
    options: { types: Option[]; statuses: Option[] };
    monthNames: string[];
    periods: { data: PeriodRow[]; meta: PaginationMeta };
    can: { create: boolean };
    urls: { index: string; store: string };
};

type Dialogs = { kind: 'form'; period: PeriodRow | null } | { kind: 'close' | 'reopen' | 'history'; period: PeriodRow };

const MONTHS: Record<string, number> = { monthly: 1, quarterly: 3, annual: 12 };

const pad = (value: number) => String(value).padStart(2, '0');

// Sama dengan PeriodType::endDateFrom: tambah bulan tanpa melewati akhir bulan, lalu mundur satu hari.
function endDateFrom(start: string, type: string): string | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(start);
    const months = MONTHS[type];
    if (!match || !months) {
        return null;
    }
    const [year, month, day] = [Number(match[1]), Number(match[2]) - 1, Number(match[3])];
    const targetMonth = month + months;
    const lastDay = new Date(Date.UTC(year, targetMonth + 1, 0)).getUTCDate();
    const end = new Date(Date.UTC(year, targetMonth, Math.min(day, lastDay)));
    end.setUTCDate(end.getUTCDate() - 1);

    return `${end.getUTCFullYear()}-${pad(end.getUTCMonth() + 1)}-${pad(end.getUTCDate())}`;
}

// FR-MD-07, BR-05: periode penilaian; periode yang ditutup terkunci.
export default function Periods({ filters, options, monthNames, periods, can, urls }: Props) {
    const { t } = useTranslation();
    const { apply, reset } = useListFilters({ ...filters, search: '' }, urls.index);
    const [dialog, setDialog] = useState<Dialogs | null>(null);
    const close = () => setDialog(null);

    return (
        <MasterDataLayout
            title={t('master-data.periods.title')}
            description={t('master-data.periods.subtitle')}
            actions={
                can.create && (
                    <Button onClick={() => setDialog({ kind: 'form', period: null })}>
                        <Plus aria-hidden="true" />
                        {t('master-data.periods.actions.create')}
                    </Button>
                )
            }
        >
            <Card className="gap-0 py-0">
                <div className="flex flex-wrap items-center gap-2 border-b p-4">
                    <FilterSelect id="period-type-filter" label={t('master-data.periods.fields.type')} allLabel={t('master-data.periods.filters.all_types')} value={filters.type} options={options.types} onChange={(type) => apply({ type })} />
                    <FilterSelect id="period-status-filter" label={t('master-data.periods.fields.status')} allLabel={t('master-data.org_units.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                    <Button variant="ghost" onClick={() => reset()}>
                        {t('app.actions.reset')}
                    </Button>
                </div>
                <p className="border-b px-4 py-2 text-sm text-muted-foreground">{t('master-data.periods.help.lock')}</p>

                {periods.data.length === 0 ? (
                    <EmptyState icon={CalendarRange} title={t('master-data.periods.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('master-data.periods.fields.name')}</TableHead>
                                <TableHead>{t('master-data.periods.fields.type')}</TableHead>
                                <TableHead>{t('master-data.periods.fields.range')}</TableHead>
                                <TableHead>{t('master-data.periods.fields.status')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('app.actions.label')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {periods.data.map((period) => (
                                <TableRow key={period.id}>
                                    <TableCell className="font-medium">{period.name}</TableCell>
                                    <TableCell>{period.typeLabel}</TableCell>
                                    <TableCell className="tabular-nums">{period.range}</TableCell>
                                    <TableCell className="whitespace-normal">
                                        <Status status={period.status} />
                                        {period.closedMeta && <div className="mt-1 text-xs text-muted-foreground">{period.closedMeta}</div>}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex flex-wrap justify-end gap-1">
                                            <Button variant="ghost" size="sm" onClick={() => setDialog({ kind: 'history', period })}>
                                                {t('master-data.periods.actions.history')}
                                                <span className="sr-only">: {period.name}</span>
                                            </Button>
                                            {period.can.close && (
                                                <Button variant="outline" size="sm" onClick={() => setDialog({ kind: 'close', period })}>
                                                    {t('master-data.periods.actions.close')}
                                                    <span className="sr-only">: {period.name}</span>
                                                </Button>
                                            )}
                                            {period.can.reopen && (
                                                <Button variant="outline" size="sm" onClick={() => setDialog({ kind: 'reopen', period })}>
                                                    {t('master-data.periods.actions.reopen')}
                                                    <span className="sr-only">: {period.name}</span>
                                                </Button>
                                            )}
                                            <RowActions
                                                name={period.name}
                                                canEdit={period.can.update}
                                                canDelete={period.can.delete}
                                                onEdit={() => setDialog({ kind: 'form', period })}
                                                deleteUrl={period.urls.destroy}
                                                confirm={t('master-data.periods.confirm_delete', { name: period.name })}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                {(periods.meta.prev || periods.meta.next) && <Pagination meta={periods.meta} />}
            </Card>

            {dialog?.kind === 'form' && <PeriodForm key={dialog.period?.id ?? 'new'} period={dialog.period} types={options.types} monthNames={monthNames} storeUrl={urls.store} onClose={close} />}
            {(dialog?.kind === 'close' || dialog?.kind === 'reopen') && <StatusForm key={`${dialog.kind}-${dialog.period.id}`} kind={dialog.kind} period={dialog.period} onClose={close} />}
            {dialog?.kind === 'history' && <HistoryDialog period={dialog.period} onClose={close} />}
        </MasterDataLayout>
    );
}

function PeriodForm({ period, types, monthNames, storeUrl, onClose }: { period: PeriodRow | null; types: Option[]; monthNames: string[]; storeUrl: string; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ name: period?.name ?? '', type: period?.type ?? 'quarterly', start_date: period?.startDate ?? '', end_date: period?.endDate ?? '' });
    // Nama hasil saran otomatis; nama yang diketik sendiri tidak ditimpa.
    const [suggested, setSuggested] = useState('');

    const suggestName = (type: string, start: string): string | null => {
        const match = /^(\d{4})-(\d{2})-\d{2}$/.exec(start);
        if (!match) {
            return null;
        }
        const year = match[1];
        const month = Number(match[2]) - 1;
        if (type === 'monthly') {
            return `${monthNames[month]} ${year}`;
        }
        if (type === 'quarterly') {
            return t('master-data.periods.names.quarterly', { quarter: ['I', 'II', 'III', 'IV'][Math.floor(month / 3)], year });
        }

        return type === 'annual' ? t('master-data.periods.names.annual', { year }) : null;
    };

    const applySuggestion = (type: string, start: string) => {
        const end = endDateFrom(start, type);
        const name = suggestName(type, start);
        form.setData((data) => {
            const next = { ...data, type, start_date: start };
            if (end) {
                next.end_date = end;
            }
            if (name && (data.name === '' || data.name === suggested)) {
                next.name = name;
                setSuggested(name);
            }

            return next;
        });
    };

    const submit = () => {
        const callbacks = { preserveScroll: true, onSuccess: onClose };
        if (period) {
            form.put(period.urls.update, callbacks);
        } else {
            form.post(storeUrl, callbacks);
        }
    };

    return (
        <FormDialog open onOpenChange={(open) => !open && onClose()} title={period ? t('master-data.periods.actions.edit') : t('master-data.periods.actions.create')} onSubmit={submit} processing={form.processing}>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field id="period-type" label={t('master-data.periods.fields.type')} required error={form.errors.type}>
                    {(aria) => <SelectField {...aria} value={form.data.type} onChange={(value) => applySuggestion(value, form.data.start_date)} options={types} placeholder={t('master-data.choose')} />}
                </Field>
                <Field id="period-start" label={t('master-data.periods.fields.start_date')} required help={t('master-data.periods.help.suggestion')} error={form.errors.start_date}>
                    {(aria) => <Input {...aria} type="date" value={form.data.start_date} onChange={(event) => applySuggestion(form.data.type, event.target.value)} />}
                </Field>
                <Field id="period-end" label={t('master-data.periods.fields.end_date')} required error={form.errors.end_date}>
                    {(aria) => <Input {...aria} type="date" value={form.data.end_date} onChange={(event) => form.setData('end_date', event.target.value)} />}
                </Field>
                <Field id="period-name" label={t('master-data.periods.fields.name')} required error={form.errors.name}>
                    {(aria) => <Input {...aria} autoComplete="off" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />}
                </Field>
            </div>
        </FormDialog>
    );
}

function StatusForm({ kind, period, onClose }: { kind: 'close' | 'reopen'; period: PeriodRow; onClose: () => void }) {
    const { t } = useTranslation();
    const form = useForm({ note: '', reason: '' });
    const field = kind === 'close' ? 'note' : 'reason';

    return (
        <FormDialog
            open
            onOpenChange={(open) => !open && onClose()}
            title={t(`master-data.periods.${kind}_title`, { name: period.name })}
            description={t(`master-data.periods.help.${kind}`)}
            submitLabel={t(`master-data.periods.actions.${kind}`)}
            onSubmit={() => form.post(period.urls[kind], { preserveScroll: true, onSuccess: onClose })}
            processing={form.processing}
        >
            <Field id={`period-${field}`} label={t(`master-data.periods.fields.${field}`)} required={kind === 'reopen'} error={form.errors[field]}>
                {(aria) => <Textarea {...aria} rows={3} value={form.data[field]} onChange={(event) => form.setData(field, event.target.value)} />}
            </Field>
        </FormDialog>
    );
}

function HistoryDialog({ period, onClose }: { period: PeriodRow; onClose: () => void }) {
    const { t } = useTranslation();

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('master-data.periods.history_title', { name: period.name })}</DialogTitle>
                    <DialogDescription className="sr-only">{period.range}</DialogDescription>
                </DialogHeader>
                {period.history.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('master-data.periods.history_empty')}</p>
                ) : (
                    <ol className="grid gap-3">
                        {period.history.map((log) => (
                            <li key={log.id} className="rounded-lg border p-3 text-sm">
                                <div className="font-medium">{log.action}</div>
                                <div className="text-muted-foreground">
                                    <span className="tabular-nums">{log.at}</span> · {log.user}
                                </div>
                                {log.reason && <p className="mt-1 whitespace-pre-line">{log.reason}</p>}
                            </li>
                        ))}
                    </ol>
                )}
            </DialogContent>
        </Dialog>
    );
}
