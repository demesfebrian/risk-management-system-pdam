<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Policies;

use App\Domain\Incidents\Models\IncidentType;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// Jenis kejadian termasuk data master yang dikelola Risk Admin (FR-LE-03).
class IncidentTypePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, IncidentType $type): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function delete(User $actor, IncidentType $type): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
