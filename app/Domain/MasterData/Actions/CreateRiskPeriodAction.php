<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\RiskPeriodData;
use App\Domain\MasterData\Exceptions\PeriodOverlapException;
use App\Domain\MasterData\Models\RiskPeriod;
use InvalidArgumentException;

// FR-MD-07
class CreateRiskPeriodAction
{
    public function execute(RiskPeriodData $data): RiskPeriod
    {
        self::guard($data);

        return RiskPeriod::create($data->toAttributes());
    }

    // Periode dengan tipe sama tidak boleh tumpang tindih agar setiap tanggal masuk tepat satu periode per tipe.
    public static function guard(RiskPeriodData $data, ?RiskPeriod $ignore = null): void
    {
        if ($data->endDate->lt($data->startDate)) {
            throw new InvalidArgumentException('Tanggal selesai sebelum tanggal mulai.');
        }

        $conflict = RiskPeriod::query()
            ->where('type', $data->type)
            ->whereDate('start_date', '<=', $data->endDate->toDateString())
            ->whereDate('end_date', '>=', $data->startDate->toDateString())
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore?->id))
            ->first();

        if ($conflict !== null) {
            throw new PeriodOverlapException($conflict);
        }
    }
}
