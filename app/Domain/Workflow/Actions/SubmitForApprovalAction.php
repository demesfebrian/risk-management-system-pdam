<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Actions;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Models\Approval;
use App\Domain\Workflow\Support\WorkflowTransition;
use Illuminate\Database\Eloquent\Model;

// FR-WF-01, FR-WF-02: maker mengajukan Draft atau data yang dikembalikan ke approver.
class SubmitForApprovalAction
{
    public function __construct(private readonly WorkflowTransition $transition)
    {
    }

    public function execute(Approvable&Model $document, User $actor, ?string $comment = null): Approval
    {
        return $this->transition->apply($document, ApprovalAction::Submit, $actor, $comment);
    }
}
