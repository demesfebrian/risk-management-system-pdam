<?php

declare(strict_types=1);

namespace App\Domain\Kri\Enums;

use Carbon\CarbonImmutable;

enum KriFrequency: string
{
    case Daily = 'daily';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Annual = 'annual';

    public function label(): string
    {
        return __('kri.frequencies.'.$this->value);
    }

    // Tanggal mana pun di dalam periode dinormalkan ke awal periode agar satu periode hanya punya satu nilai.
    public function periodStart(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this) {
            self::Daily => $date->startOfDay(),
            self::Monthly => $date->startOfMonth(),
            self::Quarterly => $date->startOfQuarter(),
            self::Annual => $date->startOfYear(),
        };
    }

    public function previousPeriodStart(CarbonImmutable $date): CarbonImmutable
    {
        $start = $this->periodStart($date);

        return match ($this) {
            self::Daily => $start->subDay(),
            self::Monthly => $start->subMonthNoOverflow(),
            self::Quarterly => $start->subMonthsNoOverflow(3),
            self::Annual => $start->subYear(),
        };
    }

    public function periodEnd(CarbonImmutable $start): CarbonImmutable
    {
        return match ($this) {
            self::Daily => $start,
            self::Monthly => $start->endOfMonth()->startOfDay(),
            self::Quarterly => $start->endOfQuarter()->startOfDay(),
            self::Annual => $start->endOfYear()->startOfDay(),
        };
    }

    public function periodLabel(CarbonImmutable $start): string
    {
        return match ($this) {
            self::Daily => $start->format('d/m/Y'),
            self::Monthly => $start->locale(app()->getLocale())->translatedFormat('M Y'),
            self::Quarterly => __('kri.quarter', ['quarter' => $start->quarter, 'year' => $start->year]),
            self::Annual => (string) $start->year,
        };
    }
}
