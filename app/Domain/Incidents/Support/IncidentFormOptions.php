<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Support;

use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;

// FR-LE-01: pilihan form insiden; data master nonaktif tetap muncul bila sedang dipakai insiden yang diubah.
final class IncidentFormOptions
{
    /**
     * @return list<array{unit: OrgUnit, depth: int}>
     */
    public static function units(User $user, ?Incident $incident): array
    {
        $units = OrgUnit::query()
            ->whereIn('id', $user->scopedOrgUnitIds())
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $incident?->org_unit_id))
            ->get();

        return OrgUnit::flattenTree($units);
    }

    /**
     * @return list<int>
     */
    public static function unitIds(User $user, ?Incident $incident): array
    {
        return array_map(fn (array $row): int => $row['unit']->id, self::units($user, $incident));
    }

    /**
     * @return Collection<int, IncidentType>
     */
    public static function types(?Incident $incident): Collection
    {
        return IncidentType::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $incident?->incident_type_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, RiskCategory>
     */
    public static function categories(?Incident $incident): Collection
    {
        $currentId = $incident?->risk_category_id;
        $isAvailable = fn ($query) => $query->where('is_active', true)->orWhere('id', $currentId);

        return RiskCategory::query()
            ->topLevel()
            ->where($isAvailable)
            ->with(['children' => fn ($query) => $query->where($isAvailable)->orderBy('code')])
            ->orderBy('code')
            ->get();
    }

    /**
     * @return list<int>
     */
    public static function categoryIds(?Incident $incident): array
    {
        return self::categories($incident)
            ->flatMap(fn (RiskCategory $category): array => [$category->id, ...$category->children->pluck('id')->all()])
            ->values()
            ->all();
    }
}
