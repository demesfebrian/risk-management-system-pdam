<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Models\Incident;
use LogicException;

// BR-04: hanya Draft atau yang dikembalikan verifikator. Kode tetap walau unit diganti, agar rujukan tidak berubah.
class UpdateIncidentAction
{
    public function execute(Incident $incident, IncidentData $data): Incident
    {
        if (! $incident->status->isEditable()) {
            throw new LogicException("Insiden {$incident->code} tidak dapat diubah pada status ini.");
        }

        EnsureValidIncident::check($data, $incident->creator);

        $incident->fill($data->toAttributes());
        $incident->net_loss = $data->netLoss();
        $incident->save();

        return $incident;
    }
}
