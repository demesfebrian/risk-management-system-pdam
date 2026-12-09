<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\Notifications\Support\NotificationText;

// FR-LE-06, FR-NT-01.
class IncidentEscalationNotification extends RmsNotification
{
    public function __construct(
        public readonly Incident $incident,
        public readonly string $threshold,
    ) {
    }

    public function kind(): string
    {
        return 'incident.escalated';
    }

    public function title(): string
    {
        return NotificationText::make('incident_escalated.title', [
            'code' => $this->incident->code,
            'loss' => Rupiah::format($this->incident->actual_loss),
        ]);
    }

    public function body(): string
    {
        $this->incident->loadMissing('orgUnit');

        return NotificationText::make('incident_escalated.body', [
            'code' => $this->incident->code,
            'title' => $this->incident->title,
            'unit' => $this->incident->orgUnit->name,
            'loss' => Rupiah::format($this->incident->actual_loss),
            'threshold' => Rupiah::format($this->threshold),
            'status' => $this->incident->status->label(),
        ]);
    }

    public function url(): string
    {
        return route('incidents.show', $this->incident);
    }
}
