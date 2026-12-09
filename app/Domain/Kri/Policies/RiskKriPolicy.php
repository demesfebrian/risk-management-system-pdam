<?php

declare(strict_types=1);

namespace App\Domain\Kri\Policies;

use App\Domain\Kri\Models\RiskKri;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class RiskKriPolicy
{
    use AuthorizesWorkflow;

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    public function view(User $actor, RiskKri $riskKri): bool
    {
        return $actor->can('view', $riskKri->risk);
    }

    // KRI dipasang maker unit risiko (Risk Officer); risiko yang ditolak atau ditutup tidak dipantau.
    public function create(User $actor, Risk $risk): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($risk->org_unit_id)
            && ! in_array($risk->status, [RiskStatus::Closed, RiskStatus::Rejected], true);
    }

    // BR-04: ambang yang diajukan atau disetujui hanya berubah lewat revisi.
    public function update(User $actor, RiskKri $riskKri): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($riskKri->risk->org_unit_id)
            && $riskKri->status->isEditable();
    }

    public function delete(User $actor, RiskKri $riskKri): bool
    {
        return $this->update($actor, $riskKri) && ! $riskKri->hasWorkflowHistory();
    }

    // FR-KRI-03: impor nilai massal oleh maker yang punya unit kerja; hak per KRI diperiksa per baris.
    public function importValues(User $actor): bool
    {
        return $actor->can(Permission::RisksManage->value) && $actor->scopedOrgUnitIds() !== [];
    }

    // FR-KRI-03: mencatat atau mengoreksi nilai, tanpa persetujuan per nilai.
    public function recordValue(User $actor, RiskKri $riskKri): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($riskKri->risk->org_unit_id)
            && $riskKri->acceptsValues();
    }
}
