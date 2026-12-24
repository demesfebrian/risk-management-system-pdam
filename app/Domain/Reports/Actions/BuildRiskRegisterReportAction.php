<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessmentScore;
use App\Domain\Assessments\Models\RiskControl;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Reports\Support\ReportScope;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

// FR-RP-05: risiko yang disetujui beserta skor penilaian yang disetujui pada periode terpilih.
class BuildRiskRegisterReportAction
{
    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $period = RiskPeriod::findOrFail($filters->periodId);
        $rows = [];
        $matrices = [];
        $documents = ['risk' => [], 'risk_assessment' => []];

        ReportScope::risks(Risk::query(), $user, $filters)
            ->where('status', RiskStatus::Approved)
            ->with([
                'orgUnit',
                'category.parent',
                'processArea',
                'owner',
                'causes',
                'impacts',
                'assessments' => fn (HasMany $query) => $query
                    ->where('risk_period_id', $period->id)
                    ->where('status', AssessmentStatus::Approved)
                    ->with(['scores', 'matrix', 'controls']),
            ])
            ->orderBy('code')
            ->lazy(200)
            ->each(function (Risk $risk) use (&$rows, &$matrices, &$documents): void {
                $assessment = $risk->assessments->first();
                $documents['risk'][] = $risk->id;
                $inherent = $assessment?->score(ScoreType::Inherent);
                $residual = $assessment?->score(ScoreType::Residual);
                $appetite = $risk->category->effectiveAppetite();
                $parent = $risk->category->parent;
                if ($assessment !== null) {
                    $matrices[$assessment->risk_matrix_id] = $assessment->matrix->name;
                    $documents['risk_assessment'][] = $assessment->id;
                }

                $rows[] = [
                    count($rows) + 1,
                    $risk->code,
                    $risk->title,
                    $risk->orgUnit->name,
                    ($parent ?? $risk->category)->name,
                    $parent !== null ? $risk->category->name : null,
                    $risk->owner->name,
                    $risk->identified_at,
                    $inherent?->score,
                    self::level($inherent),
                    $residual?->score,
                    self::level($residual),
                    $appetite,
                    match (true) {
                        $residual === null || $appetite === null => null,
                        $residual->score > $appetite => __('reports.yes'),
                        default => __('reports.no'),
                    },
                    $risk->processArea?->name,
                    $assessment?->matrix->name,
                    $risk->causes->map(fn (RiskCause $cause): string => $cause->description.' ('.($cause->controllability ?? '-').')')->implode("\n"),
                    $risk->impacts->pluck('description')->implode("\n"),
                    $assessment?->controls->map(fn (RiskControl $control): string => ($control->design->value ?? '-').': '.$control->name)->implode("\n"),
                ];
            });

        $section = new ReportSection(
            title: __('reports.register.section'),
            columns: [
                new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                new ReportColumn(__('risks.fields.code'), width: 16),
                new ReportColumn(__('risks.fields.title'), width: 40),
                new ReportColumn(__('risks.fields.unit'), width: 22),
                new ReportColumn(__('risks.fields.category'), width: 20),
                new ReportColumn(__('risks.export.subcategory'), width: 22),
                new ReportColumn(__('risks.fields.owner'), width: 20),
                new ReportColumn(__('risks.fields.identified_at'), ColumnType::Date, 13),
                new ReportColumn(__('reports.columns.inherent'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.inherent_level'), width: 14),
                new ReportColumn(__('reports.columns.residual'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.residual_level'), width: 14),
                new ReportColumn(__('reports.columns.appetite'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.above_appetite'), width: 12),
                new ReportColumn(__('risks.fields.process_area'), width: 18),
                new ReportColumn(__('reports.fields.matrix'), width: 18),
                new ReportColumn(__('reports.columns.causes'), width: 40),
                new ReportColumn(__('risks.fields.impacts'), width: 40),
                new ReportColumn(__('reports.columns.control_design'), width: 40),
            ],
            rows: $rows,
            note: __('reports.register.note'),
        );

        return new ReportDocument(ReportType::RiskRegister, ReportType::RiskRegister->label(), ReportMeta::for(ReportType::RiskRegister, $user, $filters, array_values($matrices)), [$section, ApprovalRecords::section($documents)]);
    }

    public static function level(?RiskAssessmentScore $score): ?ReportCell
    {
        return $score !== null ? new ReportCell($score->level_name, $score->level_color) : null;
    }
}
