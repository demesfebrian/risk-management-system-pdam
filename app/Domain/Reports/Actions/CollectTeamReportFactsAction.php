<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Reports\Data\TeamReportFacts;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\TeamReportWindow;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// FR-RP-08: angka laporan Tim MR. Hanya data yang disetujui; selebihnya cukup dihitung jumlahnya.
class CollectTeamReportFactsAction
{
    private const array PENDING = ['draft', 'submitted', 'returned'];

    public function execute(TeamReport $report): TeamReportFacts
    {
        $window = new TeamReportWindow($report);
        $firstApproval = $this->approvalTimes('risk', 'min');

        $risks = Risk::query()
            ->where('status', RiskStatus::Approved)
            ->with('orgUnit')
            ->orderBy('code')
            ->get()
            ->filter(fn (Risk $risk): bool => ! $firstApproval->has($risk->id) || $firstApproval[$risk->id]->lessThan($window->endsBefore))
            ->keyBy('id')
            ->toBase();

        [$current, $previous, $assessedNow] = $this->assessments($report, $window, $risks);
        $matrix = BuildDashboardAction::displayMatrix(RiskAssessment::query()->getModel()->newCollection($current->values()->all()));
        $comparable = $current->filter(fn (RiskAssessment $assessment): bool => $assessment->risk_matrix_id === $matrix?->id)->sort(BuildDashboardAction::compareRank(...));

        [$mitigations, $completed] = $this->mitigations($window);
        [$breaches, $kriLateUnits] = $this->kris($window);
        $incidents = $this->incidents($window);

        return new TeamReportFacts(
            activeRisks: $risks->count(),
            matrix: $matrix,
            current: $current,
            comparable: $comparable,
            previous: $previous,
            assessedNow: $assessedNow,
            aboveAppetite: $comparable->filter(fn (RiskAssessment $assessment): bool => $assessment->exceedsAppetite()),
            mitigations: $mitigations,
            completedMitigations: $completed,
            breaches: $breaches,
            incidents: $incidents,
            netLoss: IncidentData::fromCents((int) $incidents->sum(fn (Incident $incident): int => IncidentData::cents($incident->net_loss))),
            newRisks: $risks->filter(fn (Risk $risk): bool => $firstApproval->has($risk->id) && $firstApproval[$risk->id]->greaterThanOrEqualTo($window->startsAt))->values(),
            acceptances: $this->acceptances($window),
            closedRisks: $this->closedRisks($window),
            lateUnits: $report->type === PeriodType::Monthly
                ? $kriLateUnits
                : $this->unitNames($risks->reject(fn (Risk $risk): bool => in_array($risk->id, $assessedNow, true))),
            unapproved: $this->unapproved($window),
        );
    }

    /**
     * @param  Collection<int, Risk>  $risks
     * @return array{0: Collection<int, RiskAssessment>, 1: array<int, ?RiskAssessment>, 2: list<int>}
     */
    private function assessments(TeamReport $report, TeamReportWindow $window, Collection $risks): array
    {
        $monthly = $report->type === PeriodType::Monthly;
        $approvedAt = $monthly ? $this->approvalTimes('risk_assessment', 'max') : new Collection();

        $groups = RiskAssessment::query()
            ->where('status', AssessmentStatus::Approved)
            ->whereIn('risk_id', $risks->keys())
            ->whereHas('period', fn (Builder $period) => $period->whereDate('start_date', '<=', $window->end->toDateString()))
            ->with(['risk.orgUnit', 'risk.category.parent', 'period', 'scores', 'matrix'])
            ->get()
            // Laporan bulanan tidak menunggu penilaian triwulan berjalan, jadi yang disetujui sesudah bulan itu belum dihitung.
            ->filter(fn (RiskAssessment $assessment): bool => ! $approvedAt->has($assessment->id) || $approvedAt[$assessment->id]->lessThan($window->endsBefore))
            ->sortBy(fn (RiskAssessment $assessment): string => $assessment->period->start_date->toDateString())
            ->groupBy('risk_id');

        $current = [];
        $previous = [];
        $assessedNow = [];

        foreach ($groups as $riskId => $group) {
            /** @var RiskAssessment $latest */
            $latest = $group->last();
            $current[$riskId] = $latest;

            if ($monthly) {
                $isNow = $approvedAt->has($latest->id) && $approvedAt[$latest->id]->greaterThanOrEqualTo($window->startsAt);
                $previous[$riskId] = $group->slice(0, -1)->last();
            } else {
                $isNow = $latest->period->end_date->toDateString() >= $window->start->toDateString();
                $previous[$riskId] = $group->last(fn (RiskAssessment $assessment): bool => $assessment->period->end_date->toDateString() < $window->start->toDateString());
            }

            if ($isNow) {
                $assessedNow[] = (int) $riskId;
            }
        }

        return [new Collection($current), $previous, $assessedNow];
    }

