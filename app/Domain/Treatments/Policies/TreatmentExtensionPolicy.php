<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Policies;

use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class TreatmentExtensionPolicy
{
    use AuthorizesWorkflow;

    public function view(User $actor, TreatmentExtension $extension): bool
    {
        return $actor->can('view', $extension->treatment);
    }

    public function update(User $actor, TreatmentExtension $extension): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($extension->treatment->risk->org_unit_id)
            && $extension->status->isEditable();
    }

    public function delete(User $actor, TreatmentExtension $extension): bool
    {
        return $this->update($actor, $extension) && ! $extension->hasWorkflowHistory();
    }
}
