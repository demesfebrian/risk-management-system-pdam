<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Policies;

use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\AuthorizesWorkflow;

class RiskContextPolicy
{
    use AuthorizesWorkflow;

    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    public function view(User $actor, RiskContext $context): bool
    {
        return $actor->can(Permission::RisksView->value)
            && ($actor->can(Permission::RisksViewAll->value) || $actor->canAccessOrgUnit($context->org_unit_id));
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::RisksManage->value) && $actor->scopedOrgUnitIds() !== [];
    }

    // BR-04 dan BR-05: hanya Draft atau yang dikembalikan, pada periode yang masih terbuka.
    public function update(User $actor, RiskContext $context): bool
    {
        return $this->manages($actor, $context) && $context->status->isEditable();
    }

    public function delete(User $actor, RiskContext $context): bool
    {
        return $this->manages($actor, $context) && $context->isDeletable();
    }

    private function manages(User $actor, RiskContext $context): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($context->org_unit_id)
            && ! $context->period->isClosed();
    }
}
