<?php

declare(strict_types=1);

namespace App\Domain\Kri\Support;

use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Risks\Models\Risk;
use Illuminate\Database\Eloquent\Collection;

// FR-KRI-01: KRI aktif dari pustaka yang belum dipasang pada risiko.
final class AvailableKris
{
    /**
     * @return Collection<int, Kri>
     */
    public static function for(Risk $risk): Collection
    {
        return Kri::query()
            ->where('is_active', true)
            ->whereNotIn('id', RiskKri::query()->where('risk_id', $risk->id)->select('kri_id'))
            ->orderBy('name')
            ->get();
    }
}
