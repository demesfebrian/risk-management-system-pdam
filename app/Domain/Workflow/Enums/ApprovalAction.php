<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Enums;

// FR-WF-02. Revise membuka kembali data Approved sebagai Draft untuk diajukan ulang (BR-04).
enum ApprovalAction: string
{
    case Submit = 'submit';
    case Approve = 'approve';
    case Return = 'return';
    case Reject = 'reject';
    case Revise = 'revise';

    public function label(): string
    {
        return __('workflow.actions.'.$this->value);
    }

    /**
     * @return list<WorkflowState>
     */
    public function allowedFrom(): array
    {
        return match ($this) {
            self::Submit => [WorkflowState::Draft, WorkflowState::Returned],
            self::Approve, self::Return, self::Reject => [WorkflowState::Submitted],
            self::Revise => [WorkflowState::Approved],
        };
    }

    public function resultingState(): WorkflowState
    {
        return match ($this) {
            self::Submit => WorkflowState::Submitted,
            self::Approve => WorkflowState::Approved,
            self::Return => WorkflowState::Returned,
            self::Reject => WorkflowState::Rejected,
            self::Revise => WorkflowState::Draft,
        };
    }

    // Return diwajibkan BRD (FR-WF-02); Reject karena final, dan Revise sebagai alasan membuka data Approved (BR-04).
    public function requiresComment(): bool
    {
        return in_array($this, [self::Return, self::Reject, self::Revise], true);
    }

    public function isApproverAction(): bool
    {
        return in_array($this, [self::Approve, self::Return, self::Reject], true);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Submit, self::Revise => 'info',
            self::Approve => 'success',
            self::Return => 'warning',
            self::Reject => 'danger',
        };
    }
}
