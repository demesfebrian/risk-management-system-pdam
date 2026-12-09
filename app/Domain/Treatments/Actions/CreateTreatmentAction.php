<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use LogicException;

class CreateTreatmentAction
{
    public function execute(Risk $risk, TreatmentData $data, User $creator): RiskTreatment
    {
        if (in_array($risk->status, [RiskStatus::Closed, RiskStatus::Rejected], true)) {
            throw new LogicException("Risiko {$risk->code} sudah ditutup atau ditolak sehingga tidak dimitigasi.");
        }

        EnsureValidTreatmentPlan::check($risk, $data);

        $treatment = new RiskTreatment($data->toAttributes());
        $treatment->risk()->associate($risk);
        $treatment->created_by = $creator->id;
        $treatment->save();

        return $treatment;
    }
}
