<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskLevel;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Data\DashboardData;
use App\Domain\Reports\Data\DashboardFilters;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

// FR-RP-01..04: hanya data yang sudah disetujui, dibatasi unit kerja pengguna (FR-UM-06).
class BuildDashboardAction
{
    public const int TOP_RISKS = 10;

    public const int RED_KRIS = 10;

    public const int TREND_MONTHS = 12;

    public function execute(User $user, DashboardFilters $filters): DashboardData
    {
        $period = $filters->periodId !== null ? RiskPeriod::find($filters->periodId) : null;
        $unitIds = $filters->unitId !== null ? OrgUnit::withDescendantIds([$filters->unitId]) : null;
        $categoryIds = $filters->categoryId !== null
            ? RiskCategory::query()->whereKey($filters->categoryId)->orWhere('parent_id', $filters->categoryId)->pluck('id')->all()
            : null;

        $riskScope = fn (Builder $risk) => $this->scopeRisks($risk, $user, $unitIds, $categoryIds, $filters->processAreaId);

        $assessments = $this->assessments($period, $riskScope);
        $matrix = self::displayMatrix($assessments);
        // Besaran dari matriks berbeda tidak sebanding, jadi peta, level, peringkat, dan appetite hanya memakai satu matriks.
        $comparable = $assessments->filter(fn (RiskAssessment $assessment): bool => $assessment->risk_matrix_id === $matrix?->id)->values();
        $riskKris = $this->riskKris($riskScope);

        return new DashboardData(
            period: $period,
            matrix: $matrix,
            assessedCount: $assessments->count(),
            aboveAppetiteCount: $comparable->filter(fn (RiskAssessment $assessment): bool => $assessment->exceedsAppetite())->count(),
            otherMatrixCount: $assessments->count() - $comparable->count(),
            inherentCells: $this->cells($comparable, ScoreType::Inherent),
            residualCells: $this->cells($comparable, ScoreType::Residual),
            targetCells: $this->cells($comparable, ScoreType::Target),
            levels: $this->levels($comparable, $matrix),
            categories: $this->categories($assessments, $matrix),
            processAreas: $this->processAreas($assessments, $matrix),
            topRisks: $this->topRisks($comparable),
            mitigationByUnit: $this->mitigationByUnit($riskScope),
            kriCounts: $this->kriCounts($riskKris),
            redKris: $riskKris
                ->filter(fn (RiskKri $riskKri): bool => $riskKri->latestValue?->status === KriStatus::Red)
                ->sortByDesc(fn (RiskKri $riskKri): string => (string) $riskKri->latestValue?->period_start->toDateString())
                ->take(self::RED_KRIS)
                ->values(),
            kriTrend: $this->kriTrend($riskKris),
            lossTrend: $this->lossTrend($user, $unitIds, $categoryIds, $filters->processAreaId),
        );
    }

    // Periode terbaru yang punya penilaian disetujui dalam cakupan pengguna; bila belum ada, periode terbaru.
    public static function defaultPeriodId(User $user): ?int
    {
        $assessed = RiskAssessment::query()
            ->join('risk_periods', 'risk_periods.id', '=', 'risk_assessments.risk_period_id')
            ->where('risk_assessments.status', AssessmentStatus::Approved)
            ->whereHas('risk', fn (Builder $risk) => $risk->visibleTo($user))
            ->orderByDesc('risk_periods.start_date')
            ->value('risk_assessments.risk_period_id');

        return $assessed !== null ? (int) $assessed : RiskPeriod::query()->orderByDesc('start_date')->value('id');
    }

    /**
     * @param  Builder<Risk>  $risk
     * @param  list<int>|null  $unitIds
     * @param  list<int>|null  $categoryIds
     * @return Builder<Risk>
     */
    private function scopeRisks(Builder $risk, User $user, ?array $unitIds, ?array $categoryIds, ?int $processAreaId): Builder
    {
        return $risk->visibleTo($user)
            ->when($unitIds !== null, fn (Builder $query) => $query->whereIn('org_unit_id', $unitIds))
            ->when($categoryIds !== null, fn (Builder $query) => $query->whereIn('risk_category_id', $categoryIds))
            ->when($processAreaId !== null, fn (Builder $query) => $query->where('process_area_id', $processAreaId));
    }

    /**
     * @return Collection<int, RiskAssessment>
     */
    private function assessments(?RiskPeriod $period, Closure $riskScope): Collection
    {
        if ($period === null) {
            return new Collection();
        }

        return RiskAssessment::query()
            ->where('status', AssessmentStatus::Approved)
            ->where('risk_period_id', $period->id)
            ->whereHas('risk', $riskScope)
            ->with(['risk.orgUnit', 'risk.category.parent', 'risk.processArea', 'scores'])
            ->get();
    }

