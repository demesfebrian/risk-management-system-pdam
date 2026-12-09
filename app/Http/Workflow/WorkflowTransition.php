<?php

declare(strict_types=1);

namespace App\Http\Workflow;

use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RejectAction;
use App\Domain\Workflow\Actions\RequestRevisionAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\InvalidWorkflowTransitionException;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\SelfApprovalException;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Illuminate\Database\Eloquent\Model;

// FR-WF-02: menjalankan aksi persetujuan dan menerjemahkan penolakan domain menjadi pesan untuk pengguna.
final class WorkflowTransition
{
    /** Nama ability Policy per aksi. */
    public const array ABILITIES = [
        'submit' => 'submit',
        'approve' => 'approve',
        'return' => 'sendBack',
        'reject' => 'reject',
        'revise' => 'revise',
    ];

    public function __construct(
        private readonly SubmitForApprovalAction $submit,
        private readonly ApproveAction $approve,
        private readonly ReturnToMakerAction $return,
        private readonly RejectAction $reject,
        private readonly RequestRevisionAction $revise,
    ) {
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function run(Approvable&Model $document, User $actor, ApprovalAction $action, ?string $comment): array
    {
        try {
            match ($action) {
                ApprovalAction::Submit => $this->submit->execute($document, $actor, $comment),
                ApprovalAction::Approve => $this->approve->execute($document, $actor, $comment),
                ApprovalAction::Return => $this->return->execute($document, $actor, (string) $comment),
                ApprovalAction::Reject => $this->reject->execute($document, $actor, (string) $comment),
                ApprovalAction::Revise => $this->revise->execute($document, $actor, (string) $comment),
            };
        } catch (PeriodClosedException) {
            return ['ok' => false, 'message' => __('workflow.errors.period_closed')];
        } catch (SelfApprovalException) {
            return ['ok' => false, 'message' => __('workflow.errors.self_approval')];
        } catch (NotApproverException) {
            abort(403);
        } catch (WorkflowBlockedException $blocked) {
            return ['ok' => false, 'message' => $blocked->userMessage()];
        } catch (InvalidWorkflowTransitionException) {
            $document->refresh();

            return ['ok' => false, 'message' => __('workflow.errors.stale')];
        }

        // Persetujuan tahap awal pada dokumen bertahap meneruskannya ke approver berikutnya, bukan menyelesaikannya.
        $forwarded = $action === ApprovalAction::Approve && $document->workflowState() === WorkflowState::Submitted;

        return ['ok' => true, 'message' => __($forwarded ? 'workflow.flash.forwarded' : 'workflow.flash.'.$action->value)];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function commentRules(ApprovalAction $action, string $field): array
    {
        return [$field => [$action->requiresComment() ? 'required' : 'nullable', 'string', 'max:2000']];
    }
}
