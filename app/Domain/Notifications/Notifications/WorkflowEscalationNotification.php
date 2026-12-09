<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Workflow\Contracts\Approvable;
use Illuminate\Database\Eloquent\Model;

// FR-WF-05, FR-NT-01: approval yang menunggu lebih dari N hari kerja diteruskan ke atasan atau Risk Admin.
class WorkflowEscalationNotification extends RmsNotification
{
    public function __construct(
        public readonly Approvable&Model $document,
        public readonly int $days,
        public readonly string $approverNames,
        public readonly string $unitName,
    ) {
    }

    public function kind(): string
    {
        return 'workflow.escalated';
    }

    public function title(): string
    {
        return NotificationText::make('workflow.escalated.title', ['type' => $this->typeLabel(), 'days' => (string) $this->days]);
    }

    public function body(): string
    {
        return NotificationText::make('workflow.escalated.body', [
            'type' => mb_strtolower($this->typeLabel()),
            'title' => $this->document->workflowTitle(),
            'days' => (string) $this->days,
            'approvers' => $this->approverNames,
            'unit' => $this->unitName,
        ]);
    }

    public function url(): string
    {
        return $this->document->workflowUrl();
    }

    private function typeLabel(): string
    {
        return __('workflow.inbox.types.'.$this->document->getMorphClass());
    }
}
