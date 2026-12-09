<?php

declare(strict_types=1);

namespace App\Domain\Risks\Policies;

use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class RiskPolicy
{
    use AuthorizesWorkflow;

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    // FR-UM-06: tanpa risks.view-all, hanya risiko di unit pengguna (termasuk sub-unit).
    public function view(User $actor, Risk $risk): bool
    {
        return $actor->can(Permission::RisksView->value)
            && ($actor->can(Permission::RisksViewAll->value) || $actor->canAccessOrgUnit($risk->org_unit_id));
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::RisksManage->value) && $actor->scopedOrgUnitIds() !== [];
    }

    // BR-04: hanya Draft atau yang dikembalikan approver yang dapat diubah langsung; data Approved melewati revisi.
    public function update(User $actor, Risk $risk): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($risk->org_unit_id)
            && $risk->status->isEditable();
    }

    // Risiko yang pernah diajukan menjadi bagian dari jejak persetujuan (FR-WF-03) sehingga tidak dapat dihapus.
    public function delete(User $actor, Risk $risk): bool
    {
        return $this->update($actor, $risk) && ! $risk->hasWorkflowHistory();
    }
}
