import { router } from '@inertiajs/react';
import { LayoutDashboard } from 'lucide-react';
import type { ReactNode } from 'react';
import { Bar, BarChart, CartesianGrid, Cell, XAxis, YAxis } from 'recharts';
import { HeatMap, type MatrixData } from '@/components/dashboard/heat-map';
import { TableDetails } from '@/components/dashboard/table-details';
import { ScoreBadge, type Score } from '@/components/score-badge';
import { StatusBadge, statusBadgeClass, type Tone } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartContainer, ChartLegend, ChartLegendContent, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslation } from '@/hooks/use-translation';
import AppLayout from '@/layouts/app-layout';

type Option = { value: string; label: string; depth?: number };
type Link = { count: number; href: string; label: string };

type CountRow = { name: string; count: number; above: number; aboveNote: string; href: string | null };

type DashboardData = {
    periodName: string | null;
    assessedCount: number;
    otherMatrixCount: number;
    previousMatrix: boolean;
    tiles: { label: string; value: string; note: string | null; href: string | null }[];
    matrix: MatrixData | null;
    inherentCells: Record<string, number>;
    residualCells: Record<string, number>;
    targetCells: Record<string, number>;
    levels: { name: string; color: string; count: number }[];
    categories: CountRow[];
    processAreas: CountRow[];
    topRisks: { id: number; code: string; title: string; unit: string; href: string; aboveAppetite: boolean; inherent: Score | null; residual: Score | null }[];
    progressLabels: Record<'on_track' | 'at_risk' | 'overdue', string>;
    mitigation: { unitId: number; unit: string; counts: Record<'on_track' | 'at_risk' | 'overdue', Link> }[];
    kriCounts: { status: string; label: string; count: number; tone: Tone; href: string | null }[];
    redKris: { id: number; name: string; riskCode: string; value: string; period: string | null; href: string }[];
    kriTrend: { month: string; monthLong: string; green: number; yellow: number; red: number; noThreshold: number }[];
    kriNameLabel: string;
    lossTrend: { month: string; monthLong: string; count: number; countNote: string; netLoss: number; netLossLabel: string }[] | null;
    labels: Record<'code' | 'title' | 'unit' | 'category' | 'processArea' | 'likelihood' | 'impact', string>;
};

type Props = {
    data: DashboardData | null;
    accounts: { counts: Record<'active' | 'locked' | 'inactive' | 'password_expired', number>; url: string } | null;
    filters?: { period: string; unit: string; category: string; process_area: string };
    options?: { periods: Option[]; units: Option[]; categories: Option[]; processAreas: Option[] };
    dashboardUrl?: string;
};

const ALL = 'all';
const PROGRESS_TONES = { on_track: 'info', at_risk: 'warning', overdue: 'danger' } as const;
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

export default function Dashboard({ data, accounts, filters, options, dashboardUrl }: Props) {
    const { t } = useTranslation();
    const title = t('app.nav.dashboard');

    return (
        <AppLayout title={title}>
            <div className="mb-6 space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                {data && <p className="text-sm text-muted-foreground">{t('dashboard.scope_note')}</p>}
            </div>

            {data && filters && options && dashboardUrl ? (
                <RiskDashboard data={data} filters={filters} options={options} dashboardUrl={dashboardUrl} />
            ) : accounts ? (
                <AccountSummary accounts={accounts} />
            ) : (
                <Card>
                    <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
                        <span className="flex size-12 items-center justify-center rounded-xl bg-muted" aria-hidden="true">
                            <LayoutDashboard className="size-6 text-muted-foreground" />
                        </span>
                        <h2 className="font-medium">{t('dashboard.no_access')}</h2>
                    </CardContent>
                </Card>
            )}
        </AppLayout>
    );
}

