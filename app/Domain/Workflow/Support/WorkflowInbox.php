<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Support;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Treatments\Support\OpinionGivers;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// FR-WF-04: Risk Owner dan Direksi melihat data yang menunggu persetujuannya; Risk Officer melihat data yang dikembalikan kepadanya.
final class WorkflowInbox
{
    /**
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    public static function awaiting(User $user): Collection
    {
        if (! $user->canAny([Permission::RisksApprove->value, Permission::RisksApproveAcceptance->value])) {
            return collect();
        }

        return (new self())->awaitingFor($user);
    }

    /**
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    public static function returned(User $user): Collection
    {
        return (new self())->returnedFor($user);
    }

    /**
     * FR-RT-08: penerimaan risiko yang menunggu pendapat pengguna sebelum diputuskan Direksi.
     *
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    public static function opinions(User $user): Collection
    {
        if (! OpinionGivers::mayBeAsked($user)) {
            return collect();
        }

        $inbox = new self();

        return $inbox->sorted(RiskTreatment::query()
            ->where('status', TreatmentStatus::Submitted)
            ->where('approval_step', RiskTreatment::DIREKSI_STEP)
            ->whereNull('opinion_id')
            ->with('risk.orgUnit')
            ->get()
            ->filter(fn (RiskTreatment $t): bool => $t->awaitsOpinion() && OpinionGivers::allows($user, $t))
            ->map(fn (RiskTreatment $t) => $inbox->treatmentRow($t))
            ->values()->all());
    }

    /**
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    private function awaitingFor(User $user): Collection
    {
        return $this->sorted([
            ...RiskContext::query()->awaitingApprovalBy($user)->with(['orgUnit', 'period'])->get()->map(fn (RiskContext $c) => $this->contextRow($c)),
            ...Risk::query()->awaitingApprovalBy($user)->with('orgUnit')->get()->map(fn (Risk $risk) => $this->riskRow($risk)),
            ...RiskAssessment::query()->awaitingApprovalBy($user)->with(['risk.orgUnit', 'period'])->get()->map(fn (RiskAssessment $a) => $this->assessmentRow($a)),
            ...RiskTreatment::query()->awaitingApprovalBy($user)->with('risk.orgUnit')->get()->map(fn (RiskTreatment $t) => $this->treatmentRow($t)),
            ...TreatmentProgressUpdate::query()->awaitingApprovalBy($user)->with('treatment.risk.orgUnit')->get()->map(fn (TreatmentProgressUpdate $u) => $this->progressRow($u)),
            ...TreatmentExtension::query()->awaitingApprovalBy($user)->with('treatment.risk.orgUnit')->get()->map(fn (TreatmentExtension $e) => $this->extensionRow($e)),
            ...RiskKri::query()->awaitingApprovalBy($user)->with(['risk.orgUnit', 'kri'])->get()->map(fn (RiskKri $k) => $this->riskKriRow($k)),
            ...Incident::query()->awaitingApprovalBy($user)->with('orgUnit')->get()->map(fn (Incident $i) => $this->incidentRow($i)),
        ]);
    }

    /**
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    private function returnedFor(User $user): Collection
    {
        // Laporan insiden bisa dibuat peran tanpa risks.manage, sehingga yang dikembalikan hanya milik pelapornya.
        $incidents = $user->can(Permission::IncidentsReport->value)
            ? Incident::query()->where('status', IncidentStatus::Returned)->where('created_by', $user->id)->with('orgUnit')->get()
                ->map(fn (Incident $i) => $this->incidentRow($i))->all()
            : [];

        if (! $user->can(Permission::RisksManage->value)) {
            return $this->sorted($incidents);
        }

        $units = $user->scopedOrgUnitIds();
        $inUnits = fn (Builder $risk) => $risk->whereIn('org_unit_id', $units);

        return $this->sorted([
            ...$incidents,
            ...RiskContext::query()->where('status', RiskContextStatus::Returned)->whereIn('org_unit_id', $units)->with(['orgUnit', 'period'])->get()
                ->map(fn (RiskContext $c) => $this->contextRow($c)),
            ...Risk::query()->where('status', RiskStatus::Returned)->whereIn('org_unit_id', $units)->with('orgUnit')->get()
                ->map(fn (Risk $risk) => $this->riskRow($risk)),
            ...RiskAssessment::query()->where('status', AssessmentStatus::Returned)->whereHas('risk', $inUnits)->with(['risk.orgUnit', 'period'])->get()
                ->map(fn (RiskAssessment $a) => $this->assessmentRow($a)),
            ...RiskTreatment::query()->where('status', TreatmentStatus::Returned)->whereHas('risk', $inUnits)->with('risk.orgUnit')->get()
                ->map(fn (RiskTreatment $t) => $this->treatmentRow($t)),
            ...TreatmentProgressUpdate::query()->where('status', TreatmentStatus::Returned)->whereHas('treatment.risk', $inUnits)->with('treatment.risk.orgUnit')->get()
                ->map(fn (TreatmentProgressUpdate $u) => $this->progressRow($u)),
            ...TreatmentExtension::query()->where('status', TreatmentStatus::Returned)->whereHas('treatment.risk', $inUnits)->with('treatment.risk.orgUnit')->get()
                ->map(fn (TreatmentExtension $e) => $this->extensionRow($e)),
            ...RiskKri::query()->where('status', RiskKriStatus::Returned)->whereHas('risk', $inUnits)->with(['risk.orgUnit', 'kri'])->get()
                ->map(fn (RiskKri $k) => $this->riskKriRow($k)),
        ]);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function contextRow(RiskContext $context): array
    {
        return $this->row('risk_context', $context->id, $context->workflowTitle(), $context->orgUnit, route('contexts.show', $context), $context->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function riskRow(Risk $risk): array
    {
        return $this->row('risk', $risk->id, $risk->workflowTitle(), $risk->orgUnit, route('risks.show', $risk), $risk->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function assessmentRow(RiskAssessment $assessment): array
    {
        return $this->row('risk_assessment', $assessment->id, $assessment->workflowTitle(), $assessment->risk->orgUnit, route('assessments.show', $assessment), $assessment->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function treatmentRow(RiskTreatment $treatment): array
    {
        return $this->row('risk_treatment', $treatment->id, $treatment->workflowTitle(), $treatment->risk->orgUnit, route('treatments.show', $treatment), $treatment->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function progressRow(TreatmentProgressUpdate $update): array
    {
        return $this->row('treatment_progress_update', $update->id, $update->workflowTitle(), $update->treatment->risk->orgUnit, route('treatments.progress.show', $update), $update->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function extensionRow(TreatmentExtension $extension): array
    {
        return $this->row('treatment_extension', $extension->id, $extension->workflowTitle(), $extension->treatment->risk->orgUnit, route('treatments.extensions.show', $extension), $extension->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function riskKriRow(RiskKri $riskKri): array
    {
        return $this->row('risk_kri', $riskKri->id, $riskKri->workflowTitle(), $riskKri->risk->orgUnit, route('kri.show', $riskKri), $riskKri->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function incidentRow(Incident $incident): array
    {
        return $this->row('incident', $incident->id, $incident->workflowTitle(), $incident->orgUnit, route('incidents.show', $incident), $incident->updated_at);
    }

    /**
     * @return array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}
     */
    private function row(string $type, int $id, string $title, OrgUnit $unit, string $url, Carbon $since): array
    {
        return [
            'type' => $type,
            'key' => $type.'-'.$id,
            'title' => $title,
            'unit' => $unit->code.' · '.$unit->name,
            'url' => $url,
            'since' => $since,
        ];
    }

    /**
     * Terlama di atas agar yang paling lama menunggu ditindaklanjuti lebih dulu.
     *
     * @param  list<array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>  $rows
     * @return Collection<int, array{type: string, key: string, title: string, unit: string, url: string, since: Carbon}>
     */
    private function sorted(array $rows): Collection
    {
        return collect($rows)->sortBy(fn (array $row): int => $row['since']->getTimestamp())->values();
    }
}
