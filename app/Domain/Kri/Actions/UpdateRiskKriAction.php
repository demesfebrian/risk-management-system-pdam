<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Models\RiskKri;
use LogicException;

class UpdateRiskKriAction
{
    public function execute(RiskKri $riskKri, ?string $yellow, ?string $red, ?int $responsibleId): RiskKri
    {
        // BR-04: ambang yang diajukan atau disetujui hanya berubah lewat revisi.
        if (! $riskKri->status->isEditable()) {
            throw new LogicException('KRI yang sudah diajukan atau disetujui tidak dapat diubah langsung.');
        }

        EnsureValidThresholds::check($riskKri->kri->direction, $yellow, $red);

        $riskKri->fill(['yellow_threshold' => $yellow, 'red_threshold' => $red, 'responsible_id' => $responsibleId])->save();

        return $riskKri;
    }
}
