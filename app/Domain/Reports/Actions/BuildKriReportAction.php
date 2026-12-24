<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Reports\Support\ReportScope;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

// FR-RP-05: KRI yang disetujui dengan nilai terakhir dan tren beberapa periode terakhir sesuai frekuensinya.
class BuildKriReportAction
{
    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $trendPeriods = (int) config('rms.reports.kri_trend_periods');
        $riskKris = RiskKri::query()
            ->where('status', RiskKriStatus::Approved)
            ->whereHas('risk', fn (Builder $risk) => ReportScope::risks($risk, $user, $filters))
            ->with(['kri', 'risk.orgUnit', 'risk.owner', 'responsible', 'latestValue'])
            ->get()
            ->sortBy([fn (RiskKri $a, RiskKri $b): int => strcmp($a->risk->code, $b->risk->code), fn (RiskKri $a, RiskKri $b): int => strcmp($a->kri->code, $b->kri->code)])
            ->values();

        $rows = [];
        $trend = [];
        $counts = ['green' => 0, 'yellow' => 0, 'red' => 0, 'no_threshold' => 0, 'no_value' => 0];

        foreach ($riskKris as $riskKri) {
            $latest = $riskKri->latestValue;
            $frequency = $riskKri->kri->frequency;
            $counts[$latest->status->value ?? 'no_value']++;

            $rows[] = [
                count($rows) + 1,
                $riskKri->kri->code,
                $riskKri->kri->name,
                $riskKri->risk->code,
                $riskKri->risk->orgUnit->name,
                $riskKri->kri->unit,
                $frequency->label(),
                $riskKri->kri->direction->label(),
                $riskKri->yellow_threshold,
                $riskKri->red_threshold,
                $latest?->value,
                $latest !== null ? $frequency->periodLabel($latest->period_start) : null,
                $latest !== null ? $latest->status->label() : __('dashboard.kri.status.no_value'),
                $riskKri->responsibleUser()->name,
            ];

            $values = $riskKri->values()->reorder('period_start', 'desc')->limit($trendPeriods)->get()->reverse();
            foreach ($values as $value) {
                /** @var KriValue $value */
                $trend[] = [
                    $riskKri->kri->code,
                    $riskKri->risk->code,
                    $frequency->periodLabel($value->period_start),
                    $value->value,
                    $value->status->label(),
                ];
            }
        }

        $sections = [
            new ReportSection(
                title: __('dashboard.kri.title'),
                columns: [new ReportColumn(__('reports.columns.status'), width: 24), new ReportColumn(__('reports.columns.count'), ColumnType::Integer, 12)],
                rows: array_map(fn (string $status): array => [__('dashboard.kri.status.'.$status), $counts[$status]], array_keys($counts)),
            ),
            new ReportSection(
                title: __('reports.kri.section'),
                columns: [
                    new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                    new ReportColumn(__('reports.columns.code'), width: 10),
                    new ReportColumn(__('reports.columns.kri'), width: 34),
                    new ReportColumn(__('reports.columns.risk_code'), width: 16),
                    new ReportColumn(__('risks.fields.unit'), width: 20),
                    new ReportColumn(__('reports.columns.unit_of_measure'), width: 10),
                    new ReportColumn(__('reports.columns.frequency'), width: 12),
                    new ReportColumn(__('reports.columns.direction'), width: 16),
                    new ReportColumn(__('reports.columns.yellow'), ColumnType::Decimal, 11),
                    new ReportColumn(__('reports.columns.red'), ColumnType::Decimal, 11),
                    new ReportColumn(__('reports.columns.latest_value'), ColumnType::Decimal, 12),
                    new ReportColumn(__('reports.columns.period'), width: 14),
                    new ReportColumn(__('reports.columns.status'), width: 14),
                    new ReportColumn(__('kri.fields.responsible'), width: 20),
                ],
                rows: $rows,
            ),
            new ReportSection(
                title: __('reports.kri.trend', ['count' => $trendPeriods]),
                columns: [
                    new ReportColumn(__('reports.columns.code'), width: 10),
                    new ReportColumn(__('reports.columns.risk_code'), width: 16),
                    new ReportColumn(__('reports.columns.period'), width: 16),
                    new ReportColumn(__('reports.columns.value'), ColumnType::Decimal, 12),
                    new ReportColumn(__('reports.columns.status'), width: 14),
                ],
                rows: $trend,
            ),
        ];

        $sections[] = ApprovalRecords::section(['risk_kri' => array_values($riskKris->pluck('id')->all())]);

        return new ReportDocument(ReportType::Kri, ReportType::Kri->label(), ReportMeta::for(ReportType::Kri, $user, $filters), $sections);
    }
}
