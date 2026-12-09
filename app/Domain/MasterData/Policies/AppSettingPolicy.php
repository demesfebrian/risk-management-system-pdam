<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// Pengaturan manajemen risiko (mis. ambang eskalasi insiden) dikelola Risk Admin bersama data master.
class AppSettingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function update(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
