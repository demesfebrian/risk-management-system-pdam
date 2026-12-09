<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Exceptions;

use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use LogicException;

class InvalidWorkflowTransitionException extends LogicException
{
    public function __construct(public readonly ApprovalAction $action, public readonly ?WorkflowState $state)
    {
        parent::__construct("Aksi {$action->value} tidak dapat dilakukan pada status ".($state->value ?? 'di luar alur persetujuan').'.');
    }
}
