<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\AppSetting;
use Carbon\CarbonImmutable;

// Kalender laporan Tim MR menurut Buku Pedoman 10.2: delapan laporan bulanan, empat triwulanan, dan satu tahunan.
final class TeamReportSchedule
{
    public const string DUE_DAY_KEY = 'team_reports.monthly_due_day';

    public const int DEFAULT_DUE_DAY = 15;

    // Tanggal 29 sampai 31 tidak ada di setiap bulan.
    public const int MAX_DUE_DAY = 28;

    private const int YEARS_BACK = 1;

    public static function monthlyDueDay(): int
    {
        $value = AppSetting::valueOf(self::DUE_DAY_KEY);

        return $value !== null && ctype_digit($value) && (int) $value >= 1 && (int) $value <= self::MAX_DUE_DAY ? (int) $value : self::DEFAULT_DUE_DAY;
    }

    // Laporan tahunan mengikuti jadwal laporan tahunan Perusahaan, sehingga tidak punya tanggal tetap.
    public static function dueDate(PeriodType $type, CarbonImmutable $end): ?CarbonImmutable
    {
        $next = $end->startOfMonth()->addMonthNoOverflow();

        return match ($type) {
            PeriodType::Monthly => $next->day(self::monthlyDueDay()),
            PeriodType::Quarterly => $next->endOfMonth()->startOfDay(),
            PeriodType::Annual => null,
        };
    }

    /**
     * Awal periode yang dapat dibuatkan laporan, terbaru lebih dulu.
     *
     * @return list<CarbonImmutable>
     */
    public static function startDates(PeriodType $type, CarbonImmutable $today): array
    {
        $dates = [];
        $start = $today->startOfYear()->subYears(self::YEARS_BACK);

        while ($start->lessThanOrEqualTo($today)) {
            // Bulan terakhir triwulan sudah tercakup laporan triwulanan.
            if ($type !== PeriodType::Monthly || $start->month % 3 !== 0) {
                $dates[] = $start;
            }
            $start = $start->addMonthsNoOverflow($type->months());
        }

        return array_reverse($dates);
    }
}
