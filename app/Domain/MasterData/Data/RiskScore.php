<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

use App\Domain\MasterData\Models\RiskLevel;

final readonly class RiskScore
{
    public function __construct(
        public int $likelihood,
        public int $impact,
        public int $score,
        public RiskLevel $level,
    ) {
    }
}
