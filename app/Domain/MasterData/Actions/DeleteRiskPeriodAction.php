<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Exceptions\MasterDataInUseException;
use App\Domain\MasterData\Models\RiskPeriod;
use LogicException;

class DeleteRiskPeriodAction
{
    public function execute(RiskPeriod $period): void
    {
        $period->ensureOpen();

        if ($period->logs()->exists()) {
            throw new LogicException("Periode {$period->name} pernah ditutup sehingga riwayatnya harus dipertahankan.");
        }

        if (RiskAssessment::query()->where('risk_period_id', $period->id)->exists()) {
            throw new MasterDataInUseException("Periode {$period->name} sudah dipakai penilaian risiko.");
        }

        if (RiskContext::query()->where('risk_period_id', $period->id)->exists()) {
            throw new MasterDataInUseException("Periode {$period->name} sudah dipakai konteks risiko.");
        }

        $period->delete();
    }
}
