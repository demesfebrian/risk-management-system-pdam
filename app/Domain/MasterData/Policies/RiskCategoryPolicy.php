<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class RiskCategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, RiskCategory $category): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function delete(User $actor, RiskCategory $category): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
