<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Policies\ApprovalDelegationPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $delegator_id
 * @property int $delegate_id
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property ?string $reason
 * @property ?\Illuminate\Support\Carbon $revoked_at
 * @property ?int $revoked_by
 * @property-read User $delegator
 * @property-read User $delegate
 */
#[Fillable(['delegator_id', 'delegate_id', 'starts_on', 'ends_on', 'reason'])]
#[UsePolicy(ApprovalDelegationPolicy::class)]
class ApprovalDelegation extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'revoked_at' => 'datetime',
        ];
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('app.display_timezone'))->startOfDay();
    }

    /**
     * Delegasi yang berlaku pada tanggal tertentu (bawaan: hari ini), termasuk hari mulai dan hari akhir.
     *
     * @param  Builder<ApprovalDelegation>  $query
     */
    public function scopeActive(Builder $query, ?CarbonImmutable $on = null): void
    {
        $date = ($on ?? self::today())->toDateString();

        $query->whereNull('revoked_at')->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date);
    }

    public function status(): string
    {
        $today = self::today();

        return match (true) {
            $this->revoked_at !== null => 'revoked',
            $this->ends_on->lt($today) => 'ended',
            $this->starts_on->gt($today) => 'scheduled',
            default => 'active',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this->status(), ['active', 'scheduled'], true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    public function auditLabel(): ?string
    {
        return $this->delegator_id.' > '.$this->delegate_id;
    }
}
