<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class OrgUnitPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, OrgUnit $orgUnit): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function delete(User $actor, OrgUnit $orgUnit): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
