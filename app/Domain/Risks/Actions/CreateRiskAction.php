<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

// FR-RR-01, FR-RR-02: risiko baru selalu berstatus Draft sampai diajukan lewat workflow.
class CreateRiskAction
{
    public function __construct(
        private readonly GenerateRiskCodeAction $generateCode,
        private readonly SyncRiskFactorsAction $syncFactors,
    ) {
    }

    public function execute(RiskData $data, User $creator): Risk
    {
        $unit = OrgUnit::findOrFail($data->orgUnitId);
        EnsureValidRiskOwner::check($data->ownerId, $unit);

        return DB::transaction(function () use ($data, $creator, $unit): Risk {
            $risk = new Risk($data->toAttributes());
            $risk->forceFill([
                'code' => $this->generateCode->execute($unit, $data->identifiedAt->year),
                'created_by' => $creator->id,
            ])->save();

            $this->syncFactors->execute($risk, $data->causes, $data->impacts, $data->causeTypes);

            return $risk;
        });
    }
}
