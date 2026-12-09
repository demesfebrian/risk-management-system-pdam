<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Concerns;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasApprovals
{
    /**
     * @return MorphMany<Approval, $this>
     */
    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('id');
    }

    public function hasWorkflowHistory(): bool
    {
        return $this->approvals()->exists();
    }

    // BR-06: pembuat dan pengaju terakhir sama-sama dianggap maker.
    public function isMadeBy(User $user): bool
    {
        if ($this->makerId() === $user->id) {
            return true;
        }

        $submitterId = $this->approvals()
            ->where('action', ApprovalAction::Submit)
            ->reorder('id', 'desc')
            ->value('user_id');

        return $submitterId !== null && (int) $submitterId === $user->id;
    }
}
