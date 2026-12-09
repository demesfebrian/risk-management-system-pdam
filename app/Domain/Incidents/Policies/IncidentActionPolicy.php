<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Policies;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Users\Models\User;

class IncidentActionPolicy
{
    public function update(User $actor, IncidentAction $action): bool
    {
        return ! $action->isCompleted() && $actor->can('manageActions', $action->incident);
    }

    public function delete(User $actor, IncidentAction $action): bool
    {
        return $this->update($actor, $action);
    }

    // PIC boleh menyelesaikan tindakannya sendiri walau bukan pelapor.
    public function complete(User $actor, IncidentAction $action): bool
    {
        return ! $action->isCompleted()
            && $action->incident->status === IncidentStatus::Approved
            && ($action->pic_id === $actor->id || $actor->can('manageActions', $action->incident));
    }
}
