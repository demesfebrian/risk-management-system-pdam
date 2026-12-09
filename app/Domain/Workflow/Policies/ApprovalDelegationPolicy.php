<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Models\ApprovalDelegation;

// FR-UM-08: approver mendelegasikan wewenangnya sendiri; Risk Admin dapat melihat dan mencabut semua delegasi.
class ApprovalDelegationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksApprove->value) || $this->isAdmin($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::RisksApprove->value);
    }

    public function revoke(User $actor, ApprovalDelegation $delegation): bool
    {
        return $delegation->isOpen() && ($delegation->delegator_id === $actor->id || $this->isAdmin($actor));
    }

    public function viewAll(User $actor): bool
    {
        return $this->isAdmin($actor);
    }

    private function isAdmin(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
