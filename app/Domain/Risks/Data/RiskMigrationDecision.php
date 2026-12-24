<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;

final readonly class RiskMigrationDecision
{
    public function __construct(
        public int $riskId,
        public RiskCategory $category,
        public ProcessArea $area,
        public int $reviewerId,
    ) {
    }
}
