<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;

// FR-LE-05.
class AddIncidentActionAction
{
    public function execute(Incident $incident, string $description, int $picId, CarbonImmutable $dueDate, User $actor): IncidentAction
    {
        if ($incident->status !== IncidentStatus::Approved) {
            throw new LogicException('Tindakan korektif hanya dicatat untuk insiden yang sudah diverifikasi dan belum ditutup.');
        }

        if (! $incident->picCandidates()->contains('id', $picId)) {
            throw new InvalidArgumentException('PIC harus akun aktif di unit insiden.');
        }

        $action = new IncidentAction(['description' => $description, 'pic_id' => $picId, 'due_date' => $dueDate]);
        $action->incident_id = $incident->id;
        $action->created_by = $actor->id;
        $action->save();

        return $action;
    }
}
