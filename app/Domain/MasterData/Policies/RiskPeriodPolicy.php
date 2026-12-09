<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class RiskPeriodPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    // BR-05: periode yang ditutup terkunci, termasuk nama dan rentang tanggalnya.
    public function update(User $actor, RiskPeriod $period): bool
    {
        return $actor->can(Permission::MasterDataManage->value) && ! $period->isClosed();
    }

    public function close(User $actor, RiskPeriod $period): bool
    {
        return $actor->can(Permission::MasterDataManage->value) && ! $period->isClosed();
    }

    public function reopen(User $actor, RiskPeriod $period): bool
    {
        return $actor->can(Permission::MasterDataManage->value) && $period->isClosed();
    }

    // Periode yang pernah ditutup punya jejak penutupan yang harus dipertahankan.
    public function delete(User $actor, RiskPeriod $period): bool
    {
        return $actor->can(Permission::MasterDataManage->value)
            && ! $period->isClosed()
            && ! $period->logs()->exists();
    }
}
