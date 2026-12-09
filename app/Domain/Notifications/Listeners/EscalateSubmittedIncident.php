<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Incidents\Actions\EscalateIncidentAction;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Events\WorkflowTransitioned;

// Pengajuan ulang setelah dikembalikan ikut diperiksa, sehingga kerugian yang dinaikkan saat perbaikan tetap tereskalasi.
class EscalateSubmittedIncident
{
    public function __construct(private readonly EscalateIncidentAction $escalate)
    {
    }

    public function handle(WorkflowTransitioned $event): void
    {
        if ($event->document instanceof Incident && $event->approval->action === ApprovalAction::Submit) {
            $this->escalate->execute($event->document);
        }
    }
}
