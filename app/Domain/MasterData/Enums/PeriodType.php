<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Enums;

use Carbon\CarbonImmutable;

// FR-MD-07: bulanan, kuartalan, tahunan.
enum PeriodType: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Annual = 'annual';

    public function label(): string
    {
        return __('master-data.periods.types.'.$this->value);
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Annual => 12,
        };
    }

    public function endDateFrom(CarbonImmutable $start): CarbonImmutable
    {
        return $start->addMonthsNoOverflow($this->months())->subDay();
    }

    public function suggestedName(CarbonImmutable $start): string
    {
        return match ($this) {
            self::Monthly => $start->locale(app()->getLocale())->translatedFormat('F Y'),
            self::Quarterly => __('master-data.periods.names.quarterly', [
                'quarter' => ['I', 'II', 'III', 'IV'][$start->quarter - 1],
                'year' => $start->year,
            ]),
            self::Annual => __('master-data.periods.names.annual', ['year' => $start->year]),
        };
    }
}
