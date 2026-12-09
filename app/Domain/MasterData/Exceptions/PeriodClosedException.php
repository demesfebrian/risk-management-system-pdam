<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Exceptions;

use App\Domain\MasterData\Models\RiskPeriod;
use RuntimeException;

class PeriodClosedException extends RuntimeException
{
    public function __construct(public readonly RiskPeriod $period)
    {
        parent::__construct("Periode {$period->name} sudah ditutup.");
    }
}
