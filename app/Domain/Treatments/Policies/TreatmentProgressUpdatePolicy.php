<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Policies;

use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class TreatmentProgressUpdatePolicy
{
    use AuthorizesWorkflow;

    public function view(User $actor, TreatmentProgressUpdate $update): bool
    {
        return $actor->can('view', $update->treatment);
    }

    // Juga menjadi hak tambah dan hapus lampiran bukti (AttachmentPolicy).
    public function update(User $actor, TreatmentProgressUpdate $update): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($update->treatment->risk->org_unit_id)
            && $update->status->isEditable();
    }

    public function delete(User $actor, TreatmentProgressUpdate $update): bool
    {
        return $this->update($actor, $update) && ! $update->hasWorkflowHistory();
    }
}
