<?php

declare(strict_types=1);

namespace App\Domain\Risks\Support;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;

// Pilihan yang sah pada form risiko; dipakai form dan validasinya agar keduanya selalu sama.
final class RiskFormOptions
{
    /**
     * Unit aktif dalam cakupan pengguna, ditambah unit risiko saat ini walau sudah nonaktif.
     *
     * @return list<array{unit: OrgUnit, depth: int}>
     */
    public static function units(User $user, ?Risk $risk = null): array
    {
        $units = OrgUnit::query()
            ->whereIn('id', $user->scopedOrgUnitIds())
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $risk?->org_unit_id))
            ->get();

        return OrgUnit::flattenTree($units);
    }

    /**
     * @return list<int>
     */
    public static function unitIds(User $user, ?Risk $risk = null): array
    {
        return array_map(fn (array $row): int => $row['unit']->id, self::units($user, $risk));
    }

    /**
     * Kategori level 1 beserta sub-kategorinya yang aktif.
     *
     * @return Collection<int, RiskCategory>
     */
    public static function categories(?Risk $risk = null): Collection
    {
        $currentId = $risk?->risk_category_id;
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
    public static function categoryIds(?Risk $risk = null): array
    {
        return self::categories($risk)
            ->flatMap(fn (RiskCategory $category): array => [$category->id, ...$category->children->pluck('id')->all()])
            ->values()
            ->all();
    }

    /**
     * Area proses aktif, ditambah area risiko saat ini walau sudah nonaktif.
     *
     * @return Collection<int, ProcessArea>
     */
    public static function processAreas(?Risk $risk = null): Collection
    {
        return ProcessArea::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $risk?->process_area_id))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<int>
     */
    public static function processAreaIds(?Risk $risk = null): array
    {
        return self::processAreas($risk)->pluck('id')->all();
    }

    /**
     * @return list<int>
     */
    public static function ownerIds(?int $unitId): array
    {
        $unit = $unitId !== null ? OrgUnit::find($unitId) : null;

        return $unit !== null ? Risk::ownerCandidatesFor($unit)->pluck('id')->all() : [];
    }

    // FR-LE-04: hanya insiden yang boleh dilihat pengguna dan belum punya risiko terkait yang bisa menjadi sumber usulan.
    public static function sourceIncident(User $user, ?int $incidentId): ?Incident
    {
        if ($incidentId === null || $incidentId <= 0) {
            return null;
        }

        $incident = Incident::find($incidentId);

        return $incident !== null
            && $incident->risk_id === null
            && ! in_array($incident->status, [IncidentStatus::Rejected, IncidentStatus::Closed], true)
            && $user->can('view', $incident)
            ? $incident
            : null;
    }
}
