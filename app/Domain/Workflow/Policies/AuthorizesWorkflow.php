<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasApprovalSteps;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Support\Delegations;

// Dipakai policy setiap dokumen yang melewati persetujuan (FR-WF-01). Aturan yang sama dijaga ulang di WorkflowTransition.
trait AuthorizesWorkflow
{
    public function submit(User $actor, Approvable $document): bool
    {
        return $this->canActAsMaker($actor, $document, ApprovalAction::Submit);
    }

    public function revise(User $actor, Approvable $document): bool
    {
        return $this->canActAsMaker($actor, $document, ApprovalAction::Revise);
    }

    public function approve(User $actor, Approvable $document): bool
    {
        return $this->canActAsApprover($actor, $document, ApprovalAction::Approve);
    }

    public function sendBack(User $actor, Approvable $document): bool
    {
        return $this->canActAsApprover($actor, $document, ApprovalAction::Return);
    }

    public function reject(User $actor, Approvable $document): bool
    {
        return $this->canActAsApprover($actor, $document, ApprovalAction::Reject);
    }

    private function canActAsMaker(User $actor, Approvable $document, ApprovalAction $action): bool
    {
        return $actor->can(Permission::RisksManage->value)
            && $actor->canAccessOrgUnit($document->workflowOrgUnitId())
            && $this->allows($document, $action);
    }

    // BR-06: approver yang tercatat di dokumen, dan bukan pembuat atau pengajunya.
    private function canActAsApprover(User $actor, Approvable $document, ApprovalAction $action): bool
    {
        $isApprover = $document instanceof HasApprovalSteps
            ? $document->isApproverForCurrentStep($actor)
            : $actor->can(Permission::RisksApprove->value) && Delegations::actsFor($actor, $document->approverId());

        return $isApprover
            && $this->allows($document, $action)
            && ! $document->isMadeBy($actor);
    }

    private function allows(Approvable $document, ApprovalAction $action): bool
    {
        $state = $document->workflowState();

        return $state !== null
            && in_array($state, $action->allowedFrom(), true)
            && ! $document->isWorkflowLocked();
    }
}
