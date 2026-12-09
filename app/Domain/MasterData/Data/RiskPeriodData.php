<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

use App\Domain\MasterData\Enums\PeriodType;
use Carbon\CarbonImmutable;

final readonly class RiskPeriodData
{
    public function __construct(
        public string $name,
        public PeriodType $type,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
    ) {
    }

    /**
     * @return array{name: string, type: PeriodType, start_date: string, end_date: string}
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'start_date' => $this->startDate->toDateString(),
            'end_date' => $this->endDate->toDateString(),
        ];
    }
}
