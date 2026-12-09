<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Treatments\Models\RiskTreatment;

// FR-RT-05: pengingat tenggat rencana aksi; hari negatif berarti sudah lewat tenggat.
class TreatmentDueNotification extends RmsNotification
{
    public function __construct(
        public readonly RiskTreatment $treatment,
        public readonly int $daysLeft,
    ) {
    }

    public function kind(): string
    {
        return $this->daysLeft < 0 ? 'treatment.overdue' : 'treatment.due';
    }

    public function title(): string
    {
        return $this->daysLeft < 0
            ? __('notifications.treatment_due.overdue_title', ['risk' => $this->treatment->risk->code])
            : trans_choice('notifications.treatment_due.due_title', $this->daysLeft, ['risk' => $this->treatment->risk->code, 'days' => $this->daysLeft]);
    }

    public function body(): string
    {
        $replace = [
            'title' => $this->treatment->workflowTitle(),
            'date' => $this->treatment->due_date?->format('d/m/Y'),
            'days' => abs($this->daysLeft),
            'progress' => $this->treatment->progress,
        ];

        return $this->daysLeft < 0
            ? __('notifications.treatment_due.overdue_body', $replace)
            : trans_choice('notifications.treatment_due.due_body', $this->daysLeft, $replace);
    }

    public function url(): string
    {
        return route('treatments.show', $this->treatment);
    }
}
