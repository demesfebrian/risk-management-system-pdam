<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use LogicException;

// FR-LE-05: penyelesaian dicatat dengan catatan wajib sebagai bukti tindak lanjut.
class CompleteIncidentActionAction
{
    public function execute(IncidentAction $action, string $note): IncidentAction
    {
        if ($action->isCompleted() || $action->incident->status !== IncidentStatus::Approved) {
            throw new LogicException('Tindakan ini sudah selesai atau insidennya sudah ditutup.');
        }

        $action->completed_at = Incident::today();
        $action->completion_note = $note;
        $action->save();

        return $action;
    }
}
