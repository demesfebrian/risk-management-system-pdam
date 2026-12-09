<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Actions;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Models\ApprovalDelegation;
use Carbon\CarbonImmutable;

class CreateApprovalDelegationAction
{
    public function execute(User $delegator, User $delegate, CarbonImmutable $startsOn, CarbonImmutable $endsOn, ?string $reason): ApprovalDelegation
    {
        return ApprovalDelegation::query()->create([
            'delegator_id' => $delegator->id,
            'delegate_id' => $delegate->id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'reason' => filled($reason) ? $reason : null,
        ]);
    }
}
