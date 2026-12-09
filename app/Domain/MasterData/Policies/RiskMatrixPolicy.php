<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class RiskMatrixPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, RiskMatrix $matrix): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function activate(User $actor, RiskMatrix $matrix): bool
    {
        return $actor->can(Permission::MasterDataManage->value) && ! $matrix->is_active;
    }

    // Matriks aktif tidak boleh dihapus karena dipakai untuk menghitung level risiko (BR-01).
    public function delete(User $actor, RiskMatrix $matrix): bool
    {
        return $actor->can(Permission::MasterDataManage->value) && ! $matrix->is_active;
    }
}