    /**
     * Matriks aktif, kecuali seluruh penilaian periode itu memakai matriks lain (periode sebelum matriks diganti).
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     */
    public static function displayMatrix(Collection $assessments): ?RiskMatrix
    {
        $active = RiskMatrix::active();
        $counts = $assessments->countBy('risk_matrix_id');

        if ($counts->isEmpty() || ($active !== null && $counts->has($active->id))) {
            return $active;
        }

        return RiskMatrix::query()->with(['scales', 'levels', 'cells'])->find($counts->sortDesc()->keys()->first());
    }

    /**
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return array<string, int>
     */
    private function cells(Collection $assessments, ScoreType $type): array
    {
        $cells = [];

        foreach ($assessments as $assessment) {
            $score = $assessment->score($type);
            if ($score !== null) {
                $key = $score->likelihood.':'.$score->impact;
                $cells[$key] = ($cells[$key] ?? 0) + 1;
            }
        }

        return $cells;
    }

    /**
     * Sebaran level residual; level matriks yang ditampilkan selalu tampil berurutan, termasuk yang kosong.
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return list<array{name: string, color: string, count: int}>
     */
    private function levels(Collection $assessments, ?RiskMatrix $matrix): array
    {
        $rows = [];

        foreach ($matrix === null ? [] : $matrix->levels as $level) {
            /** @var RiskLevel $level */
            $rows[$level->name] = ['name' => $level->name, 'color' => $level->color, 'count' => 0];
        }

        foreach ($assessments as $assessment) {
            $score = $assessment->score(ScoreType::Residual);
            if ($score === null) {
                continue;
            }

            $rows[$score->level_name] ??= ['name' => $score->level_name, 'color' => $score->level_color, 'count' => 0];
            $rows[$score->level_name]['count']++;
        }

        return array_values($rows);
    }

    /**
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return list<array{category: RiskCategory, count: int, above: int}>
     */
    private function categories(Collection $assessments, ?RiskMatrix $matrix): array
    {
        $rows = [];

        foreach ($assessments as $assessment) {
            $category = $assessment->risk->category->parent ?? $assessment->risk->category;
            $rows[$category->id] ??= ['category' => $category, 'count' => 0, 'above' => 0];
            $rows[$category->id]['count']++;
            $rows[$category->id]['above'] += $this->isAboveAppetite($assessment, $matrix) ? 1 : 0;
        }

        usort($rows, fn (array $a, array $b): int => [$b['count'], $a['category']->code] <=> [$a['count'], $b['category']->code]);

        return $rows;
    }

    /**
     * Risiko lama yang belum punya area proses dikumpulkan di baris tersendiri agar jumlahnya tetap cocok.
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return list<array{area: ?ProcessArea, count: int, above: int}>
     */
    private function processAreas(Collection $assessments, ?RiskMatrix $matrix): array
    {
        $rows = [];

        foreach ($assessments as $assessment) {
            $area = $assessment->risk->processArea;
            $key = $area->id ?? 0;
            $rows[$key] ??= ['area' => $area, 'count' => 0, 'above' => 0];
            $rows[$key]['count']++;
            $rows[$key]['above'] += $this->isAboveAppetite($assessment, $matrix) ? 1 : 0;
        }

        usort($rows, fn (array $a, array $b): int => [$b['count'], $a['area']->name ?? ''] <=> [$a['count'], $b['area']->name ?? '']);

        return $rows;
    }

    private function isAboveAppetite(RiskAssessment $assessment, ?RiskMatrix $matrix): bool
    {
        return $assessment->risk_matrix_id === $matrix?->id && $assessment->exceedsAppetite();
    }

    /**
     * Residual tertinggi; bila sama, yang melebihi appetite lalu inheren tertinggi didahulukan.
     *
     * @param  Collection<int, RiskAssessment>  $assessments
     * @return Collection<int, RiskAssessment>
     */
    private function topRisks(Collection $assessments): Collection
    {
        return $assessments->sort(self::compareRank(...))->take(self::TOP_RISKS)->values();
    }

    // Dipakai juga oleh laporan Tim MR agar urutan sepuluh risiko teratas sama dengan dashboard.
    public static function compareRank(RiskAssessment $a, RiskAssessment $b): int
    {
        $key = fn (RiskAssessment $assessment): array => [
            $assessment->score(ScoreType::Residual)->score ?? 0,
            $assessment->exceedsAppetite() ? 1 : 0,
            $assessment->score(ScoreType::Inherent)->score ?? 0,
        ];

        return ($key($b) <=> $key($a)) ?: strcmp($a->risk->code, $b->risk->code);
    }

