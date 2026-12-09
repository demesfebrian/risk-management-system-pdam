<?php

declare(strict_types=1);

namespace App\Domain\Kri\Enums;

enum KriDirection: string
{
    case HigherWorse = 'higher_worse';
    case LowerWorse = 'lower_worse';

    public function label(): string
    {
        return __('kri.directions.'.$this->value);
    }
}
