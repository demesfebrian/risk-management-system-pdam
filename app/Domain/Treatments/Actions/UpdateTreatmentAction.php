<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Models\RiskTreatment;
use LogicException;

class UpdateTreatmentAction
{
    public function execute(RiskTreatment $treatment, TreatmentData $data): RiskTreatment
    {
        // BR-04: rencana yang diajukan atau disetujui hanya berubah lewat revisi.
        if (! $treatment->status->isEditable()) {
            throw new LogicException('Rencana mitigasi yang sudah diajukan atau disetujui tidak dapat diubah langsung.');
        }

        EnsureValidTreatmentPlan::check($treatment->risk, $data);

        $treatment->fill($data->toAttributes())->save();

        return $treatment;
    }
}
