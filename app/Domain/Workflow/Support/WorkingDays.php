<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

// FR-WF-05: hari kerja = Senin sampai Jumat menurut zona waktu tampilan; hari libur nasional belum dihitung.
final class WorkingDays
{
    /**
     * Jumlah hari kerja penuh setelah $since sampai $until (hari $since sendiri tidak dihitung).
     */
    public static function elapsed(CarbonInterface $since, CarbonInterface $until): int
    {
        $zone = (string) config('app.display_timezone');
        $day = CarbonImmutable::instance($since)->timezone($zone)->startOfDay()->addDay();
        $last = CarbonImmutable::instance($until)->timezone($zone)->startOfDay();
        $count = 0;

        for (; $day->lte($last); $day = $day->addDay()) {
            if (! $day->isWeekend()) {
                $count++;
            }
        }

        return $count;
    }
}
