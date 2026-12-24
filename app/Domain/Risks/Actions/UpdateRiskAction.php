<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Models\Risk;
use Illuminate\Support\Facades\DB;
use LogicException;

// Kode tidak berubah walau unit diganti, karena kode sudah dipakai sebagai rujukan sejak dibuat.
class UpdateRiskAction
{
    public function __construct(private readonly SyncRiskFactorsAction $syncFactors)
    {
    }

    public function execute(Risk $risk, RiskData $data): Risk
    {
        // BR-04: hanya Draft yang dapat diubah langsung.
        if (! $risk->status->isEditable()) {
            throw new LogicException("Risiko {$risk->code} berstatus {$risk->status->value} dan tidak dapat diubah langsung.");
        }

        EnsureValidRiskOwner::check($data->ownerId, OrgUnit::findOrFail($data->orgUnitId));

        return DB::transaction(function () use ($risk, $data): Risk {
            $risk->fill($data->toAttributes())->save();
            $this->syncFactors->execute($risk, $data->causes, $data->impacts, $data->causeTypes);

            return $risk;
        });
    }
}
