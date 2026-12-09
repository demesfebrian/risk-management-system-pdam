<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Models\Incident;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

// FR-LE-01, FR-LE-02: laporan dimulai sebagai Draft lalu diajukan ke verifikator.
class CreateIncidentAction
{
    public function __construct(private readonly GenerateIncidentCodeAction $generateCode)
    {
    }

    public function execute(IncidentData $data, User $reporter): Incident
    {
        EnsureValidIncident::check($data, $reporter);

        return DB::transaction(function () use ($data, $reporter): Incident {
            $incident = new Incident($data->toAttributes());
            $incident->code = $this->generateCode->execute(OrgUnit::findOrFail($data->orgUnitId), $data->discoveredAt->year);
            $incident->net_loss = $data->netLoss();
            $incident->created_by = $reporter->id;
            $incident->save();

            return $incident;
        });
    }
}