function AccountSummary({ accounts }: { accounts: NonNullable<Props['accounts']> }) {
    const { t } = useTranslation();

    return (
        <section aria-labelledby="accounts-title">
            <h2 id="accounts-title" className="mb-3 text-sm font-medium text-muted-foreground">
                {t('dashboard.accounts.title')}
            </h2>
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {(['active', 'locked', 'inactive', 'password_expired'] as const).map((key) => (
                    <a key={key} href={accounts.url} className="rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
                        <Card className="h-full gap-2 py-5 transition-colors hover:border-foreground/30">
                            <CardHeader className="px-5">
                                <CardDescription>{t(`dashboard.accounts.${key}`)}</CardDescription>
                                <CardTitle className="text-2xl tabular-nums">{accounts.counts[key]}</CardTitle>
                            </CardHeader>
                        </Card>
                    </a>
                ))}
            </div>
            <p className="mt-3 text-sm text-muted-foreground">{t('dashboard.accounts.note')}</p>
        </section>
    );
}

function RiskDashboard({ data, filters, options, dashboardUrl }: Required<Pick<Props, 'filters' | 'options' | 'dashboardUrl'>> & { data: DashboardData }) {
    const { t, choice } = useTranslation();

    const applyFilter = (key: keyof typeof filters, value: string) => {
        const next = { ...filters, [key]: value === ALL ? '' : value };
        router.get(dashboardUrl, Object.fromEntries(Object.entries(next).filter(([, item]) => item !== '')), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const empty = <p className="text-sm text-muted-foreground">{t('dashboard.empty_period')}</p>;

    return (
        <div className="grid gap-6">
            <Card className="py-4">
                <CardContent className="flex flex-wrap items-center gap-2 px-4">
                    <FilterSelect id="dashboard-period" label={t('dashboard.filters.period')} value={filters.period || ALL} onChange={(value) => applyFilter('period', value)}
                        options={options.periods} emptyLabel={options.periods.length === 0 ? t('dashboard.filters.no_period') : undefined} />
                    <FilterSelect id="dashboard-unit" label={t('dashboard.filters.unit')} value={filters.unit || ALL} onChange={(value) => applyFilter('unit', value)}
                        options={options.units} allLabel={t('dashboard.filters.all_units')} />
                    <FilterSelect id="dashboard-category" label={t('dashboard.filters.category')} value={filters.category || ALL} onChange={(value) => applyFilter('category', value)}
                        options={options.categories} allLabel={t('dashboard.filters.all_categories')} />
                    <FilterSelect id="dashboard-process-area" label={t('dashboard.filters.process_area')} value={filters.process_area || ALL} onChange={(value) => applyFilter('process_area', value)}
                        options={options.processAreas} allLabel={t('dashboard.filters.all_process_areas')} />
                    <Button variant="ghost" onClick={() => router.get(dashboardUrl, {}, { preserveScroll: true, replace: true })}>
                        {t('dashboard.reset')}
                    </Button>
                </CardContent>
            </Card>

            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
                {data.tiles.map((tile) => {
                    const body = (
                        <Card className="h-full gap-1 py-5 transition-colors">
                            <CardHeader className="gap-1 px-5">
                                <CardDescription className="font-medium">{tile.label}</CardDescription>
                                <CardTitle className="text-2xl font-semibold tracking-tight tabular-nums [overflow-wrap:normal] [word-break:keep-all]">{tile.value}</CardTitle>
                                {tile.note && <p className="text-xs text-muted-foreground">{tile.note}</p>}
                            </CardHeader>
                        </Card>
                    );

                    return tile.href ? (
                        <a key={tile.label} href={tile.href} className="rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none [&>div]:hover:border-foreground/30">
                            {body}
                        </a>
                    ) : (
                        <div key={tile.label}>{body}</div>
                    );
                })}
            </div>

            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center gap-2">
                    <CardTitle>{t('dashboard.heat_map.title')}</CardTitle>
                    {data.matrix && <CardDescription className="ml-auto">{t('dashboard.heat_map.matrix', { name: data.matrix.name })}</CardDescription>}
                </CardHeader>
                <CardContent>
                    {data.matrix === null ? (
                        <p className="text-sm text-muted-foreground">{t('dashboard.heat_map.no_matrix')}</p>
                    ) : data.assessedCount === 0 ? (
                        empty
                    ) : (
                        <>
                            <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                                {(['inherent', 'residual', 'target'] as const).map((type) => (
                                    <div key={type}>
                                        <h3 className="mb-2 text-sm font-medium">{t(`dashboard.heat_map.${type}`)}</h3>
                                        <HeatMap
                                            id={`heat-${type}`}
                                            matrix={data.matrix as MatrixData}
                                            counts={{ inherent: data.inherentCells, residual: data.residualCells, target: data.targetCells }[type]}
                                            caption={t('dashboard.heat_map.caption')}
                                            likelihoodLabel={data.labels.likelihood}
                                            impactLabel={data.labels.impact}
                                            cellLabel={(score, level, count) => t('dashboard.heat_map.cell', { score, level, count })}
                                        />
                                    </div>
                                ))}
                            </div>
                            {data.previousMatrix && <p className="mt-4 text-sm text-muted-foreground">{t('dashboard.heat_map.previous_matrix')}</p>}
                            {data.otherMatrixCount > 0 && (
                                <p className="mt-4 text-sm text-muted-foreground">{choice('dashboard.heat_map.other_matrix', data.otherMatrixCount)}</p>
                            )}
                        </>
                    )}
                </CardContent>
            </Card>

            <div className="grid gap-6 lg:grid-cols-12">
                <Card className="min-w-0 lg:col-span-7">
                    <CardHeader>
                        <CardTitle>{t('dashboard.top.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        {data.topRisks.length === 0 ? (
                            <div className="px-6">{empty}</div>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-6">#</TableHead>
                                        <TableHead>{data.labels.title}</TableHead>
                                        <TableHead className="text-right">{t('dashboard.top.inherent')}</TableHead>
                                        <TableHead className="pr-6 text-right">{t('dashboard.top.residual')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {data.topRisks.map((risk, index) => (
                                        <TableRow key={risk.id}>
                                            <TableCell className="pl-6 text-muted-foreground tabular-nums">{index + 1}</TableCell>
                                            <TableCell className="whitespace-normal">
                                                <a href={risk.href} className="line-clamp-2 font-medium hover:underline">
                                                    {risk.title}
                                                </a>
                                                <span className="block text-xs text-muted-foreground">
                                                    <span className="tabular-nums">{risk.code}</span> · {risk.unit}
                                                </span>
                                                {risk.aboveAppetite && <StatusBadge tone="danger" className="mt-1">{t('dashboard.top.above_appetite')}</StatusBadge>}
                                            </TableCell>
                                            <TableCell className="text-right">{risk.inherent && <ScoreBadge score={risk.inherent} />}</TableCell>
                                            <TableCell className="pr-6 text-right">{risk.residual && <ScoreBadge score={risk.residual} />}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card className="lg:col-span-5">
                    <CardHeader>
                        <CardTitle>{t('dashboard.levels.title')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {data.assessedCount === 0 ? (
                            empty
                        ) : (
                            <>
                                <ChartContainer config={{ count: { label: t('dashboard.levels.series') } } satisfies ChartConfig} className="h-[220px] w-full" role="img" aria-label={t('dashboard.levels.aria')}>
                                    <BarChart data={data.levels} accessibilityLayer>
                                        <CartesianGrid vertical={false} />
                                        <XAxis dataKey="name" tickLine={false} axisLine={false} tickMargin={8} />
                                        <YAxis allowDecimals={false} tickLine={false} axisLine={false} width={28} />
                                        <ChartTooltip cursor={false} content={<ChartTooltipContent hideIndicator />} />
                                        <Bar dataKey="count" radius={[4, 4, 0, 0]} maxBarSize={48}>
                                            {data.levels.map((level) => (
                                                <Cell key={level.name} fill={level.color} />
                                            ))}
                                        </Bar>
                                    </BarChart>
                                </ChartContainer>
                                <TableDetails summary={t('dashboard.show_table')}>
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{t('dashboard.levels.level')}</TableHead>
                                                <TableHead className="text-right">{t('dashboard.levels.series')}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {data.levels.map((level) => (
                                                <TableRow key={level.name}>
                                                    <TableCell>{level.name}</TableCell>
                                                    <TableCell className="text-right tabular-nums">{level.count}</TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </TableDetails>
                            </>
                        )}
                    </CardContent>
                </Card>

                <CountCard title={t('dashboard.categories.title')} aria={t('dashboard.categories.aria')} nameLabel={data.labels.category} rows={data.categories} empty={empty} />
                <CountCard title={t('dashboard.process_areas.title')} aria={t('dashboard.process_areas.title')} nameLabel={data.labels.processArea} rows={data.processAreas} empty={empty} />

                <Card className="min-w-0 lg:col-span-6">
                    <CardHeader>
                        <CardTitle>{t('dashboard.mitigation.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        {data.mitigation.length === 0 ? (
                            <p className="px-6 text-sm text-muted-foreground">{t('dashboard.mitigation.empty')}</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-6">{data.labels.unit}</TableHead>
                                        {(Object.keys(PROGRESS_TONES) as (keyof typeof PROGRESS_TONES)[]).map((status) => (
                                            <TableHead key={status} className="text-right last:pr-6">
                                                {data.progressLabels[status]}
                                            </TableHead>
                                        ))}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {data.mitigation.map((row) => (
                                        <TableRow key={row.unitId}>
                                            <TableCell className="pl-6">{row.unit}</TableCell>
                                            {(Object.keys(PROGRESS_TONES) as (keyof typeof PROGRESS_TONES)[]).map((status) => {
                                                const link = row.counts[status];
                                                return (
                                                    <TableCell key={status} className="text-right last:pr-6">
                                                        {link.count > 0 ? (
                                                            <a href={link.href} aria-label={link.label} className={statusBadgeClass(PROGRESS_TONES[status], 'tabular-nums hover:underline')}>
                                                                {link.count}
                                                            </a>
                                                        ) : (
                                                            <span className="text-muted-foreground tabular-nums">0</span>
                                                        )}
                                                    </TableCell>
                                                );
                                            })}
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card className="min-w-0 lg:col-span-6">
                    <CardHeader>
                        <CardTitle>{t('dashboard.kri.title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        <ul className="flex flex-wrap gap-2 px-6">
                            {data.kriCounts.map((item) => (
                                <li key={item.status}>
                                    {item.href ? (
                                        <a href={item.href} className={statusBadgeClass(item.tone, 'hover:underline')}>
                                            {item.label}: <span className="tabular-nums">{item.count}</span>
                                        </a>
                                    ) : (
                                        <StatusBadge tone={item.tone}>
                                            {item.label}: <span className="tabular-nums">{item.count}</span>
                                        </StatusBadge>
                                    )}
                                </li>
                            ))}
                        </ul>
                        {data.redKris.length > 0 && (
                            <Table className="mt-4 border-t">
                                <TableCaption className="sr-only">{t('dashboard.kri.red_list')}</TableCaption>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-6">{data.kriNameLabel}</TableHead>
                                        <TableHead>{t('dashboard.kri.risk')}</TableHead>
                                        <TableHead className="pr-6 text-right">{t('dashboard.kri.latest')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {data.redKris.map((kri) => (
                                        <TableRow key={kri.id}>
                                            <TableCell className="pl-6 whitespace-normal">
                                                <a href={kri.href} className="font-medium hover:underline">
                                                    {kri.name}
                                                </a>
                                            </TableCell>
                                            <TableCell className="text-sm tabular-nums">{kri.riskCode}</TableCell>
                                            <TableCell className="pr-6 text-right text-sm">
                                                <span className="tabular-nums">{kri.value}</span>
                                                {kri.period && <span className="block text-muted-foreground">{kri.period}</span>}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <KriTrendCard rows={data.kriTrend} />

                {data.lossTrend && (
                    <Card className="min-w-0 lg:col-span-6">
                        <CardHeader>
                            <CardTitle>{t('dashboard.loss.title')}</CardTitle>
                            <CardDescription>{t('dashboard.loss.note')}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ChartContainer config={{ netLoss: { label: t('dashboard.loss.series'), color: 'var(--chart-1)' } } satisfies ChartConfig} className="h-[220px] w-full" role="img" aria-label={t('dashboard.loss.aria')}>
                                <BarChart data={data.lossTrend} accessibilityLayer>
                                    <CartesianGrid vertical={false} />
                                    <XAxis dataKey="month" tickLine={false} axisLine={false} tickMargin={8} />
                                    <YAxis tickLine={false} axisLine={false} width={72} tickFormatter={(value: number) => new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value)} />
                                    <ChartTooltip
                                        cursor={false}
                                        content={
                                            <ChartTooltipContent
                                                labelFormatter={(label, payload) => `${label} · ${payload?.[0]?.payload?.countNote ?? ''}`}
                                                formatter={(value) => rupiah.format(Number(value))}
                                            />
                                        }
                                    />
                                    <Bar dataKey="netLoss" fill="var(--color-netLoss)" radius={[4, 4, 0, 0]} maxBarSize={36} />
                                </BarChart>
                            </ChartContainer>
                            <TableDetails summary={t('dashboard.show_table')}>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>{t('dashboard.loss.month')}</TableHead>
                                            <TableHead className="text-right">{t('dashboard.loss.count')}</TableHead>
                                            <TableHead className="text-right">{t('dashboard.loss.series')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {data.lossTrend.map((row) => (
                                            <TableRow key={row.monthLong}>
                                                <TableCell>{row.monthLong}</TableCell>
                                                <TableCell className="text-right tabular-nums">{row.count}</TableCell>
                                                <TableCell className="text-right tabular-nums">{row.netLossLabel}</TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </TableDetails>
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}

function CountCard({ title, aria, nameLabel, rows, empty }: { title: string; aria: string; nameLabel: string; rows: CountRow[]; empty: ReactNode }) {
    const { t } = useTranslation();

    return (
        <Card className="min-w-0 lg:col-span-6">
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    empty
                ) : (
                    <>
                        <ChartContainer
                            config={{ count: { label: t('dashboard.categories.series'), color: 'var(--chart-2)' } } satisfies ChartConfig}
                            className="w-full"
                            style={{ height: `${Math.max(12, rows.length * 2.4 + 3)}rem` }}
                            role="img"
                            aria-label={aria}
                        >
                            <BarChart data={rows} layout="vertical" accessibilityLayer margin={{ left: 8 }}>
                                <CartesianGrid horizontal={false} />
                                <XAxis type="number" allowDecimals={false} tickLine={false} axisLine={false} />
                                <YAxis type="category" dataKey="name" tickLine={false} axisLine={false} width={140} />
                                <ChartTooltip cursor={false} content={<ChartTooltipContent labelFormatter={(label, payload) => `${label} · ${payload?.[0]?.payload?.aboveNote ?? ''}`} />} />
                                <Bar
                                    dataKey="count"
                                    fill="var(--color-count)"
                                    radius={[0, 4, 4, 0]}
                                    maxBarSize={28}
                                    className="cursor-pointer"
                                    onClick={(entry) => {
                                        const href = (entry as { payload?: { href?: string | null } }).payload?.href;
                                        if (href) window.location.assign(href);
                                    }}
                                />
                            </BarChart>
                        </ChartContainer>
                        <TableDetails summary={t('dashboard.show_table')}>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{nameLabel}</TableHead>
                                        <TableHead className="text-right">{t('dashboard.categories.series')}</TableHead>
                                        <TableHead className="text-right">{t('dashboard.categories.above')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.name}>
                                            <TableCell className="whitespace-normal">
                                                {row.href ? (
                                                    <a href={row.href} className="font-medium hover:underline">
                                                        {row.name}
                                                    </a>
                                                ) : (
                                                    row.name
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">{row.count}</TableCell>
                                            <TableCell className="text-right tabular-nums">{row.above}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableDetails>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

// Warna status KRI selalu disertai legenda dan tabel, sehingga tidak hanya dibedakan oleh warna.
function KriTrendCard({ rows }: { rows: DashboardData['kriTrend'] }) {
    const { t } = useTranslation();
    const series = [
        { key: 'green', label: t('dashboard.kri.status.green'), color: 'var(--success)' },
        { key: 'yellow', label: t('dashboard.kri.status.yellow'), color: 'var(--chart-4)' },
        { key: 'red', label: t('dashboard.kri.status.red'), color: 'var(--destructive)' },
        { key: 'noThreshold', label: t('dashboard.kri.status.no_threshold'), color: 'var(--muted-foreground)' },
    ] as const;
    const config = Object.fromEntries(series.map(({ key, label, color }) => [key, { label, color }])) satisfies ChartConfig;

    return (
        <Card className="min-w-0 lg:col-span-6">
            <CardHeader>
                <CardTitle>{t('dashboard.kri_trend.title')}</CardTitle>
                <CardDescription>{t('dashboard.kri_trend.note')}</CardDescription>
            </CardHeader>
            <CardContent>
                {rows.every((row) => series.every(({ key }) => row[key] === 0)) ? (
                    <p className="text-sm text-muted-foreground">{t('dashboard.kri_trend.empty')}</p>
                ) : (
                    <>
                        <ChartContainer config={config} className="h-[220px] w-full" role="img" aria-label={t('dashboard.kri_trend.aria')}>
                            <BarChart data={rows} accessibilityLayer>
                                <CartesianGrid vertical={false} />
                                <XAxis dataKey="month" tickLine={false} axisLine={false} tickMargin={8} interval={1} />
                                <YAxis allowDecimals={false} tickLine={false} axisLine={false} width={28} />
                                <ChartTooltip cursor={false} content={<ChartTooltipContent />} />
                                <ChartLegend itemSorter={null} content={<ChartLegendContent />} />
                                {series.map(({ key }) => (
                                    <Bar key={key} dataKey={key} stackId="kri" fill={`var(--color-${key})`} stroke="var(--card)" strokeWidth={1} maxBarSize={36} />
                                ))}
                            </BarChart>
                        </ChartContainer>
                        <TableDetails summary={t('dashboard.show_table')}>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('dashboard.loss.month')}</TableHead>
                                        {series.map(({ key, label }) => (
                                            <TableHead key={key} className="text-right">
                                                {label}
                                            </TableHead>
                                        ))}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.monthLong}>
                                            <TableCell>{row.monthLong}</TableCell>
                                            {series.map(({ key }) => (
                                                <TableCell key={key} className="text-right tabular-nums">
                                                    {row[key]}
                                                </TableCell>
                                            ))}
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableDetails>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

type FilterSelectProps = {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: Option[];
    allLabel?: string;
    emptyLabel?: string;
};

function FilterSelect({ id, label, value, onChange, options, allLabel, emptyLabel }: FilterSelectProps) {
    return (
        <div>
            <label htmlFor={id} className="sr-only">
                {label}
            </label>
            <Select value={value} onValueChange={onChange} disabled={options.length === 0 && !allLabel}>
                <SelectTrigger id={id} className="min-w-44">
                    <SelectValue placeholder={emptyLabel ?? label} />
                </SelectTrigger>
                <SelectContent>
                    {allLabel && <SelectItem value={ALL}>{allLabel}</SelectItem>}
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {'— '.repeat(option.depth ?? 0)}
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

