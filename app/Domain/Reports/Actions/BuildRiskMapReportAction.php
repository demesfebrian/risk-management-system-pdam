<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Models\RiskAssessmentScore;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskMatrixScale;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Reports\Support\ReportScope;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

// Formulir D.10 Buku Pedoman: peta inheren, residual, dan target yang memuat kode risiko di tiap sel, per unit atau perusahaan.
class BuildRiskMapReportAction
{
    // Sel yang memuat lebih banyak kode dari ini hanya menampilkan jumlahnya; kodenya dicantumkan di bawah peta.
    public const int CODES_PER_CELL = 12;

    // Baris tabel PDF tidak dapat dipotong antarhalaman, jadi daftar kode yang panjang dibagi ke beberapa baris.
    private const int CODES_PER_ROW = 60;

    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $period = RiskPeriod::findOrFail($filters->periodId);
        $query = RiskAssessment::query()
            ->where('risk_period_id', $period->id)
            ->whereHas('risk', fn (Builder $risk) => ReportScope::risks($risk, $user, $filters));

        $unapproved = (clone $query)->where('status', '!=', AssessmentStatus::Approved)->count();
        $assessments = $query
            ->where('status', AssessmentStatus::Approved)
            ->with(['risk.orgUnit', 'scores', 'matrix.scales', 'matrix.levels', 'matrix.cells'])
            ->get()
            ->sortBy(fn (RiskAssessment $assessment): string => $assessment->risk->code)
            ->values()
            ->toBase();

        $matrices = [];
        $sections = [];

        foreach ($assessments->groupBy('risk_matrix_id') as $group) {
            /** @var Collection<int, RiskAssessment> $group */
            $matrix = $group->firstOrFail()->matrix;
            $matrices[] = $matrix->name;
            array_push($sections, ...self::maps($matrix, $group, [ScoreType::Inherent, ScoreType::Residual, ScoreType::Target]));
        }

        $sections[] = $this->list($assessments, $unapproved);

