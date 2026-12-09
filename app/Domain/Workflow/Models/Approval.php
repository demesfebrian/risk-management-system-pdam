<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Models;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * @property int $id
 * @property string $approvable_type
 * @property int $approvable_id
 * @property int $step
 * @property ApprovalAction $action
 * @property WorkflowState $from_status
 * @property WorkflowState $to_status
 * @property ?string $comment
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read User $user
 * @property-read Model $approvable
 */
#[Fillable(['step', 'action', 'from_status', 'to_status', 'comment', 'user_id'])]
class Approval extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'action' => ApprovalAction::class,
            'from_status' => WorkflowState::class,
            'to_status' => WorkflowState::class,
        ];
    }

    // FR-WF-03 dan BR-06: riwayat persetujuan tidak dapat diubah atau dihapus.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('approvals bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('approvals bersifat append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }
}
