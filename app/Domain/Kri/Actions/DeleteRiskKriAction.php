<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Models\RiskKri;
use LogicException;

class DeleteRiskKriAction
{
    public function execute(RiskKri $riskKri): void
    {
        if ($riskKri->hasWorkflowHistory() || $riskKri->values()->exists()) {
            throw new LogicException('KRI yang pernah diajukan atau sudah memiliki nilai tidak dapat dihapus.');
        }

        $riskKri->delete();
    }
}
