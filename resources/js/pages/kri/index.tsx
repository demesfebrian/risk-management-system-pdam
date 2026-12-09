import { Link } from '@inertiajs/react';
import { FileUp, Gauge } from 'lucide-react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination, type PaginationMeta } from '@/components/pagination';
import { KrisTable } from '@/components/record-tables';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { KriRow, Option } from '@/types';

type Props = {
    filters: { search: string; unit: string; status: string; signal: string };
    options: { units: Option[]; statuses: Option[]; signals: Option[] };
    kris: { data: KriRow[]; meta: PaginationMeta };
    can: { import: boolean };
    urls: { index: string; import: string };
};

// FR-KRI-02: daftar KRI per risiko dengan status warna nilai terbaru.
export default function KriIndex({ filters, options, kris, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);

    return (
        <AppLayout title={t('kri.title')}>
            <PageHeader
                title={t('kri.title')}
                description={t('kri.subtitle')}
                actions={
                    can.import && (
                        <Button variant="outline" asChild>
                            <Link href={urls.import}>
                                <FileUp aria-hidden="true" />
                                {t('kri.import.actions.open')}
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="gap-0 py-0">
                <FilterBar searchId="kri-search" searchLabel={t('kri.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="kri-unit" label={t('risks.fields.unit')} allLabel={t('kri.filters.all_units')} value={filters.unit} options={options.units} onChange={(unit) => apply({ unit })} />
                    <FilterSelect id="kri-status" label={t('kri.fields.approval_status')} allLabel={t('kri.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                    <FilterSelect id="kri-signal" label={t('kri.fields.signal')} allLabel={t('kri.filters.all_signals')} value={filters.signal} options={options.signals} onChange={(signal) => apply({ signal })} />
                </FilterBar>

                {kris.data.length === 0 ? <EmptyState icon={Gauge} title={t('kri.empty')} /> : <KrisTable rows={kris.data} showRisk />}

                {(kris.meta.prev || kris.meta.next) && <Pagination meta={kris.meta} />}
            </Card>
        </AppLayout>
    );
}
