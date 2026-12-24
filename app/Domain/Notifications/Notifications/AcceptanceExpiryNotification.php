<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Treatments\Models\RiskTreatment;

// FR-RT-10: masa berlaku penerimaan risiko segera habis; hari negatif berarti sudah lewat.
class AcceptanceExpiryNotification extends RmsNotification
{
    public function __construct(
        public readonly RiskTreatment $treatment,
        public readonly int $daysLeft,
    ) {
    }

    public function kind(): string
    {
        return $this->daysLeft < 0 ? 'acceptance.expired' : 'acceptance.expiring';
    }

    public function title(): string
    {
        return __('notifications.acceptance_expiry.'.($this->daysLeft < 0 ? 'expired_title' : 'due_title'), ['risk' => $this->treatment->risk->code]);
    }

    public function body(): string
    {
        return __('notifications.acceptance_expiry.'.($this->daysLeft < 0 ? 'expired_body' : 'due_body'), [
            'risk' => $this->treatment->risk->code.' '.$this->treatment->risk->title,
            'date' => $this->treatment->valid_until?->format('d/m/Y'),
            'days' => abs($this->daysLeft),
        ]);
    }

    public function url(): string
    {
        return route('treatments.show', $this->treatment);
    }
}
