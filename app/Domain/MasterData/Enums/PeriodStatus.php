<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Enums;

enum PeriodStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return __('master-data.periods.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Closed => 'dark',
        };
    }
}
