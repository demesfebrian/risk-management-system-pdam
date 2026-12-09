<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Models\RiskTreatment;
use LogicException;

// Rencana yang pernah diajukan menjadi bagian dari jejak persetujuan (FR-WF-03) sehingga tidak dihapus.
class DeleteTreatmentAction
{
    public function execute(RiskTreatment $treatment): void
    {
        if (! $treatment->status->isEditable() || $treatment->hasWorkflowHistory()) {
            throw new LogicException('Rencana mitigasi yang sudah pernah diajukan tidak dapat dihapus.');
        }

        $treatment->delete();
    }
}
