import { ListChecks } from 'lucide-react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { TreatmentsTable } from '@/components/record-tables';
import { Card } from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, TreatmentRow } from '@/types';

type Props = {
    filters: { search: string; unit: string; status: string; monitoring: string };
    options: { units: Option[]; statuses: Option[]; monitoring: Option[] };
    treatments: { data: TreatmentRow[]; meta: PaginationMeta };
    urls: { index: string };
};

// FR-RT-04: daftar rencana mitigasi dengan status pemantauan per unit.
export default function TreatmentIndex({ filters, options, treatments, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);

    return (
        <AppLayout title={t('treatments.title')}>
            <PageHeader title={t('treatments.title')} description={t('treatments.subtitle')} />

            <Card className="gap-0 py-0">
                <FilterBar searchId="treatment-search" searchLabel={t('treatments.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="treatment-unit" label={t('risks.fields.unit')} allLabel={t('treatments.filters.all_units')} value={filters.unit} options={options.units} onChange={(unit) => apply({ unit })} />
                    <FilterSelect
                        id="treatment-status"
                        label={t('treatments.fields.status')}
                        allLabel={t('treatments.filters.all_status')}
                        value={filters.status}
                        options={options.statuses}
                        onChange={(status) => apply({ status })}
                    />
                    <FilterSelect
                        id="treatment-monitoring"
                        label={t('treatments.fields.progress_status')}
                        allLabel={t('treatments.filters.all_progress')}
                        value={filters.monitoring}
                        options={options.monitoring}
                        onChange={(monitoring) => apply({ monitoring })}
                    />
                </FilterBar>

                {treatments.data.length === 0 ? <EmptyState icon={ListChecks} title={t('treatments.empty')} /> : <TreatmentsTable rows={treatments.data} showRisk />}

                {(treatments.meta.prev || treatments.meta.next) && <Pagination meta={treatments.meta} />}
            </Card>
        </AppLayout>
    );
}
