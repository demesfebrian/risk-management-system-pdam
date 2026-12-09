<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\Reports\Data\DashboardData;
use App\Domain\Users\Models\User;

// Mengubah DashboardData menjadi props JSON untuk halaman React, termasuk tautan drill-down (FR-RP-06).
final class DashboardPresenter
{
    private const array PROGRESS = ['on_track', 'at_risk', 'overdue'];

    private const array KRI_TONES = ['red' => 'danger', 'yellow' => 'warning', 'green' => 'success', 'no_threshold' => 'neutral', 'no_value' => 'neutral'];

    /** @var array<string, string> */
    private array $unitParam;

    public function __construct(private readonly User $user, string $unit)
    {
        $this->unitParam = $unit !== '' ? ['unit' => $unit] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function present(DashboardData $data): array
    {
        $canSeeIncidents = $this->user->can('viewAny', Incident::class);

        return [
            'periodName' => $data->period?->name,
            'assessedCount' => $data->assessedCount,
            'otherMatrixCount' => $data->otherMatrixCount,
            'tiles' => [
                ['label' => __('dashboard.tiles.assessed'), 'value' => (string) $data->assessedCount, 'note' => $data->period?->name, 'href' => null],
                ['label' => __('dashboard.tiles.above_appetite'), 'value' => (string) $data->aboveAppetiteCount, 'note' => __('dashboard.tiles.above_appetite_note'), 'href' => null],
                ['label' => __('dashboard.tiles.overdue'), 'value' => (string) $data->overdueCount(), 'note' => __('dashboard.tiles.overdue_note'), 'href' => route('treatments.index', ['monitoring' => 'overdue', ...$this->unitParam])],
                ['label' => __('dashboard.tiles.red_kri'), 'value' => (string) $data->kriCounts['red'], 'note' => __('dashboard.tiles.red_kri_note'), 'href' => route('kri.index', ['signal' => 'red', 'status' => 'approved', ...$this->unitParam])],
                ['label' => __('dashboard.tiles.net_loss'), 'value' => Rupiah::format($data->trendNetLoss()), 'note' => __('dashboard.tiles.net_loss_note'), 'href' => $canSeeIncidents ? route('incidents.index', $this->unitParam) : null],
            ],
            'matrix' => $data->matrix !== null ? Present::matrix($data->matrix) : null,
            'inherentCells' => (object) $data->inherentCells,
            'residualCells' => (object) $data->residualCells,
            'levels' => $data->levels,
            'categories' => array_map(fn (array $row): array => [
                'name' => $row['category']->name,
                'count' => $row['count'],
                'above' => $row['above'],
                'aboveNote' => trans_choice('dashboard.categories.above_note', $row['above'], ['count' => $row['above']]),
                'href' => route('risks.index', ['category' => $row['category']->id, 'status' => 'approved', ...$this->unitParam]),
            ], $data->categories),
            'topRisks' => $data->topRisks->map(fn (RiskAssessment $assessment): array => [
                'id' => $assessment->id,
                'code' => $assessment->risk->code,
                'title' => $assessment->risk->title,
                'unit' => $assessment->risk->orgUnit->name,
                'href' => route('risks.show', $assessment->risk),
                'aboveAppetite' => $assessment->exceedsAppetite(),
                'inherent' => Present::score($assessment->score(ScoreType::Inherent)),
                'residual' => Present::score($assessment->score(ScoreType::Residual)),
            ])->values()->all(),
            'progressLabels' => array_combine(self::PROGRESS, array_map(fn (string $status): string => __('treatments.progress_status.'.$status), self::PROGRESS)),
            'mitigation' => array_map(fn (array $row): array => [
                'unitId' => $row['unit']->id,
                'unit' => $row['unit']->name,
                'counts' => array_combine(self::PROGRESS, array_map(fn (string $status): array => [
                    'count' => $row[$status],
                    'href' => route('treatments.index', ['unit' => $row['unit']->id, 'monitoring' => $status]),
                    'label' => __('dashboard.mitigation.link', ['count' => $row[$status], 'status' => __('treatments.progress_status.'.$status), 'unit' => $row['unit']->name]),
                ], self::PROGRESS)),
            ], $data->mitigationByUnit),
            'kriCounts' => array_map(fn (string $status): array => [
                'status' => $status,
                'label' => __('dashboard.kri.status.'.$status),
                'count' => $data->kriCounts[$status],
                'tone' => self::KRI_TONES[$status],
                'href' => $status !== 'no_value' && $data->kriCounts[$status] > 0
                    ? route('kri.index', ['signal' => $status, 'status' => 'approved', ...$this->unitParam])
                    : null,
            ], array_keys(self::KRI_TONES)),
            'redKris' => $data->redKris->map(fn (RiskKri $riskKri): array => [
                'id' => $riskKri->id,
                'name' => $riskKri->kri->name,
                'riskCode' => $riskKri->risk->code,
                'value' => KriNumber::format($riskKri->latestValue?->value).' '.$riskKri->kri->unit,
                'period' => $riskKri->latestValue !== null ? $riskKri->kri->frequency->periodLabel($riskKri->latestValue->period_start) : null,
                'href' => route('kri.show', $riskKri),
            ])->values()->all(),
            'kriNameLabel' => __('kri.fields.name'),
            'lossTrend' => $canSeeIncidents ? array_map(fn (array $row): array => [
                'month' => $row['month']->locale(app()->getLocale())->translatedFormat('M y'),
                'monthLong' => $row['month']->locale(app()->getLocale())->translatedFormat('F Y'),
                'count' => $row['count'],
                'countNote' => trans_choice('dashboard.loss.count_note', $row['count'], ['count' => $row['count']]),
                'netLoss' => (float) $row['net_loss'],
                'netLossLabel' => Rupiah::format($row['net_loss']),
            ], $data->lossTrend) : null,
            'labels' => [
                'code' => __('risks.fields.code'),
                'title' => __('risks.fields.title'),
                'unit' => __('risks.fields.unit'),
                'category' => __('risks.fields.category'),
                'likelihood' => __('master-data.matrix.axis.likelihood'),
                'impact' => __('master-data.matrix.axis.impact'),
            ],
        ];
    }
}
