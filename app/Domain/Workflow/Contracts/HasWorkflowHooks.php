<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Contracts;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\ApprovalAction;

// Opsional bagi dokumen Approvable yang punya syarat atau efek tambahan, dipanggil di dalam transaksi transisi.
interface HasWorkflowHooks
{
    // Lempar WorkflowBlockedException bila syarat dokumen belum terpenuhi.
    public function beforeWorkflowTransition(ApprovalAction $action, User $actor): void;

    public function afterWorkflowTransition(ApprovalAction $action, User $actor): void;
}
