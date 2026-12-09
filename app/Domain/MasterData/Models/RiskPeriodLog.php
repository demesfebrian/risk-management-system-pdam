<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\MasterData\Enums\PeriodLogAction;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $risk_period_id
 * @property ?int $user_id
 * @property PeriodLogAction $action
 * @property ?string $reason
 * @property ?string $ip_address
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read ?User $user
 */
#[Fillable(['risk_period_id', 'user_id', 'action', 'reason', 'ip_address'])]
class RiskPeriodLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => PeriodLogAction::class,
        ];
    }

    // BR-05: alasan pembukaan periode harus tetap tercatat.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('risk_period_logs bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('risk_period_logs bersifat append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
