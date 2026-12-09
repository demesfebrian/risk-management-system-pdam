import { router } from '@inertiajs/react';
import { History } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { DetailList } from '@/components/section-card';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';
import { cn } from 'cn';

type Filters = { tab: 'data' | 'security'; search: string; entity: string; event: string; from: string; to: string };

type LogRow = { id: number; at: string; user: string; event: StatusValue; label?: string; entity?: string; fields?: string; ip: string | null };

type Detail = { id: number; title: string; at: string; user: string; ip: string | null; userAgent: string | null; changes: Array<{ field: string; old: string; new: string }> };

type Props = {
    filters: Filters;
    options: { entities: Option[]; events: Option[] };
    logs: { data: LogRow[]; meta: PaginationMeta };
    detail?: Detail | null;
    urls: { index: string };
};

// FR-AT-01..03: jejak perubahan data dan aktivitas keamanan, hanya baca.
export default function AuditLogIndex({ filters, options, logs, detail, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);
    const [detailOpen, setDetailOpen] = useState(false);
    const isData = filters.tab === 'data';

    const switchTab = (tab: Filters['tab']) => router.get(urls.index, tab === 'security' ? { tab } : {}, { preserveScroll: true });
    const showDetail = (id: number) => router.reload({ data: { detail: id }, only: ['detail'], onSuccess: () => setDetailOpen(true) });

    return (
        <AppLayout title={t('audit.title')}>
            <PageHeader title={t('audit.title')} description={t('audit.subtitle')} />

            <nav className="mb-4 inline-flex rounded-lg bg-muted p-1" aria-label={t('audit.title')}>
                {(['data', 'security'] as const).map((tab) => (
                    <button
                        key={tab}
                        type="button"
                        onClick={() => switchTab(tab)}
                        aria-current={filters.tab === tab ? 'page' : undefined}
                        className={cn('rounded-md px-3 py-1.5 text-sm font-medium transition-colors', filters.tab === tab ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground')}
                    >
                        {t(`audit.tabs.${tab}`)}
                    </button>
                ))}
            </nav>

            <Card className="gap-0 py-0">
                <FilterBar searchId="audit-search" searchLabel={isData ? t('audit.filters.search') : t('audit.filters.search_user')} search={search} onSearch={setSearch} onReset={() => reset(filters.tab === 'security' ? { tab: 'security' } : {})}>
                    {isData && (
                        <FilterSelect id="audit-entity" label={t('audit.fields.entity')} allLabel={t('audit.filters.all_entities')} value={filters.entity} options={options.entities} onChange={(entity) => apply({ entity })} />
                    )}
                    <FilterSelect id="audit-event" label={t('audit.fields.event')} allLabel={t('audit.filters.all_events')} value={filters.event} options={options.events} onChange={(event) => apply({ event })} />
                    <label htmlFor="audit-from" className="sr-only">
                        {t('audit.filters.from')}
                    </label>
                    <Input id="audit-from" type="date" className="w-auto" title={t('audit.filters.from')} value={filters.from} onChange={(event) => apply({ from: event.target.value })} />
                    <label htmlFor="audit-to" className="sr-only">
                        {t('audit.filters.to')}
                    </label>
                    <Input id="audit-to" type="date" className="w-auto" title={t('audit.filters.to')} value={filters.to} onChange={(event) => apply({ to: event.target.value })} />
                </FilterBar>

                {logs.data.length === 0 ? (
                    <EmptyState icon={History} title={t('audit.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('audit.fields.time')}</TableHead>
                                <TableHead>{t('audit.fields.user')}</TableHead>
                                <TableHead>{t('audit.fields.event')}</TableHead>
                                {isData && <TableHead>{t('audit.fields.entity')}</TableHead>}
                                {isData && <TableHead>{t('audit.fields.fields')}</TableHead>}
                                <TableHead>{t('audit.fields.ip')}</TableHead>
                                {isData && (
                                    <TableHead>
                                        <span className="sr-only">{t('audit.actions.detail')}</span>
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {logs.data.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell className="tabular-nums">{log.at}</TableCell>
                                    <TableCell>{log.user}</TableCell>
                                    <TableCell>{isData ? <Status status={log.event} /> : log.event.label}</TableCell>
                                    {isData && (
                                        <TableCell className="whitespace-normal">
                                            <div className="font-medium">{log.label}</div>
                                            <div className="text-xs text-muted-foreground">{log.entity}</div>
                                        </TableCell>
                                    )}
                                    {isData && <TableCell className="text-xs whitespace-normal text-muted-foreground">{log.fields}</TableCell>}
                                    <TableCell className="text-xs tabular-nums">{log.ip ?? '–'}</TableCell>
                                    {isData && (
                                        <TableCell className="text-right">
                                            <Button variant="outline" size="sm" onClick={() => showDetail(log.id)}>
                                                {t('audit.actions.detail')}
                                                <span className="sr-only">: {log.label}</span>
                                            </Button>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                {(logs.meta.prev || logs.meta.next) && <Pagination meta={logs.meta} />}
            </Card>

            <Sheet open={detailOpen && !!detail} onOpenChange={setDetailOpen}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-2xl">
                    {detail && (
                        <>
                            <SheetHeader>
                                <SheetTitle className="pr-6">{detail.title}</SheetTitle>
                                <SheetDescription className="tabular-nums">{detail.at}</SheetDescription>
                            </SheetHeader>
                            <div className="grid gap-6 px-4 pb-6">
                                <DetailList
                                    items={[
                                        { label: t('audit.fields.user'), value: detail.user },
                                        { label: t('audit.fields.ip'), value: <span className="tabular-nums">{detail.ip ?? '–'}</span> },
                                        { label: t('audit.fields.user_agent'), value: <span className="text-xs break-all">{detail.userAgent ?? '–'}</span> },
                                    ]}
                                />
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('audit.fields.field')}</TableHead>
                                            <TableHead>{t('audit.fields.old_value')}</TableHead>
                                            <TableHead>{t('audit.fields.new_value')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {detail.changes.map((change) => (
                                            <TableRow key={change.field}>
                                                <TableHead scope="row" className="text-xs font-medium">
                                                    {change.field}
                                                </TableHead>
                                                <TableCell className="text-xs break-all whitespace-normal">{change.old}</TableCell>
                                                <TableCell className="text-xs break-all whitespace-normal">{change.new}</TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </>
                    )}
                </SheetContent>
            </Sheet>
        </AppLayout>
    );
}
