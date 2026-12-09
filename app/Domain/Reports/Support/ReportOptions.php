<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ReportOptions
{
    /**
     * Unit yang dapat dipilih sebagai filter: seluruh unit atau hanya unit kerja pengguna (FR-UM-06).
     *
     * @return list<array{unit: OrgUnit, depth: int}>
     */
    public static function units(User $user): array
    {
        $units = OrgUnit::query()
            ->when(! $user->can(Permission::RisksViewAll->value), fn (Builder $query) => $query->whereIn('id', $user->scopedOrgUnitIds()))
            ->get();

        return OrgUnit::flattenTree($units);
    }
}
