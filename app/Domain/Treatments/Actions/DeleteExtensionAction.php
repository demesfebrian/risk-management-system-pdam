<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Models\TreatmentExtension;
use LogicException;

class DeleteExtensionAction
{
    public function execute(TreatmentExtension $extension): void
    {
        if (! $extension->status->isEditable() || $extension->hasWorkflowHistory()) {
            throw new LogicException('Permintaan perpanjangan yang sudah pernah diajukan tidak dapat dihapus.');
        }

        $extension->delete();
    }
}
