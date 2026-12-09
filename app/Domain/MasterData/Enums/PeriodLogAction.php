<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Enums;

enum PeriodLogAction: string
{
    case Closed = 'closed';
    case Reopened = 'reopened';

    public function label(): string
    {
        return __('master-data.periods.log_actions.'.$this->value);
    }
}