        return new ReportDocument(
            ReportType::RiskMap,
            ReportType::RiskMap->label(),
            ReportMeta::for(ReportType::RiskMap, $user, $filters, $matrices),
            $sections,
            $filters->unitId !== null
                ? [__('reports.signatures.prepared_officer'), __('reports.signatures.approved_owner')]
                : [__('reports.signatures.prepared_team'), __('reports.signatures.received_director')],
        );
    }

    /**
     * Peta tiap jenis besaran, masing-masing diikuti daftar kode bila ada sel yang terlalu padat.
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     * @param  list<ScoreType>  $types
     * @return list<ReportSection>
     */
    public static function maps(RiskMatrix $matrix, Collection $assessments, array $types, string $prefix = '', bool $attachment = false): array
    {
        $sections = [];
        foreach ($types as $type) {
            array_push($sections, ...self::map($matrix, $assessments, $type, $prefix, $attachment));
        }

        return $sections;
    }

    /**
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return list<ReportSection>
     */
    private static function map(RiskMatrix $matrix, Collection $assessments, ScoreType $type, string $prefix, bool $attachment): array
    {
        $codes = [];
        $missing = 0;

        foreach ($assessments as $assessment) {
            $score = $assessment->score($type);
            if ($score === null) {
                $missing++;

                continue;
            }

            $codes[$score->likelihood.':'.$score->impact][] = $assessment->risk->code;
        }

        $impacts = $matrix->scalesFor(MatrixAxis::Impact);
        $columns = [new ReportColumn(__('master-data.matrix.axis.likelihood').' \\ '.__('master-data.matrix.axis.impact'), width: 22)];
        foreach ($impacts as $impact) {
            /** @var RiskMatrixScale $impact */
            $columns[] = new ReportColumn($impact->value.' '.$impact->label, width: 30);
        }

        $rows = [];
        $crowded = [];
        foreach ($matrix->scalesFor(MatrixAxis::Likelihood)->sortByDesc('value') as $likelihood) {
            /** @var RiskMatrixScale $likelihood */
            $row = [$likelihood->value.' '.$likelihood->label];

            foreach ($impacts as $impact) {
                /** @var RiskMatrixScale $impact */
                $magnitude = $matrix->scoreFor($likelihood->value, $impact->value) ?? 0;
                $inCell = $codes[$likelihood->value.':'.$impact->value] ?? [];
                foreach (count($inCell) > self::CODES_PER_CELL ? array_chunk($inCell, self::CODES_PER_ROW) : [] as $chunk) {
                    $crowded[] = [$likelihood->value.' / '.$impact->value, $magnitude, count($inCell), implode(', ', $chunk)];
                }
                $row[] = new ReportCell(
                    self::cellText($magnitude, $inCell),
                    $matrix->levelForScore($magnitude)->color ?? '#EAEAEA',
                );
            }

            $rows[] = $row;
        }

        $note = __('reports.map.note', ['name' => $matrix->name]);
        if ($missing > 0) {
            $note .= ' '.trans_choice('reports.map.missing_target', $missing, ['count' => $missing]);
        }

        $title = $prefix.__('reports.map.'.$type->value);
        $sections = [new ReportSection($title, $columns, $rows, note: $note, attachment: $attachment, keep: true)];

        if ($crowded !== []) {
            $sections[] = new ReportSection(
                title: __('reports.map.crowded', ['map' => $title]),
                columns: [
                    new ReportColumn(__('reports.map.position'), width: 14),
                    new ReportColumn(__('reports.map.magnitude'), ColumnType::Integer, 12),
                    new ReportColumn(__('reports.columns.count'), ColumnType::Integer, 10),
                    new ReportColumn(__('reports.columns.risk_code'), width: 110),
                ],
                rows: $crowded,
                attachment: $attachment,
            );
        }

        return $sections;
    }

    /**
     * @param  list<string>  $codes
     */
    private static function cellText(int $magnitude, array $codes): string
    {
        return match (true) {
            $codes === [] => (string) $magnitude,
            count($codes) > self::CODES_PER_CELL => $magnitude."\n".trans_choice('reports.map.total', count($codes), ['count' => count($codes)]),
            default => $magnitude."\n".implode(', ', $codes),
        };
    }

    /**
     * @param  Collection<int, RiskAssessment>  $assessments
     */
    private function list(Collection $assessments, int $unapproved): ReportSection
    {
        $position = fn (?RiskAssessmentScore $score): ?string => $score !== null ? $score->likelihood.' / '.$score->impact : null;

        return new ReportSection(
            title: __('reports.map.list'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 16),
                new ReportColumn(__('reports.columns.risk'), width: 40),
                new ReportColumn(__('risks.fields.unit'), width: 22),
                new ReportColumn(__('reports.columns.inherent_position'), width: 12),
                new ReportColumn(__('reports.columns.inherent'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.inherent_level'), width: 14),
                new ReportColumn(__('reports.columns.residual_position'), width: 12),
                new ReportColumn(__('reports.columns.residual'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.residual_level'), width: 14),
                new ReportColumn(__('reports.columns.target_position'), width: 12),
                new ReportColumn(__('reports.columns.target'), ColumnType::Integer, 10),
                new ReportColumn(__('reports.columns.target_level'), width: 14),
                new ReportColumn(__('reports.fields.matrix'), width: 18),
            ],
            rows: $assessments->map(function (RiskAssessment $assessment) use ($position): array {
                $inherent = $assessment->score(ScoreType::Inherent);
                $residual = $assessment->score(ScoreType::Residual);
                $target = $assessment->score(ScoreType::Target);

                return [
                    $assessment->risk->code,
                    $assessment->risk->title,
                    $assessment->risk->orgUnit->name,
                    $position($inherent),
                    $inherent?->score,
                    BuildRiskRegisterReportAction::level($inherent),
                    $position($residual),
                    $residual?->score,
                    BuildRiskRegisterReportAction::level($residual),
                    $position($target),
                    $target?->score,
                    BuildRiskRegisterReportAction::level($target),
                    $assessment->matrix->name,
                ];
            })->values()->all(),
            note: $unapproved > 0 ? trans_choice('reports.unapproved', $unapproved, ['count' => $unapproved]) : null,
        );
    }
}
