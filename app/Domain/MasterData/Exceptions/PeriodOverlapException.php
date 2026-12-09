<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Exceptions;

use App\Domain\MasterData\Models\RiskPeriod;
use RuntimeException;

class PeriodOverlapException extends RuntimeException
{
    public function __construct(public readonly RiskPeriod $conflict)
    {
        parent::__construct("Rentang tanggal bertumpang tindih dengan periode {$conflict->name}.");
    }
}
