import { Link } from '@inertiajs/react';
import { Plus, Siren } from 'lucide-react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { IncidentsTable } from '@/components/record-tables';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { IncidentRow, Option } from '@/types';

type Props = {
    filters: { search: string; unit: string; type: string; status: string; escalated: string };
    options: { units: Option[]; types: Option[]; statuses: Option[]; escalated: Option[] };
    incidents: { data: IncidentRow[]; meta: PaginationMeta };
    can: { create: boolean };
    urls: { index: string; create: string };
};

// FR-LE-01, FR-LE-03: register insiden dan loss event per unit.
export default function IncidentIndex({ filters, options, incidents, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);

    return (
        <AppLayout title={t('incidents.title')}>
            <PageHeader
                title={t('incidents.title')}
                description={t('incidents.subtitle')}
                actions={
                    can.create && (
                        <Button asChild>
                            <Link href={urls.create}>
                                <Plus aria-hidden="true" />
                                {t('incidents.actions.create')}
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="gap-0 py-0">
                <FilterBar searchId="incident-search" searchLabel={t('incidents.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="incident-unit" label={t('incidents.fields.unit')} allLabel={t('incidents.filters.all_units')} value={filters.unit} options={options.units} onChange={(unit) => apply({ unit })} />
                    <FilterSelect id="incident-type" label={t('incidents.fields.type')} allLabel={t('incidents.filters.all_types')} value={filters.type} options={options.types} onChange={(type) => apply({ type })} />
                    <FilterSelect
                        id="incident-status"
                        label={t('incidents.fields.status')}
                        allLabel={t('incidents.filters.all_status')}
                        value={filters.status}
                        options={options.statuses}
                        onChange={(status) => apply({ status })}
                    />
                    <FilterSelect
                        id="incident-escalated"
                        label={t('incidents.escalation.filter_label')}
                        allLabel={t('incidents.escalation.filter_all')}
                        value={filters.escalated}
                        options={options.escalated}
                        onChange={(escalated) => apply({ escalated })}
                    />
                </FilterBar>

                {incidents.data.length === 0 ? <EmptyState icon={Siren} title={t('incidents.empty')} /> : <IncidentsTable rows={incidents.data} detailed />}

                {(incidents.meta.prev || incidents.meta.next) && <Pagination meta={incidents.meta} />}
            </Card>
        </AppLayout>
    );
}
