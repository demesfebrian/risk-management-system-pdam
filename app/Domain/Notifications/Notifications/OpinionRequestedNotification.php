<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Treatments\Models\RiskTreatment;

// FR-RT-08: meminta pendapat, bukan persetujuan; tanpa pemberi pendapat, Risk Admin diminta menunjuknya.
class OpinionRequestedNotification extends RmsNotification
{
    public function __construct(
        public readonly RiskTreatment $treatment,
        public readonly bool $hasGiver,
    ) {
    }

    public function kind(): string
    {
        return $this->hasGiver ? 'acceptance.opinion' : 'acceptance.opinion_unassigned';
    }

    public function title(): string
    {
        return __('notifications.acceptance_opinion.'.($this->hasGiver ? 'title' : 'unassigned_title'), ['risk' => $this->treatment->risk->code]);
    }

    public function body(): string
    {
        return __('notifications.acceptance_opinion.'.($this->hasGiver ? 'body' : 'unassigned_body'), ['risk' => $this->treatment->risk->workflowTitle()]);
    }

    public function url(): string
    {
        return $this->hasGiver ? route('treatments.show', $this->treatment) : route('master-data.risk-team');
    }
}
