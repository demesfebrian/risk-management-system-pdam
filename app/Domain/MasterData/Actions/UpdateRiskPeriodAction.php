<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\RiskPeriodData;
use App\Domain\MasterData\Models\RiskPeriod;

// FR-MD-07, BR-05
class UpdateRiskPeriodAction
{
    public function execute(RiskPeriod $period, RiskPeriodData $data): RiskPeriod
    {
        $period->ensureOpen();
        CreateRiskPeriodAction::guard($data, ignore: $period);

        $period->update($data->toAttributes());

        return $period;
    }
}
