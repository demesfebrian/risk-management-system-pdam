<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Model;

// FR-NT-01 tugas: approver diberi tahu data yang menunggu, maker diberi tahu hasil keputusan.
class WorkflowNotification extends RmsNotification
{
    public const string AWAITING = 'awaiting';

    public function __construct(
        public readonly Approvable&Model $document,
        public readonly string $outcome,
        public readonly string $actorName,
        public readonly ?string $comment,
    ) {
    }

    public static function outcomeFor(ApprovalAction $action): ?string
    {
        return match ($action) {
            ApprovalAction::Approve => 'approved',
            ApprovalAction::Return => 'returned',
            ApprovalAction::Reject => 'rejected',
            default => null,
        };
    }

    public function kind(): string
    {
        return 'workflow.'.$this->outcome;
    }

    public function title(): string
    {
        return NotificationText::make('workflow.'.$this->outcome.'.title', ['type' => $this->typeLabel()]);
    }

    public function body(): string
    {
        $body = NotificationText::make('workflow.'.$this->outcome.'.body', [
            'actor' => $this->actorName,
            'type' => mb_strtolower($this->typeLabel()),
            'title' => $this->document->workflowTitle(),
        ]);

        return $this->comment !== null ? $body.' '.__('notifications.workflow.comment', ['comment' => $this->comment]) : $body;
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
