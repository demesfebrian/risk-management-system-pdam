<?php

declare(strict_types=1);

namespace App\Domain\Kri\Policies;

use App\Domain\Kri\Models\Kri;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// Pustaka KRI termasuk data master yang dikelola Risk Admin.
class KriPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, Kri $kri): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function delete(User $actor, Kri $kri): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
