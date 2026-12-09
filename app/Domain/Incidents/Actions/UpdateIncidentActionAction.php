<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\IncidentAction;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;

class UpdateIncidentActionAction
{
    public function execute(IncidentAction $action, string $description, int $picId, CarbonImmutable $dueDate): IncidentAction
    {
        if ($action->isCompleted() || $action->incident->status !== IncidentStatus::Approved) {
            throw new LogicException('Tindakan yang sudah selesai atau insiden yang sudah ditutup tidak dapat diubah.');
        }

        if (! $action->incident->picCandidates()->contains('id', $picId)) {
            throw new InvalidArgumentException('PIC harus akun aktif di unit insiden.');
        }

        $action->fill(['description' => $description, 'pic_id' => $picId, 'due_date' => $dueDate])->save();

        return $action;
    }
}
