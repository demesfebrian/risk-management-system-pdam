<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Policies;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class RiskAssessmentPolicy
{
    use AuthorizesWorkflow;

    public function view(User $actor, RiskAssessment $assessment): bool
    {
        return $actor->can('view', $assessment->risk);
    }

    // Penilaian dibuat oleh maker unit risiko (Risk Officer); risiko Approved tetap dinilai ulang tiap periode.
    public function create(User $actor, Risk $risk): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($risk->org_unit_id)
            && ! in_array($risk->status, [RiskStatus::Closed, RiskStatus::Rejected], true);
    }

    // BR-04 dan BR-05: hanya Draft atau yang dikembalikan, pada periode yang masih terbuka.
    public function update(User $actor, RiskAssessment $assessment): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($assessment->risk->org_unit_id)
            && $assessment->status->isEditable()
            && ! $assessment->period->isClosed();
    }

    // Penilaian yang ditolak boleh dihapus agar periode yang sama dapat dinilai ulang; riwayat persetujuannya tetap tersimpan.
    public function delete(User $actor, RiskAssessment $assessment): bool
    {
        if ($assessment->status === AssessmentStatus::Rejected) {
            return $actor->can(Permission::RisksManage->value)
                && $actor->canAccessOrgUnit($assessment->risk->org_unit_id)
                && ! $assessment->period->isClosed();
        }

        return $this->update($actor, $assessment) && ! $assessment->hasWorkflowHistory();
    }
}
