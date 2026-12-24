<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Policies;

use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Support\OpinionGivers;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class RiskTreatmentPolicy
{
    use AuthorizesWorkflow {
        revise as private reviseDocument;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    // Anggota pengganti dari unit lain hanya melihat penerimaan yang ia nilai, bukan seluruh data unit itu.
    public function view(User $actor, RiskTreatment $treatment): bool
    {
        return $actor->can('view', $treatment->risk)
            || $this->giveOpinion($actor, $treatment)
            || $treatment->opinions()->where('user_id', $actor->id)->exists();
    }

    // FR-RT-08: pendapat diberikan sekali per pengajuan, dan tidak oleh Ketua Tim MR atas risiko unitnya sendiri.
    public function giveOpinion(User $actor, RiskTreatment $treatment): bool
    {
        return $treatment->awaitsOpinion() && OpinionGivers::allows($actor, $treatment);
    }

    // Rencana mitigasi diinput maker unit risiko (Risk Officer); risiko yang ditolak atau ditutup tidak dimitigasi.
    public function create(User $actor, Risk $risk): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($risk->org_unit_id)
            && ! in_array($risk->status, [RiskStatus::Closed, RiskStatus::Rejected], true);
    }

    // BR-04: hanya Draft atau yang dikembalikan yang dapat diubah langsung.
    public function update(User $actor, RiskTreatment $treatment): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($treatment->risk->org_unit_id)
            && $treatment->status->isEditable();
    }

    public function delete(User $actor, RiskTreatment $treatment): bool
    {
        return $this->update($actor, $treatment) && ! $treatment->hasWorkflowHistory();
    }

    public function revise(User $actor, RiskTreatment $treatment): bool
    {
        return $this->reviseDocument($actor, $treatment) && ! $treatment->hasPendingChildren();
    }

    // FR-RT-03: satu update progres diproses pada satu waktu agar urutan verifikasi jelas.
    public function addProgress(User $actor, RiskTreatment $treatment): bool
    {
        return $this->canMaintain($actor, $treatment)
            && ! $treatment->progressUpdates()->whereIn('status', self::pendingStatuses())->exists();
    }

    // FR-RT-06: satu permintaan perpanjangan diproses pada satu waktu.
    public function requestExtension(User $actor, RiskTreatment $treatment): bool
    {
        return $this->canMaintain($actor, $treatment)
            && ! $treatment->extensions()->whereIn('status', self::pendingStatuses())->exists();
    }

    private function canMaintain(User $actor, RiskTreatment $treatment): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($treatment->risk->org_unit_id)
            && $treatment->isActive();
    }

    /**
     * @return list<string>
     */
    private static function pendingStatuses(): array
    {
        return array_values(array_map(
            fn (TreatmentStatus $status): string => $status->value,
            array_filter(TreatmentStatus::cases(), fn (TreatmentStatus $status): bool => $status->isPending()),
        ));
    }
}
