<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

// Hanya akun aktif yang menerima notifikasi; akun terkunci atau nonaktif dilewati.
final class Recipients
{
    /**
     * @param  iterable<int|null>  $ids
     * @return Collection<int, User>
     */
    public static function byIds(iterable $ids): Collection
    {
        $ids = array_values(array_unique(array_filter([...$ids])));

        return $ids === [] ? new Collection() : User::query()->whereKey($ids)->where('status', UserStatus::Active)->get();
    }

    /**
     * @return Collection<int, User>
     */
    public static function riskAdmins(): Collection
    {
        return self::withRole(Role::RiskAdmin);
    }

    /**
     * @return Collection<int, User>
     */
    public static function withRole(Role $role): Collection
    {
        return User::query()
            ->where('status', UserStatus::Active)
            ->whereHas('roles', fn (Builder $query) => $query->where('name', $role->value))
            ->get();
    }

    /**
     * FR-WF-05: Risk Owner pada unit induk terdekat yang punya approver; tanpa unit induk, Risk Admin.
     *
     * @return Collection<int, User>
     */
    public static function escalationFor(int $orgUnitId): Collection
    {
        $unit = OrgUnit::query()->find($orgUnitId);

        foreach (array_slice($unit?->selfAndAncestorIds() ?? [], 1) as $ancestorId) {
            $owners = User::permission(Permission::RisksApprove->value)
                ->where('status', UserStatus::Active)
                ->whereHas('orgUnits', fn (Builder $query) => $query->where('org_units.id', $ancestorId))
                ->get();

            if ($owners->isNotEmpty()) {
                return $owners;
            }
        }

        return self::riskAdmins();
    }

    /**
     * Maker (Risk Officer) yang cakupan unitnya mencakup unit ini, termasuk maker unit induk.
     *
     * @return Collection<int, User>
     */
    public static function makersFor(int $orgUnitId): Collection
    {
        return User::permission(Permission::RisksManage->value)
            ->where('status', UserStatus::Active)
            ->get()
            ->filter(fn (User $user): bool => $user->canAccessOrgUnit($orgUnitId))
            ->values();
    }
}