    /**
     * FR-RP-03: rencana aksi disetujui yang belum selesai, dikelompokkan per unit risiko.
     *
     * @return list<array{unit: OrgUnit, on_track: int, at_risk: int, overdue: int}>
     */
    private function mitigationByUnit(Closure $riskScope): array
    {
        $treatments = RiskTreatment::query()
            ->where('status', TreatmentStatus::Approved)
            ->where('response', '!=', TreatmentResponse::Accept)
            ->whereNotNull('due_date')
            ->whereNull('completed_at')
            ->whereHas('risk', $riskScope)
            ->with('risk.orgUnit')
            ->get();

        $today = RiskTreatment::today();
        $rows = [];

        foreach ($treatments as $treatment) {
            $unit = $treatment->risk->orgUnit;
            $rows[$unit->id] ??= ['unit' => $unit, 'on_track' => 0, 'at_risk' => 0, 'overdue' => 0];

            match ($treatment->progressStatus($today)) {
                TreatmentProgressStatus::Overdue => $rows[$unit->id]['overdue']++,
                TreatmentProgressStatus::AtRisk => $rows[$unit->id]['at_risk']++,
                TreatmentProgressStatus::OnTrack => $rows[$unit->id]['on_track']++,
                default => null,
            };
        }

        usort($rows, fn (array $a, array $b): int => [$b['overdue'], $b['at_risk'], $a['unit']->name] <=> [$a['overdue'], $a['at_risk'], $b['unit']->name]);

        return $rows;
    }

    /**
     * @return Collection<int, RiskKri>
     */
    private function riskKris(Closure $riskScope): Collection
    {
        return RiskKri::query()
            ->where('status', RiskKriStatus::Approved)
            ->whereHas('risk', $riskScope)
            ->with(['latestValue', 'kri', 'risk'])
            ->get();
    }

    /**
     * @param  Collection<int, RiskKri>  $riskKris
     * @return array{green: int, yellow: int, red: int, no_threshold: int, no_value: int}
     */
    private function kriCounts(Collection $riskKris): array
    {
        $counts = ['green' => 0, 'yellow' => 0, 'red' => 0, 'no_threshold' => 0, 'no_value' => 0];

        foreach ($riskKris as $riskKri) {
            $counts[$riskKri->latestValue?->status->value ?? 'no_value']++;
        }

        return $counts;
    }

    /**
     * FR-RP-04: jumlah KRI per warna tiap bulan. Nilai triwulanan dan tahunan berlaku untuk semua bulan di dalam periodenya.
     *
     * @param  Collection<int, RiskKri>  $riskKris
     * @return list<array{month: \Carbon\CarbonImmutable, green: int, yellow: int, red: int, no_threshold: int}>
     */
    private function kriTrend(Collection $riskKris): array
    {
        $first = RiskKri::today()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);
        $values = KriValue::query()
            ->whereIn('risk_kri_id', $riskKris->modelKeys())
            ->where('period_start', '>=', $first->startOfYear()->toDateString())
            ->orderBy('period_start')
            ->get(['risk_kri_id', 'period_start', 'status'])
            ->groupBy('risk_kri_id');

        $rows = [];
        for ($i = 0; $i < self::TREND_MONTHS; $i++) {
            $month = $first->addMonths($i);
            $row = ['month' => $month, 'green' => 0, 'yellow' => 0, 'red' => 0, 'no_threshold' => 0];

            foreach ($riskKris as $riskKri) {
                $from = $riskKri->kri->frequency->periodStart($month)->toDateString();
                $to = $month->endOfMonth()->toDateString();
                $value = $values->get($riskKri->id)?->last(fn (KriValue $value): bool => $value->period_start->toDateString() >= $from && $value->period_start->toDateString() <= $to);

                if ($value !== null) {
                    $row[$value->status->value]++;
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * FR-RP-04: insiden terverifikasi per bulan kejadian, 12 bulan terakhir termasuk bulan berjalan.
     *
     * @param  list<int>|null  $unitIds
     * @param  list<int>|null  $categoryIds
     * @return list<array{month: \Carbon\CarbonImmutable, count: int, net_loss: string}>
     */
    private function lossTrend(User $user, ?array $unitIds, ?array $categoryIds, ?int $processAreaId): array
    {
        $first = Incident::today()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);
        $buckets = [];

        for ($i = 0; $i < self::TREND_MONTHS; $i++) {
            $month = $first->addMonths($i);
            $buckets[$month->format('Y-m')] = ['month' => $month, 'count' => 0, 'cents' => 0];
        }

        $incidents = Incident::query()
            ->visibleTo($user)
            ->whereIn('status', [IncidentStatus::Approved, IncidentStatus::Closed])
            ->where('occurred_at', '>=', $first->toDateString())
            ->when($unitIds !== null, fn (Builder $query) => $query->whereIn('org_unit_id', $unitIds))
            ->when($categoryIds !== null, fn (Builder $query) => $query->whereIn('risk_category_id', $categoryIds))
            ->when($processAreaId !== null, fn (Builder $query) => $query->whereHas('risk', fn (Builder $risk) => $risk->where('process_area_id', $processAreaId)))
            ->get(['occurred_at', 'net_loss']);

        foreach ($incidents as $incident) {
            $key = $incident->occurred_at->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['count']++;
            $buckets[$key]['cents'] += IncidentData::cents($incident->net_loss);
        }

        return array_values(array_map(fn (array $bucket): array => [
            'month' => $bucket['month'],
            'count' => $bucket['count'],
            'net_loss' => IncidentData::fromCents($bucket['cents']),
        ], $buckets));
    }
}