    /**
     * @return array{0: Collection<int, array{treatment: RiskTreatment, status: TreatmentProgressStatus}>, 1: int}
     */
    private function mitigations(TeamReportWindow $window): array
    {
        $rows = [];
        $completed = 0;
        $treatments = RiskTreatment::query()
            ->where('status', TreatmentStatus::Approved)
            ->where('response', '!=', TreatmentResponse::Accept)
            ->whereNotNull('due_date')
            ->where('created_at', '<', $window->endsBefore)
            ->with(['risk.orgUnit', 'pic'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        foreach ($treatments as $treatment) {
            $finished = $treatment->completed_at?->toDateString();

            if ($finished !== null && $finished <= $window->asOf->toDateString()) {
                $completed += $finished >= $window->start->toDateString() ? 1 : 0;

                continue;
            }

            // Yang selesai sesudah periode laporan masih berjalan pada tanggal laporan.
            $asOf = clone $treatment;
            $asOf->completed_at = null;
            $status = $asOf->progressStatus($window->asOf);
            if ($status !== null) {
                $rows[] = ['treatment' => $treatment, 'status' => $status];
            }
        }

        return [new Collection($rows), $completed];
    }

    /**
     * @return array{0: Collection<int, KriValue>, 1: list<string>}
     */
    private function kris(TeamReportWindow $window): array
    {
        $riskKris = RiskKri::query()
            ->where('status', RiskKriStatus::Approved)
            ->where('created_at', '<', $window->endsBefore)
            ->with(['kri', 'risk.orgUnit'])
            ->get();
        $values = KriValue::query()
            ->whereIn('risk_kri_id', $riskKris->modelKeys())
            ->where('period_start', '<=', $window->asOf->toDateString())
            ->orderBy('period_start')
            ->get()
            ->keyBy('risk_kri_id');

        $breaches = [];
        $late = [];
        foreach ($riskKris as $riskKri) {
            $value = $values->get($riskKri->id);

            if ($value !== null && $value->status->isBreach()) {
                $breaches[] = $value->setRelation('riskKri', $riskKri);
            }
            if ($riskKri->kri->frequency === KriFrequency::Monthly && ($value === null || $value->period_start->toDateString() < $window->start->toDateString())) {
                $late[] = $riskKri->risk;
            }
        }

        usort($breaches, fn (KriValue $a, KriValue $b): int => [$b->status->value === 'red', $a->riskKri->risk->code] <=> [$a->status->value === 'red', $b->riskKri->risk->code]);

        return [new Collection($breaches), $this->unitNames(new Collection($late))];
    }

    /**
     * @return Collection<int, Incident>
     */
    private function incidents(TeamReportWindow $window): Collection
    {
        return Incident::query()
            ->whereIn('status', [IncidentStatus::Approved, IncidentStatus::Closed])
            ->whereBetween('occurred_at', [$window->start->toDateString(), $window->end->toDateString()])
            ->with(['orgUnit', 'type', 'risk'])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    /**
     * @return Collection<int, RiskTreatment>
     */
    private function acceptances(TeamReportWindow $window): Collection
    {
        return RiskTreatment::query()
            ->where('response', TreatmentResponse::Accept)
            ->where('status', TreatmentStatus::Approved)
            ->whereHas('approvals', fn (Builder $approval) => $approval
                ->where('to_status', WorkflowState::Approved)
                ->where('created_at', '>=', $window->startsAt)
                ->where('created_at', '<', $window->endsBefore))
            ->with(['risk.orgUnit'])
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    // Tanggal penutupan risiko tidak disimpan di tabel risiko, tetapi selalu tercatat di audit trail.
    /**
     * @return Collection<int, Risk>
     */
    private function closedRisks(TeamReportWindow $window): Collection
    {
        $ids = AuditLog::query()
            ->where('auditable_type', Risk::auditAlias())
            ->where('event', AuditEvent::Updated)
            ->where('new_values->status', RiskStatus::Closed->value)
            ->where('created_at', '>=', $window->startsAt)
            ->where('created_at', '<', $window->endsBefore)
            ->pluck('auditable_id')
            ->unique();

        return Risk::query()->whereIn('id', $ids)->where('status', RiskStatus::Closed)->with('orgUnit')->orderBy('code')->get()->toBase();
    }

    /**
     * @return array<string, int>
     */
    private function unapproved(TeamReportWindow $window): array
    {
        return array_filter([
            'risk' => Risk::query()->whereIn('status', self::PENDING)->where('created_at', '<', $window->endsBefore)->count(),
            'risk_assessment' => RiskAssessment::query()
                ->whereIn('status', self::PENDING)
                ->whereHas('period', fn (Builder $period) => $period
                    ->whereDate('start_date', '<=', $window->end->toDateString())
                    ->whereDate('end_date', '>=', $window->start->toDateString()))
                ->count(),
            'risk_treatment' => RiskTreatment::query()->whereIn('status', self::PENDING)->where('created_at', '<', $window->endsBefore)->count(),
            'risk_kri' => RiskKri::query()->whereIn('status', self::PENDING)->where('created_at', '<', $window->endsBefore)->count(),
            'incident' => Incident::query()
                ->whereIn('status', self::PENDING)
                ->whereBetween('occurred_at', [$window->start->toDateString(), $window->end->toDateString()])
                ->count(),
        ]);
    }

    /**
     * @param  'min'|'max'  $which
     * @return Collection<int, Carbon>
     */
    private function approvalTimes(string $type, string $which): Collection
    {
        return Approval::query()
            ->where('approvable_type', $type)
            ->where('to_status', WorkflowState::Approved)
            ->orderBy('created_at', $which === 'min' ? 'desc' : 'asc')
            ->get(['approvable_id', 'created_at'])
            ->mapWithKeys(fn (Approval $approval): array => [$approval->approvable_id => $approval->created_at])
            ->toBase();
    }

    /**
     * @param  Collection<int, Risk>  $risks
     * @return list<string>
     */
    private function unitNames(Collection $risks): array
    {
        return array_values($risks->map(fn (Risk $risk): OrgUnit => $risk->orgUnit)->unique('id')->sortBy('name')->pluck('name')->all());
    }
}
