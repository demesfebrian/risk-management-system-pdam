<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Support;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasApprovalSteps;
use App\Domain\Workflow\Contracts\HasWorkflowHooks;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Events\WorkflowTransitioned;
use App\Domain\Workflow\Exceptions\InvalidWorkflowTransitionException;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\SelfApprovalException;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// Inti transisi yang dipakai semua Action workflow. Perubahan status dicatat di audit_logs oleh model (FR-AT-01)
// dan di approvals sebagai riwayat persetujuan (FR-WF-03), dalam satu transaksi.
class WorkflowTransition
{
    public function apply(Approvable&Model $document, ApprovalAction $action, User $actor, ?string $comment): Approval
    {
        $comment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        if ($action->requiresComment() && $comment === null) {
            throw new InvalidArgumentException("Aksi {$action->value} wajib disertai komentar.");
        }

        return DB::transaction(function () use ($document, $action, $actor, $comment): Approval {
            // Dikunci agar dua approver atau dua klik tidak memproses status yang sama dua kali.
            $locked = $document->newQuery()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
            $document->setRawAttributes($locked->getAttributes(), true);

            $from = $document->workflowState();

            if ($from === null || ! in_array($from, $action->allowedFrom(), true)) {
                throw new InvalidWorkflowTransitionException($action, $from);
            }

            if ($action->isApproverAction()) {
                if (! self::isCurrentApprover($document, $actor)) {
                    throw new NotApproverException();
                }

                if ($document->isMadeBy($actor)) {
                    throw new SelfApprovalException();
                }
            }

            $document->ensureWorkflowOpen();

            if ($document instanceof HasWorkflowHooks) {
                $document->beforeWorkflowTransition($action, $actor);
            }

            $step = $document instanceof HasApprovalSteps ? $document->currentApprovalStep() : 1;

            if ($action === ApprovalAction::Approve && $document instanceof HasApprovalSteps && $step < $document->approvalStepCount()) {
                $to = WorkflowState::Submitted;
                $document->advanceApprovalStep();
            } else {
                $to = $action->resultingState();
                $document->applyWorkflowState($to);
            }

            $document->save();

            if ($document instanceof HasWorkflowHooks) {
                $document->afterWorkflowTransition($action, $actor);
            }

            $approval = $document->approvals()->create([
                'step' => $step,
                'action' => $action,
                'from_status' => $from,
                'to_status' => $to,
                'comment' => $comment,
                'user_id' => $actor->id,
            ]);

            WorkflowTransitioned::dispatch($document, $approval, $actor);

            return $approval;
        });
    }

    public static function isCurrentApprover(Approvable $document, User $actor): bool
    {
        return $document instanceof HasApprovalSteps
            ? $document->isApproverForCurrentStep($actor)
            : Delegations::actsFor($actor, $document->approverId());
    }
}
