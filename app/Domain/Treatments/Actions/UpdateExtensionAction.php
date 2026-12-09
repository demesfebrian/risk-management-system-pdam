<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Models\TreatmentExtension;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;

class UpdateExtensionAction
{
    public function execute(TreatmentExtension $extension, CarbonImmutable $requestedDueDate, string $reason): TreatmentExtension
    {
        if (! $extension->status->isEditable()) {
            throw new LogicException('Permintaan perpanjangan yang sudah diajukan atau diproses tidak dapat diubah.');
        }

        $currentDue = $extension->treatment->due_date;

        if ($currentDue === null || ! $requestedDueDate->greaterThan($currentDue)) {
            throw new InvalidArgumentException('Tenggat baru harus lebih lambat dari tenggat saat ini.');
        }

        $extension->fill(['requested_due_date' => $requestedDueDate->toDateString(), 'reason' => $reason])->save();

        return $extension;
    }
}
