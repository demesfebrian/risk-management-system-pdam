<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Events;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

// Dikirim setelah transaksi selesai agar notifikasi tidak terkirim untuk transisi yang dibatalkan.
class WorkflowTransitioned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Approvable&Model $document,
        public readonly Approval $approval,
        public readonly User $actor,
    ) {
    }
}
