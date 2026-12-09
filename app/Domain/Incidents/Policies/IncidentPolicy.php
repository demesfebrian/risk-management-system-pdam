<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Policies;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class IncidentPolicy
{
    use AuthorizesWorkflow;

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::IncidentsView->value);
    }

    // FR-UM-06: tanpa risks.view-all, hanya insiden di unit pengguna (termasuk sub-unit).
    public function view(User $actor, Incident $incident): bool
    {
        return $actor->can(Permission::IncidentsView->value)
            && ($actor->can(Permission::RisksViewAll->value) || $actor->canAccessOrgUnit($incident->org_unit_id));
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::IncidentsReport->value) && $actor->scopedOrgUnitIds() !== [];
    }

    // BR-04: laporan yang sudah diverifikasi hanya berubah lewat revisi.
    public function update(User $actor, Incident $incident): bool
    {
        return $actor->can(Permission::IncidentsReport->value)
            && $actor->canAccessOrgUnit($incident->org_unit_id)
            && $incident->status->isEditable();
    }

    public function delete(User $actor, Incident $incident): bool
    {
        return $this->update($actor, $incident) && ! $incident->hasWorkflowHistory();
    }

    // FR-LE-05: tindakan korektif dicatat setelah laporan diverifikasi dan sebelum insiden ditutup.
    public function manageActions(User $actor, Incident $incident): bool
    {
        return $actor->can(Permission::IncidentsReport->value)
            && $actor->canAccessOrgUnit($incident->org_unit_id)
            && $incident->status === IncidentStatus::Approved;
    }

    // Ditutup oleh Risk Owner yang memverifikasinya; syarat tindakan selesai diperiksa CloseIncidentAction.
    public function close(User $actor, Incident $incident): bool
    {
        return $actor->can(Permission::RisksApprove->value)
            && $incident->verifier_id === $actor->id
            && $incident->status === IncidentStatus::Approved;
    }

    // Pelapor insiden bisa siapa saja yang punya unit kerja, bukan hanya pemegang risks.manage.
    private function canActAsMaker(User $actor, Approvable $document, ApprovalAction $action): bool
    {
        return $actor->can(Permission::IncidentsReport->value)
            && $actor->canAccessOrgUnit($document->workflowOrgUnitId())
            && $this->allows($document, $action);
    }
}
