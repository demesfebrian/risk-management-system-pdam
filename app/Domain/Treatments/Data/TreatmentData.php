<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Data;

use App\Domain\Treatments\Enums\TreatmentResponse;
use Carbon\CarbonImmutable;

final readonly class TreatmentData
{
    public function __construct(
        public TreatmentResponse $response,
        public string $actionPlan,
        public ?int $picId,
        public ?CarbonImmutable $startDate,
        public ?CarbonImmutable $dueDate,
        public ?string $budget,
        public ?string $expectedOutput,
        public ?CarbonImmutable $validUntil = null,
        public ?string $optionsConsidered = null,
        public ?string $ongoingControls = null,
        public ?string $monitoredKris = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        // Risk acceptance tidak punya rencana aksi, sehingga isian rencana aksi dikosongkan.
        if (! $this->response->requiresActionPlan()) {
            return [
                'response' => $this->response,
                'action_plan' => $this->actionPlan,
                'pic_id' => null,
                'start_date' => null,
                'due_date' => null,
                'budget' => null,
                'expected_output' => null,
                'valid_until' => $this->validUntil?->toDateString(),
                'options_considered' => $this->optionsConsidered,
                'ongoing_controls' => $this->ongoingControls,
                'monitored_kris' => $this->monitoredKris,
            ];
        }

        return [
            'response' => $this->response,
            'action_plan' => $this->actionPlan,
            'pic_id' => $this->picId,
            'start_date' => $this->startDate?->toDateString(),
            'due_date' => $this->dueDate?->toDateString(),
            'budget' => $this->budget,
            'expected_output' => $this->expectedOutput,
            'valid_until' => null,
            'options_considered' => null,
            'ongoing_controls' => null,
            'monitored_kris' => null,
        ];
    }
}
