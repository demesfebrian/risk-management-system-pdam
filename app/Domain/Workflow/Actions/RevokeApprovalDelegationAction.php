<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Actions;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Models\ApprovalDelegation;

class RevokeApprovalDelegationAction
{
    public function execute(ApprovalDelegation $delegation, User $actor): void
    {
        $delegation->revoked_at = now();
        $delegation->revoked_by = $actor->id;
        $delegation->save();
    }
}
