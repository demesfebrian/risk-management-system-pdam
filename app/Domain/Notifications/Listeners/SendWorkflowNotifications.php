<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Notifications\Notifications\WorkflowNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\HasApprovalSteps;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Events\WorkflowTransitioned;
use App\Domain\Workflow\Support\Delegations;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

// FR-NT-01: diajukan atau diteruskan ke tahap berikutnya -> approver; diputuskan -> maker.
class SendWorkflowNotifications
{
    public function handle(WorkflowTransitioned $event): void
    {
        $document = $event->document;

        if ($document->workflowState() === WorkflowState::Submitted) {
            $outcome = WorkflowNotification::AWAITING;
            $recipients = $document instanceof HasApprovalSteps
                ? $document->approversForCurrentStep()
                : Delegations::withDelegates(Recipients::byIds([$document->approverId()]));
        } else {
            $outcome = WorkflowNotification::outcomeFor($event->approval->action);
            $recipients = $outcome !== null ? Recipients::byIds([$document->makerId()]) : new Collection();
        }

        // Pelaku tidak diberi tahu tentang tindakannya sendiri, dan maker bukan approver datanya sendiri (BR-06).
        $recipients = $recipients->reject(fn (User $user): bool => $user->id === $event->actor->id
            || ($outcome === WorkflowNotification::AWAITING && $user->id === $document->makerId()));

        if ($outcome === null || $recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new WorkflowNotification($document, $outcome, $event->actor->name, $event->approval->comment));
    }
}
