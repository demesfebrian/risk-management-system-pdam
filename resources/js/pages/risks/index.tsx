import { Link } from '@inertiajs/react';
import { Person } from '@/components/user-avatar';
import { Download, FileUp, Plus, ShieldAlert } from 'lucide-react';
import { EmptyState, FilterBar, FilterSelect, useListFilters } from '@/components/list-filters';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Status, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';
import type { Option, StatusValue } from '@/types';

type Filters = { search: string; unit: string; category: string; status: string; process_area: string; reassessment: string };

type RiskRow = {
    id: number;
    code: string;
    title: string;
    sop: string | null;
    href: string;
    unit: string;
    category: string;
    processArea: string | null;
    owner: string;
    identifiedAt: string;
    status: StatusValue;
    needsReassessment: boolean;
    acceptanceExpired: boolean;
};

type Props = {
    filters: Filters;
    options: { units: Option[]; categories: Option[]; statuses: Option[]; processAreas: Option[] };
    risks: { data: RiskRow[]; meta: { from: number | null; to: number | null; total: number; prev: string | null; next: string | null } };
    can: { create: boolean; import: boolean };
    urls: { index: string; create: string; import: string; export: string };
};

// FR-RR-07: pencarian, filter, dan ekspor Excel. Filter disimpan di URL agar bisa dibagikan.
export default function RiskIndex({ filters, options, risks, can, urls }: Props) {
    const { t } = useTranslation();
    const { search, setSearch, apply, reset } = useListFilters(filters, urls.index);

    const exportQuery = new URLSearchParams(Object.entries(filters).filter(([, value]) => value !== '')).toString();

    return (
        <AppLayout title={t('risks.title')}>
            <PageHeader
                title={t('risks.title')}
                description={t('risks.subtitle')}
                actions={
                    <>
                        <Button variant="outline" asChild>
                            <a href={exportQuery ? `${urls.export}?${exportQuery}` : urls.export} title={t('risks.export.help')}>
                                <Download aria-hidden="true" />
                                {t('risks.export.action')}
                            </a>
                        </Button>
                        {can.import && (
                            <Button variant="outline" asChild>
                                <Link href={urls.import}>
                                    <FileUp aria-hidden="true" />
                                    {t('risks.import.actions.open')}
                                </Link>
                            </Button>
                        )}
                        {can.create && (
                            <Button asChild>
                                <Link href={urls.create}>
                                    <Plus aria-hidden="true" />
                                    {t('risks.actions.create')}
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />

            <Card className="gap-0 py-0">
                <FilterBar searchId="risk-search" searchLabel={t('risks.filters.search')} search={search} onSearch={setSearch} onReset={reset}>
                    <FilterSelect id="risk-unit" label={t('risks.fields.unit')} allLabel={t('risks.filters.all_units')} value={filters.unit} options={options.units} onChange={(unit) => apply({ unit })} />
                    <FilterSelect
                        id="risk-category"
                        label={t('risks.fields.category')}
                        allLabel={t('risks.filters.all_categories')}
                        value={filters.category}
                        options={options.categories}
                        onChange={(category) => apply({ category })}
                    />
                    <FilterSelect
                        id="risk-process-area"
                        label={t('risks.fields.process_area')}
                        allLabel={t('risks.filters.all_process_areas')}
                        value={filters.process_area}
                        options={options.processAreas}
                        onChange={(process_area) => apply({ process_area })}
                    />
                    <FilterSelect id="risk-status" label={t('risks.fields.status')} allLabel={t('risks.filters.all_status')} value={filters.status} options={options.statuses} onChange={(status) => apply({ status })} />
                    <FilterSelect
                        id="risk-reassessment"
                        label={t('risks.filters.reassessment')}
                        allLabel={t('risks.filters.all_reassessment')}
                        value={filters.reassessment}
                        options={[{ value: '1', label: t('risks.reassessment.badge') }]}
                        onChange={(reassessment) => apply({ reassessment })}
                    />
                </FilterBar>

                {risks.data.length === 0 ? (
                    <EmptyState icon={ShieldAlert} title={t('risks.empty')} />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-4">{t('risks.fields.code')}</TableHead>
                                <TableHead>{t('risks.fields.title')}</TableHead>
                                <TableHead>{t('risks.fields.unit')}</TableHead>
                                <TableHead>
                                    {t('risks.fields.category')} / {t('risks.fields.process_area')}
                                </TableHead>
                                <TableHead>{t('risks.fields.owner')}</TableHead>
                                <TableHead>{t('risks.fields.identified_at')}</TableHead>
                                <TableHead className="pr-4">{t('risks.fields.status')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {risks.data.map((risk) => (
                                <TableRow key={risk.id}>
                                    <TableCell className="pl-4 tabular-nums">{risk.code}</TableCell>
                                    <TableCell className="min-w-56 whitespace-normal">
                                        <Link href={risk.href} className="font-medium hover:underline">
                                            {risk.title}
                                        </Link>
                                        {risk.sop && <div className="text-xs text-muted-foreground">{risk.sop}</div>}
                                        {risk.acceptanceExpired && (
                                            <div className="mt-1">
                                                <StatusBadge tone="warning">{t('risks.acceptance_expired.badge')}</StatusBadge>
                                            </div>
                                        )}
                                        {risk.needsReassessment && (
                                            <div className="mt-1">
                                                <StatusBadge tone="warning">{t('risks.reassessment.badge')}</StatusBadge>
                                            </div>
                                        )}
                                    </TableCell>
                                    <TableCell className="min-w-28 whitespace-normal">{risk.unit}</TableCell>
                                    <TableCell className="min-w-32 whitespace-normal">
                                        {risk.category}
                                        {risk.processArea && <div className="text-xs text-muted-foreground">{risk.processArea}</div>}
                                    </TableCell>
                                    <TableCell className="min-w-36 whitespace-normal">{risk.owner && <Person name={risk.owner} />}</TableCell>
                                    <TableCell className="tabular-nums">{risk.identifiedAt}</TableCell>
                                    <TableCell className="pr-4">
                                        <Status status={risk.status} />
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                {(risks.meta.prev || risks.meta.next) && <Pagination meta={risks.meta} />}
            </Card>
        </AppLayout>
    );
}
