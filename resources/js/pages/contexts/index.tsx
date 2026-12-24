import { Link } from '@inertiajs/react';
import { Compass, Plus } from 'lucide-react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { Status } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';

type Props = {
    filters: { search: string; unit: string; period: string; status: string };
    options: { units: Option[]; periods: Option[]; statuses: Option[] };
    contexts: { data: Array<{ id: number; href: string; unit: string; period: string; owner: string; objectives: number; updatedAt: string; status: StatusValue }>; meta: PaginationMeta };
    can: { create: boolean };
    urls: { index: string; create: string };
};

// FR-CTX-01: konteks risiko per unit dan periode.
export default function ContextIndex({ filters, options, contexts, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);

    return (
        <AppLayout title={t('contexts.title')}>
            <PageHeader
                title={t('contexts.title')}
                description={t('contexts.subtitle')}
                actions={
                    can.create && (
                        <Button asChild>
                            <Link href={urls.create}>
                                <Plus aria-hidden="true" />
                                {t('contexts.actions.create')}
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="gap-0 py-0">
                <FilterBar searchId="context-search" searchLabel={t('contexts.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="context-unit" label={t('contexts.fields.unit')} allLabel={t('contexts.filters.all_units')} value={filters.unit} options={options.units} onChange={(unit) => apply({ unit })} />
                    <FilterSelect id="context-period" label={t('contexts.fields.period')} allLabel={t('contexts.filters.all_periods')} value={filters.period} options={options.periods} onChange={(period) => apply({ period })} />
                    <FilterSelect id="context-status" label={t('contexts.fields.status')} allLabel={t('contexts.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                </FilterBar>

                {contexts.data.length === 0 ? (
                    <EmptyState icon={Compass} title={t('contexts.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('contexts.fields.unit')}</TableHead>
                                <TableHead>{t('contexts.fields.period')}</TableHead>
                                <TableHead className="text-right">{t('contexts.fields.objectives')}</TableHead>
                                <TableHead>{t('contexts.fields.owner')}</TableHead>
                                <TableHead>{t('contexts.fields.updated_at')}</TableHead>
                                <TableHead>{t('contexts.fields.status')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {contexts.data.map((row) => (
                                <TableRow key={row.id}>
                                    <TableCell className="min-w-48 whitespace-normal">
                                        <Link href={row.href} className="font-medium hover:underline">
                                            {row.unit}
                                        </Link>
                                    </TableCell>
                                    <TableCell>{row.period}</TableCell>
                                    <TableCell className="text-right tabular-nums">{row.objectives}</TableCell>
                                    <TableCell>{row.owner}</TableCell>
                                    <TableCell className="tabular-nums">{row.updatedAt}</TableCell>
                                    <TableCell>
                                        <Status status={row.status} />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                {(contexts.meta.prev || contexts.meta.next) && <Pagination meta={contexts.meta} />}
            </Card>
        </AppLayout>
    );
}
