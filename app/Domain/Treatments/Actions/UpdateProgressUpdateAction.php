<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Data\ProgressDetails;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use InvalidArgumentException;
use LogicException;

class UpdateProgressUpdateAction
{
    public function execute(TreatmentProgressUpdate $update, int $progress, string $note, ProgressDetails $details = new ProgressDetails()): TreatmentProgressUpdate
    {
        if (! $update->status->isEditable()) {
            throw new LogicException('Update progres yang sudah diajukan atau diproses tidak dapat diubah.');
        }

        if ($progress < 0 || $progress > 100) {
            throw new InvalidArgumentException('Progres harus 0 sampai 100.');
        }

        $update->fill(['progress' => $progress, 'note' => $note, ...$details->toArray()])->save();

        return $update;
    }
}
