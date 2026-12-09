<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\IncidentAction;
use LogicException;

// Tindakan yang sudah selesai menjadi bukti penanganan sehingga tidak dapat dihapus.
class DeleteIncidentActionAction
{
    public function execute(IncidentAction $action): void
    {
        if ($action->isCompleted() || $action->incident->status !== IncidentStatus::Approved) {
            throw new LogicException('Tindakan yang sudah selesai atau insiden yang sudah ditutup tidak dapat dihapus.');
        }

        $action->delete();
    }
}
