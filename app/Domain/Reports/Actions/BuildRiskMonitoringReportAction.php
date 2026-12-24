<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\LevelComparison;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Reports\Support\ReportScope;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

// Formulir D.5 Buku Pedoman (sepadan Lampiran 5.a dan 5.b BPKP): pemantauan triwulan, semester, dan tahunan.
class BuildRiskMonitoringReportAction
{
    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $today = RiskTreatment::today();
        $from = $filters->from ?? $today->startOfYear();
        $to = $filters->to ?? $today;

        $plans = fn (Builder|HasMany $query) => $query
            ->where('status', TreatmentStatus::Approved)
            ->whereIn('response', TreatmentResponse::actionPlanCases())
            ->where(fn (Builder $start) => $start->whereNull('start_date')->orWhereDate('start_date', '<=', $to->toDateString()))
            ->where(fn (Builder $end) => $end->whereNull('completed_at')->orWhereDate('completed_at', '>=', $from->toDateString()));
        $upToRange = fn (Builder $period) => $period->whereDate('start_date', '<=', $to->toDateString());
        $inRange = fn (Builder $period) => $upToRange($period)->whereDate('end_date', '>=', $from->toDateString());

        $risks = ReportScope::risks(Risk::query(), $user, $filters)
            ->where(fn (Builder $query) => $query
                ->whereHas('treatments', $plans)
                ->orWhereHas('assessments', fn (Builder $assessment) => $assessment->where('status', AssessmentStatus::Approved)->whereHas('period', $inRange)))
            ->with([
                'treatments' => fn (HasMany $query) => $plans($query)->orderBy('due_date')->orderBy('id'),
                'treatments.pic',
                'treatments.progressUpdates' => fn (HasMany $query) => $query
                    ->where('status', TreatmentStatus::Approved)
                    ->where('created_at', '<', $this->endOfDay($to)),
                'assessments' => fn (HasMany $query) => $query
                    ->where('status', AssessmentStatus::Approved)
                    ->whereHas('period', $upToRange)
                    ->with(['period', 'matrix', 'scores']),
            ])
            ->orderBy('code')
            ->get();

        $rows = [];
        $matrices = [];
        $documents = ['risk_assessment' => [], 'risk_treatment' => [], 'treatment_progress_update' => []];

        foreach ($risks as $risk) {
            [$previous, $current] = $this->compare($risk->assessments->toBase(), $from);

            foreach (array_filter([$previous, $current]) as $assessment) {
                $matrices[$assessment->risk_matrix_id] = $assessment->matrix->name;
                $documents['risk_assessment'][] = $assessment->id;
            }

            // Pedoman D.5: tanpa pembanding ditulis "belum ada", bukan nol atau penilaian lain sebagai pengganti.
            $levels = [LevelComparison::level($previous) ?? __('reports.monitoring.no_previous'), LevelComparison::level($current), LevelComparison::direction($previous, $current)];

            if ($risk->treatments->isEmpty()) {
                $rows[] = [$risk->code, __('reports.monitoring.no_plan'), null, null, null, null, null, ...$levels, null, null];

                continue;
            }

            foreach ($risk->treatments as $treatment) {
                $rows[] = $this->planRow($risk, $treatment, $levels, $to, $today);
                $documents['risk_treatment'][] = $treatment->id;
                if ($treatment->progressUpdates->isNotEmpty()) {
                    $documents['treatment_progress_update'][] = $treatment->progressUpdates->last()->id;
                }
            }
        }

        $unapproved = RiskAssessment::query()
            ->where('status', '!=', AssessmentStatus::Approved)
            ->whereHas('period', $inRange)
            ->whereHas('risk', fn (Builder $risk) => ReportScope::risks($risk, $user, $filters))
            ->count();

        $note = __('reports.monitoring.note');
        if ($unapproved > 0) {
            $note .= ' '.trans_choice('reports.unapproved', $unapproved, ['count' => $unapproved]);
        }

        return new ReportDocument(
            ReportType::RiskMonitoring,
            ReportType::RiskMonitoring->label(),
            ReportMeta::for(ReportType::RiskMonitoring, $user, $filters, array_values($matrices)),
            [new ReportSection(
                title: __('reports.monitoring.section'),
                columns: [
                    new ReportColumn(__('reports.columns.risk_code'), width: 16),
                    new ReportColumn(__('treatments.fields.action_plan'), width: 36),
                    new ReportColumn(__('reports.columns.output'), width: 26),
                    new ReportColumn(__('reports.columns.plan_target'), width: 16),
                    new ReportColumn(__('reports.columns.realization'), width: 32),
                    new ReportColumn(__('reports.columns.schedule'), width: 24),
                    new ReportColumn(__('treatments.fields.pic'), width: 20),
                    new ReportColumn(__('reports.columns.previous_level'), width: 22),
                    new ReportColumn(__('reports.columns.current_level'), width: 22),
                    new ReportColumn(__('reports.columns.movement'), width: 14),
                    new ReportColumn(__('treatments.fields.obstacles'), width: 30),
                    new ReportColumn(__('treatments.fields.follow_up'), width: 30),
                ],
                rows: $rows,
                note: $note,
            ), ApprovalRecords::section($documents)],
        );
    }

    /**
     * Level sekarang adalah penilaian terakhir pada rentang laporan; level sebelumnya penilaian terakhir sebelum rentang itu,
     * yaitu akhir triwulan, semester, atau tahun sebelumnya.
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return array{0: ?RiskAssessment, 1: ?RiskAssessment}
     */
    private function compare(Collection $assessments, CarbonImmutable $from): array
    {
        $sorted = $assessments->sortBy(fn (RiskAssessment $assessment): string => $assessment->period->start_date->toDateString())->values();
        [$inside, $before] = $sorted->partition(fn (RiskAssessment $assessment): bool => $assessment->period->end_date->toDateString() >= $from->toDateString());

        return [$before->last(), $inside->last()];
    }

    /**
     * @param  array{0: ReportCell|string, 1: ?ReportCell, 2: ?string}  $levels
     * @return list<string|null|ReportCell>
     */
    private function planRow(Risk $risk, RiskTreatment $treatment, array $levels, CarbonImmutable $to, CarbonImmutable $today): array
    {
        /** @var ?TreatmentProgressUpdate $update */
        $update = $treatment->progressUpdates->last();
        // Untuk rentang yang sudah lewat, progres sesudah tanggal akhir laporan tidak ikut dihitung.
        $progress = $to->greaterThanOrEqualTo($today) ? $treatment->progress : ($update->progress ?? 0);

        return [
            $risk->code,
            $treatment->action_plan,
            $treatment->expected_output,
            $treatment->due_date !== null ? __('reports.monitoring.target', ['date' => $treatment->due_date->format('d/m/Y')]) : null,
            // Update lama belum memiliki isian realisasi, sehingga catatannya yang ditampilkan.
            implode("\n", array_filter([$progress.'%', $update->realization ?? $update?->note])),
            implode(' - ', array_filter([$treatment->start_date?->format('d/m/Y'), $treatment->due_date?->format('d/m/Y')])),
            $treatment->pic->name ?? null,
            ...$levels,
            $update?->obstacles,
            $update?->follow_up,
        ];
    }

    private function endOfDay(CarbonImmutable $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString(), (string) config('app.display_timezone'))->addDay()->utc();
    }
}
