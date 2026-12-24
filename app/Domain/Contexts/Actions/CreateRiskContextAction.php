<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Actions;

use App\Domain\Contexts\Data\RiskContextData;
use App\Domain\Contexts\Exceptions\RiskContextExistsException;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\EnsureValidRiskOwner;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

// FR-CTX-01, FR-CTX-02: satu konteks per unit per periode, dimulai sebagai Draft.
class CreateRiskContextAction
{
    public function __construct(private readonly SyncRiskContextRowsAction $syncRows)
    {
    }

    public function execute(OrgUnit $unit, RiskPeriod $period, RiskContextData $data, User $creator): RiskContext
    {
        $period->ensureOpen();
        EnsureValidRiskOwner::check($data->ownerId, $unit);

        return DB::transaction(function () use ($unit, $period, $data, $creator): RiskContext {
            // Dikunci agar dua penyimpanan bersamaan tidak membuat dua konteks untuk unit dan periode yang sama.
            $exists = RiskContext::query()
                ->where('org_unit_id', $unit->id)
                ->where('risk_period_id', $period->id)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new RiskContextExistsException();
            }

            $context = new RiskContext();
            $context->forceFill([
                'org_unit_id' => $unit->id,
                'risk_period_id' => $period->id,
                'owner_id' => $data->ownerId,
                'created_by' => $creator->id,
            ])->save();

            $this->syncRows->execute($context, $data);

            return $context;
        });
    }
}
