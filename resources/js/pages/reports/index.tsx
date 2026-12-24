import { router, useForm, usePoll } from '@inertiajs/react';
import { CalendarClock, Download, FileChartColumn, Plus } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog } from '@/components/master-data';
import { StatusBadge } from '@/components/status-badge';
import { Field, SelectField } from '@/components/form-field';
import { FieldError } from '@/components/field-error';
import { EmptyState } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { CardContent, CardFooter } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';
import { cn } from 'cn';

type Values = { type: string; format: string; period: string; unit: string; category: string; process_area: string; from: string; to: string };

type ReportTypeOption = Option & { description: string; usesPeriod: boolean; usesDateRange: boolean; usesMonitoringPresets: boolean };

type ReportRow = { id: number; at: string | null; type: string; format: string; status: StatusValue; error: string | null; fileName: string; downloadUrl: string | null };

type ScheduleRow = {
    id: number;
    type: string;
    typeLabel: string;
    format: string;
    formatLabel: string;
    frequency: string;
    day: number;
    unit: string;
    unitLabel: string | null;
    category: string;
    categoryLabel: string | null;
    isActive: boolean;
    lastRun: string | null;
    urls: { update: string; destroy: string };
};

type Props = {
    values: Values;
    options: { types: ReportTypeOption[]; formats: Option[]; periods: Option[]; units: Option[]; categories: Option[]; processAreas: Option[] };
    reports: ReportRow[];
    schedules: ScheduleRow[];
    scheduleOptions: { frequencies: Array<Option & { maxDay: number }>; limit: number };
    hasEmail: boolean;
    polling: boolean;
    retentionDays: number;
    urls: { store: string; storeSchedule: string };
};

// Radix Select tidak menerima nilai kosong, jadi "semua" memakai nilai pengganti ini.
const ALL = 'all';

