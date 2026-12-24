<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskMatrixScale;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Users\Models\User;

// FR-RP-05: profil risiko memakai perhitungan yang sama dengan dashboard (FR-RP-01..04) agar angkanya konsisten.
class BuildRiskProfileReportAction
{
    public function __construct(private readonly BuildDashboardAction $buildDashboard)
    {
    }

    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $data = $this->buildDashboard->execute($user, $filters->toDashboardFilters());
        $sections = [];

        $sections[] = new ReportSection(
            title: __('reports.profile.summary'),
            columns: [new ReportColumn(__('reports.columns.indicator'), width: 40), new ReportColumn(__('reports.columns.value'), width: 24)],
            rows: [
                [__('dashboard.tiles.assessed'), (string) $data->assessedCount],
                [__('dashboard.tiles.above_appetite'), (string) $data->aboveAppetiteCount],
                [__('dashboard.tiles.overdue'), (string) $data->overdueCount()],
                [__('dashboard.tiles.red_kri'), (string) $data->kriCounts['red']],
                [__('dashboard.tiles.net_loss').' ('.__('dashboard.tiles.net_loss_note').')', Rupiah::format($data->trendNetLoss())],
            ],
            note: $data->otherMatrixCount > 0 ? trans_choice('dashboard.heat_map.other_matrix', $data->otherMatrixCount, ['count' => $data->otherMatrixCount]) : null,
        );

        if ($data->matrix !== null) {
            $sections[] = $this->heatMap(__('reports.profile.heat_map', ['type' => __('dashboard.heat_map.inherent')]), $data->matrix, $data->inherentCells);
            $sections[] = $this->heatMap(__('reports.profile.heat_map', ['type' => __('dashboard.heat_map.residual')]), $data->matrix, $data->residualCells);
            $sections[] = $this->heatMap(__('reports.profile.heat_map', ['type' => __('dashboard.heat_map.target')]), $data->matrix, $data->targetCells);
        }

        $sections[] = new ReportSection(
            title: __('dashboard.levels.title'),
            columns: [new ReportColumn(__('dashboard.levels.level'), width: 20), new ReportColumn(__('dashboard.levels.series'), ColumnType::Integer, 14)],
            rows: array_map(fn (array $row): array => [new ReportCell($row['name'], $row['color']), $row['count']], $data->levels),
        );

        $sections[] = new ReportSection(
            title: __('dashboard.categories.title'),
            columns: [
                new ReportColumn(__('reports.columns.code'), width: 10),
                new ReportColumn(__('risks.fields.category'), width: 30),
                new ReportColumn(__('dashboard.categories.series'), ColumnType::Integer, 14),
                new ReportColumn(__('dashboard.categories.above'), ColumnType::Integer, 14),
            ],
            rows: array_map(fn (array $row): array => [$row['category']->code, $row['category']->name, $row['count'], $row['above']], $data->categories),
        );

        $sections[] = new ReportSection(
            title: __('dashboard.process_areas.title'),
            columns: [
                new ReportColumn(__('risks.fields.process_area'), width: 30),
                new ReportColumn(__('dashboard.categories.series'), ColumnType::Integer, 14),
                new ReportColumn(__('dashboard.categories.above'), ColumnType::Integer, 14),
            ],
            rows: array_map(fn (array $row): array => [$row['area']->name ?? __('dashboard.process_areas.unset'), $row['count'], $row['above']], $data->processAreas),
        );

        $sections[] = new ReportSection(
            title: __('dashboard.top.title'),
            columns: [
                new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                new ReportColumn(__('risks.fields.code'), width: 16),
                new ReportColumn(__('risks.fields.title'), width: 40),
                new ReportColumn(__('risks.fields.unit'), width: 22),
                new ReportColumn(__('reports.columns.inherent'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.inherent_level'), width: 14),
                new ReportColumn(__('reports.columns.residual'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.residual_level'), width: 14),
                new ReportColumn(__('reports.columns.above_appetite'), width: 12),
            ],
            rows: $data->topRisks->values()->map(fn (RiskAssessment $assessment, int $index): array => [
                $index + 1,
                $assessment->risk->code,
                $assessment->risk->title,
                $assessment->risk->orgUnit->name,
                $assessment->score(ScoreType::Inherent)?->score,
                BuildRiskRegisterReportAction::level($assessment->score(ScoreType::Inherent)),
                $assessment->score(ScoreType::Residual)?->score,
                BuildRiskRegisterReportAction::level($assessment->score(ScoreType::Residual)),
                $assessment->exceedsAppetite() ? __('reports.yes') : __('reports.no'),
            ])->all(),
        );

        $sections[] = new ReportSection(
            title: __('dashboard.mitigation.title'),
            columns: [
                new ReportColumn(__('risks.fields.unit'), width: 30),
                new ReportColumn(__('treatments.progress_status.on_track'), ColumnType::Integer, 12),
                new ReportColumn(__('treatments.progress_status.at_risk'), ColumnType::Integer, 12),
                new ReportColumn(__('treatments.progress_status.overdue'), ColumnType::Integer, 12),
            ],
            rows: array_map(fn (array $row): array => [$row['unit']->name, $row['on_track'], $row['at_risk'], $row['overdue']], $data->mitigationByUnit),
        );

        $sections[] = new ReportSection(
            title: __('dashboard.kri.title'),
            columns: [new ReportColumn(__('reports.columns.status'), width: 24), new ReportColumn(__('reports.columns.count'), ColumnType::Integer, 12)],
            rows: array_map(fn (string $status): array => [__('dashboard.kri.status.'.$status), $data->kriCounts[$status]], array_keys($data->kriCounts)),
        );

        return new ReportDocument(ReportType::RiskProfile, ReportType::RiskProfile->label(), ReportMeta::for(ReportType::RiskProfile, $user, $filters, $data->matrix !== null ? [$data->matrix->name] : []), $sections);
    }

    /**
     * Baris kemungkinan dari tertinggi ke terendah, seperti heat map di layar.
     *
     * @param  array<string, int>  $cells
     */
    private function heatMap(string $title, RiskMatrix $matrix, array $cells): ReportSection
    {
        $impacts = $matrix->scalesFor(MatrixAxis::Impact);
        $columns = [new ReportColumn(__('master-data.matrix.axis.likelihood').' \\ '.__('master-data.matrix.axis.impact'), width: 26)];

        foreach ($impacts as $impact) {
            /** @var RiskMatrixScale $impact */
            $columns[] = new ReportColumn($impact->value.' '.$impact->label, ColumnType::Integer, 12);
        }

        $rows = [];
        foreach ($matrix->scalesFor(MatrixAxis::Likelihood)->sortByDesc('value') as $likelihood) {
            /** @var RiskMatrixScale $likelihood */
            $row = [$likelihood->value.' '.$likelihood->label];

            foreach ($impacts as $impact) {
                /** @var RiskMatrixScale $impact */
                $level = $matrix->levelForScore($matrix->scoreFor($likelihood->value, $impact->value) ?? 0);
                $count = $cells[$likelihood->value.':'.$impact->value] ?? 0;
                $row[] = new ReportCell($count > 0 ? $count : null, $level->color ?? '#EAEAEA');
            }

            $rows[] = $row;
        }

        return new ReportSection($title, $columns, $rows, note: __('dashboard.heat_map.caption').' '.__('dashboard.heat_map.matrix', ['name' => $matrix->name]));
    }
}
