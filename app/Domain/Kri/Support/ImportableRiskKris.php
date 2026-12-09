<?php

declare(strict_types=1);

namespace App\Domain\Kri\Support;

use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

// FR-KRI-03: KRI risiko yang nilainya boleh diimpor pengguna ini, sama dengan hak mencatat nilai satu per satu.
final class ImportableRiskKris
{
    /**
     * @return Collection<int, RiskKri>
     */
    public static function for(User $user): Collection
    {
        return RiskKri::query()
            ->where('status', RiskKriStatus::Approved)
            ->whereHas('risk', fn (Builder $risk) => $risk->whereIn('org_unit_id', $user->scopedOrgUnitIds()))
            ->with(['risk', 'kri', 'latestValue'])
            ->get()
            ->filter(fn (RiskKri $riskKri): bool => $user->can('recordValue', $riskKri))
            ->sortBy(fn (RiskKri $riskKri): string => $riskKri->risk->code.'|'.$riskKri->kri->code)
            ->values()
            ->toBase();
    }

    public static function key(string $riskCode, string $kriCode): string
    {
        return mb_strtoupper(trim($riskCode)).'|'.mb_strtoupper(trim($kriCode));
    }
}