// FR-RP-05: laporan dibuat di latar belakang; daftar diperbarui berkala selama masih ada yang diproses.
export default function ReportIndex({ values, options, reports, schedules, scheduleOptions, hasEmail, polling, retentionDays, urls }: Props) {
    const { t } = useTranslation();
    const form = useForm<Values>(values);
    const selected = options.types.find((type) => type.value === form.data.type);
    const { start, stop } = usePoll(3_000, { only: ['reports', 'polling'] }, { autoStart: false });

    useEffect(() => {
        if (polling) {
            start();
        } else {
            stop();
        }
    }, [polling, start, stop]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(urls.store, { preserveScroll: true });
    };

    const optional = (key: 'unit' | 'category' | 'process_area', allLabel: string, list: Option[]) => (aria: { id: string }) => (
        <SelectField {...aria} value={form.data[key] === '' ? ALL : form.data[key]} onChange={(value) => form.setData(key, value === ALL ? '' : value)} options={[{ value: ALL, label: allLabel }, ...list]} placeholder={allLabel} />
    );

    const year = form.data.to.slice(0, 4);
    const presets = [
        { key: 'quarter_1', from: `${year}-01-01`, to: `${year}-03-31` },
        { key: 'quarter_2', from: `${year}-04-01`, to: `${year}-06-30` },
        { key: 'quarter_3', from: `${year}-07-01`, to: `${year}-09-30` },
        { key: 'quarter_4', from: `${year}-10-01`, to: `${year}-12-31` },
        { key: 'first_semester', from: `${year}-01-01`, to: `${year}-06-30` },
        { key: 'second_semester', from: `${year}-07-01`, to: `${year}-12-31` },
        { key: 'annual', from: `${year}-01-01`, to: `${year}-12-31` },
    ];

    return (
        <AppLayout title={t('reports.title')}>
            <PageHeader title={t('reports.title')} description={t('reports.subtitle')} />

            <Tabs defaultValue="generate" className="gap-6">
                <TabsList>
                    <TabsTrigger value="generate">{t('reports.tabs.generate')}</TabsTrigger>
                    <TabsTrigger value="schedules">{t('reports.tabs.schedules')}</TabsTrigger>
                </TabsList>
                <TabsContent value="generate" className="grid gap-6 lg:grid-cols-12">
                <form onSubmit={submit} noValidate className="lg:col-span-5">
                    <SectionCard title={t('reports.form.title')}>
                        <CardContent className="grid gap-6 py-4">
                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">{t('reports.fields.type')}</legend>
                                <div className="grid gap-2">
                                    {options.types.map((type) => (
                                        <label
                                            key={type.value}
                                            className={cn('flex cursor-pointer gap-3 rounded-lg border p-3 text-sm has-focus-visible:ring-2 has-focus-visible:ring-ring', form.data.type === type.value && 'border-primary bg-primary/5')}
                                        >
                                            <input
                                                type="radio"
                                                name="report-type"
                                                value={type.value}
                                                checked={form.data.type === type.value}
                                                onChange={() => form.setData('type', type.value)}
                                                aria-describedby={`type-${type.value}-help`}
                                                className="mt-0.5 size-4 accent-primary"
                                            />
                                            <span className="grid gap-0.5">
                                                <span className="font-medium">{type.label}</span>
                                                <span id={`type-${type.value}-help`} className="text-muted-foreground">
                                                    {type.description}
                                                </span>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                                <FieldError id="report-type-error" message={form.errors.type} />
                            </fieldset>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">{t('reports.fields.format')}</legend>
                                <div className="flex flex-wrap gap-4">
                                    {options.formats.map((format) => (
                                        <label key={format.value} className="flex cursor-pointer items-center gap-2 text-sm">
                                            <input type="radio" name="report-format" value={format.value} checked={form.data.format === format.value} onChange={() => form.setData('format', format.value)} className="size-4 accent-primary" />
                                            {format.label}
                                        </label>
                                    ))}
                                </div>
                                <FieldError id="report-format-error" message={form.errors.format} />
                            </fieldset>

                            {selected?.usesPeriod && (
                                <Field id="report-period" label={t('reports.fields.period')} required error={form.errors.period}>
                                    {(aria) => <SelectField {...aria} value={form.data.period} onChange={(value) => form.setData('period', value)} options={options.periods} placeholder={t('reports.filters.choose_period')} />}
                                </Field>
                            )}

                            {selected?.usesMonitoringPresets && year !== '' && (
                                <div role="group" aria-label={t('reports.presets.label')} className="flex flex-wrap gap-2">
                                    {presets.map((preset) => (
                                        <Button
                                            key={preset.key}
                                            type="button"
                                            size="sm"
                                            variant={form.data.from === preset.from && form.data.to === preset.to ? 'default' : 'outline'}
                                            aria-pressed={form.data.from === preset.from && form.data.to === preset.to}
                                            onClick={() => form.setData((data) => ({ ...data, from: preset.from, to: preset.to }))}
                                        >
                                            {t(`reports.presets.${preset.key}`, { year })}
                                        </Button>
                                    ))}
                                </div>
                            )}

                            {selected?.usesDateRange && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field id="report-from" label={t('reports.fields.from')} required error={form.errors.from}>
                                        {(aria) => <Input {...aria} type="date" value={form.data.from} onChange={(event) => form.setData('from', event.target.value)} />}
                                    </Field>
                                    <Field id="report-to" label={t('reports.fields.to')} required error={form.errors.to}>
                                        {(aria) => <Input {...aria} type="date" value={form.data.to} onChange={(event) => form.setData('to', event.target.value)} />}
                                    </Field>
                                </div>
                            )}

                            <Field id="report-unit" label={t('reports.fields.unit')} error={form.errors.unit}>
                                {optional('unit', t('reports.filters.all_units'), options.units)}
                            </Field>
                            <Field id="report-category" label={t('reports.fields.category')} error={form.errors.category}>
                                {optional('category', t('reports.filters.all_categories'), options.categories)}
                            </Field>
                            <Field id="report-process-area" label={t('reports.fields.process_area')} error={form.errors.process_area}>
                                {optional('process_area', t('reports.filters.all_process_areas'), options.processAreas)}
                            </Field>

                            <p className="text-sm text-muted-foreground">{t('reports.data_scope')}</p>
                        </CardContent>
                        <CardFooter className="border-t py-4">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <Spinner aria-hidden="true" />}
                                {t('reports.actions.generate')}
                            </Button>
                        </CardFooter>
                    </SectionCard>
                </form>

                <div className="lg:col-span-7">
                    <SectionCard title={t('reports.history.title')}>
                        {reports.length === 0 ? (
                            <EmptyState icon={FileChartColumn} title={t('reports.history.empty')} />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('reports.history.time')}</TableHead>
                                        <TableHead>{t('reports.fields.type')}</TableHead>
                                        <TableHead>{t('reports.fields.format')}</TableHead>
                                        <TableHead>{t('reports.history.status')}</TableHead>
                                        <TableHead>
                                            <span className="sr-only">{t('reports.history.actions')}</span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reports.map((report) => (
                                        <TableRow key={report.id}>
                                            <TableCell className="tabular-nums">{report.at}</TableCell>
                                            <TableCell>{report.type}</TableCell>
                                            <TableCell>{report.format}</TableCell>
                                            <TableCell className="whitespace-normal">
                                                <Status status={report.status} />
                                                {report.error && <p className="mt-1 text-xs text-destructive">{report.error}</p>}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {report.downloadUrl && (
                                                    <Button variant="outline" size="sm" asChild>
                                                        <a href={report.downloadUrl} aria-label={t('reports.actions.download_named', { name: report.fileName })}>
                                                            <Download aria-hidden="true" />
                                                            {t('reports.actions.download')}
                                                        </a>
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                        <p className="border-t px-6 py-3 text-sm text-muted-foreground">{t('reports.history.retention', { days: retentionDays })}</p>
                    </SectionCard>
                </div>
                </TabsContent>
                <TabsContent value="schedules">
                    <Schedules schedules={schedules} options={options} scheduleOptions={scheduleOptions} hasEmail={hasEmail} storeUrl={urls.storeSchedule} />
                </TabsContent>
            </Tabs>
        </AppLayout>
    );
}

function Schedules({ schedules, options, scheduleOptions, hasEmail, storeUrl }: { schedules: ScheduleRow[]; options: Props['options']; scheduleOptions: Props['scheduleOptions']; hasEmail: boolean; storeUrl: string }) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const form = useForm({ type: options.types[0]?.value ?? '', format: 'pdf', frequency: 'weekly', day: '1', unit: '', category: '', is_active: true });
    const maxDay = scheduleOptions.frequencies.find((item) => item.value === form.data.frequency)?.maxDay ?? 28;
    const dayOptions: Option[] = Array.from({ length: maxDay }, (_, index) => {
        const day = String(index + 1);
        return { value: day, label: form.data.frequency === 'weekly' ? t(`reports.schedules.weekdays.${day}`) : t('reports.schedules.day_of_month', { day }) };
    });
    const describe = (schedule: ScheduleRow) =>
        schedule.frequency === 'weekly' ? t('reports.schedules.every_weekday', { day: t(`reports.schedules.weekdays.${schedule.day}`) }) : t('reports.schedules.every_date', { day: schedule.day });

    const submit = () =>
        form.post(storeUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });

    const toggle = (schedule: ScheduleRow) =>
        router.put(
            schedule.urls.update,
            { type: schedule.type, format: schedule.format, frequency: schedule.frequency, day: schedule.day, unit: schedule.unit, category: schedule.category, is_active: !schedule.isActive },
            { preserveScroll: true },
        );

    return (
        <div className="mt-6">
            <SectionCard
                title={t('reports.schedules.title')}
                action={
                    schedules.length < scheduleOptions.limit && (
                        <Button size="sm" onClick={() => setOpen(true)}>
                            <Plus aria-hidden="true" />
                            {t('reports.schedules.actions.create')}
                        </Button>
                    )
                }
            >
                <p className="border-b px-6 py-3 text-sm text-muted-foreground">{t('reports.schedules.subtitle')}</p>
                {!hasEmail && (
                    <p role="alert" className="border-b px-6 py-3 text-sm text-destructive">
                        {t('reports.schedules.no_email')}
                    </p>
                )}
                {schedules.length === 0 ? (
                    <EmptyState icon={CalendarClock} title={t('reports.schedules.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('reports.fields.type')}</TableHead>
                                <TableHead>{t('reports.schedules.fields.frequency')}</TableHead>
                                <TableHead>{t('reports.schedules.fields.scope')}</TableHead>
                                <TableHead>{t('reports.history.status')}</TableHead>
                                <TableHead>{t('reports.schedules.fields.last_run')}</TableHead>
                                <TableHead>
                                    <span className="sr-only">{t('reports.history.actions')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {schedules.map((schedule) => (
                                <TableRow key={schedule.id}>
                                    <TableCell className="whitespace-normal">
                                        <div className="font-medium">{schedule.typeLabel}</div>
                                        <div className="text-xs text-muted-foreground">{schedule.formatLabel}</div>
                                    </TableCell>
                                    <TableCell>{describe(schedule)}</TableCell>
                                    <TableCell className="whitespace-normal">{[schedule.unitLabel ?? t('reports.filters.all_units'), schedule.categoryLabel ?? t('reports.filters.all_categories')].join(' / ')}</TableCell>
                                    <TableCell>
                                        <StatusBadge tone={schedule.isActive ? 'success' : 'neutral'}>{t(`reports.schedules.status.${schedule.isActive ? 'active' : 'paused'}`)}</StatusBadge>
                                    </TableCell>
                                    <TableCell className="tabular-nums">{schedule.lastRun ?? '-'}</TableCell>
                                    <TableCell>
                                        <div className="flex justify-end gap-1">
                                            <Button variant="outline" size="sm" onClick={() => toggle(schedule)}>
                                                {t(schedule.isActive ? 'reports.schedules.actions.pause' : 'reports.schedules.actions.resume')}
                                                <span className="sr-only">: {schedule.typeLabel}</span>
                                            </Button>
                                            <ConfirmButton variant="outline" size="sm" destructive description={t('reports.schedules.confirm_delete')} confirmLabel={t('reports.schedules.actions.delete')} onConfirm={() => router.delete(schedule.urls.destroy, { preserveScroll: true })}>
                                                {t('reports.schedules.actions.delete')}
                                                <span className="sr-only">: {schedule.typeLabel}</span>
                                            </ConfirmButton>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
                <p className="border-t px-6 py-3 text-sm text-muted-foreground">{t('reports.schedules.period_note')}</p>
            </SectionCard>

            <FormDialog open={open} onOpenChange={setOpen} title={t('reports.schedules.actions.create')} onSubmit={submit} processing={form.processing} submitLabel={t('reports.schedules.actions.save')}>
                <Field id="schedule-type" label={t('reports.fields.type')} required error={form.errors.type}>
                    {(aria) => <SelectField {...aria} value={form.data.type} onChange={(value) => form.setData('type', value)} options={options.types} placeholder={t('reports.fields.type')} />}
                </Field>
                <Field id="schedule-format" label={t('reports.fields.format')} required error={form.errors.format}>
                    {(aria) => <SelectField {...aria} value={form.data.format} onChange={(value) => form.setData('format', value)} options={options.formats} placeholder={t('reports.fields.format')} />}
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field id="schedule-frequency" label={t('reports.schedules.fields.frequency')} required error={form.errors.frequency}>
                        {(aria) => <SelectField {...aria} value={form.data.frequency} onChange={(value) => form.setData((data) => ({ ...data, frequency: value, day: '1' }))} options={scheduleOptions.frequencies} placeholder={t('reports.schedules.fields.frequency')} />}
                    </Field>
                    <Field id="schedule-day" label={t('reports.schedules.fields.day')} required error={form.errors.day}>
                        {(aria) => <SelectField {...aria} value={form.data.day} onChange={(value) => form.setData('day', value)} options={dayOptions} placeholder={t('reports.schedules.fields.day')} />}
                    </Field>
                </div>
                <Field id="schedule-unit" label={t('reports.fields.unit')} error={form.errors.unit}>
                    {(aria) => <SelectField {...aria} value={form.data.unit === '' ? ALL : form.data.unit} onChange={(value) => form.setData('unit', value === ALL ? '' : value)} options={[{ value: ALL, label: t('reports.filters.all_units') }, ...options.units]} placeholder={t('reports.filters.all_units')} />}
                </Field>
                <Field id="schedule-category" label={t('reports.fields.category')} error={form.errors.category}>
                    {(aria) => <SelectField {...aria} value={form.data.category === '' ? ALL : form.data.category} onChange={(value) => form.setData('category', value === ALL ? '' : value)} options={[{ value: ALL, label: t('reports.filters.all_categories') }, ...options.categories]} placeholder={t('reports.filters.all_categories')} />}
                </Field>
            </FormDialog>
        </div>
    );
}
