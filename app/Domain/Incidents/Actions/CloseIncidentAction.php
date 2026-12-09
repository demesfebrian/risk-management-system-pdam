<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Exceptions\IncidentHasOpenActionsException;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

// FR-LE-05: ditutup verifikator setelah semua tindakan korektif selesai; insiden tertutup tidak dapat dibuka lagi.
class CloseIncidentAction
{
    public function execute(Incident $incident, User $actor, ?string $note): Incident
    {
        return DB::transaction(function () use ($incident, $actor, $note): Incident {
            $locked = Incident::query()->whereKey($incident->id)->lockForUpdate()->firstOrFail();
            $incident->setRawAttributes($locked->getAttributes(), true);

            if ($incident->status !== IncidentStatus::Approved || $incident->verifier_id !== $actor->id) {
                throw new LogicException("Insiden {$incident->code} tidak dapat ditutup oleh pengguna ini.");
            }

            if ($incident->hasOpenActions()) {
                throw new IncidentHasOpenActionsException();
            }

            $incident->status = IncidentStatus::Closed;
            $incident->closed_at = Incident::today();
            $incident->closed_by = $actor->id;
            $incident->closing_note = $note;
            $incident->save();

            return $incident;
        });
    }
}
