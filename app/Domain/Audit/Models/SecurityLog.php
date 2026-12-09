<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property ?int $user_id
 * @property ?int $actor_id
 * @property ?string $username
 * @property SecurityEvent $event
 * @property ?string $ip_address
 * @property ?string $user_agent
 * @property \Illuminate\Support\Carbon $created_at
 */
class SecurityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor_id', 'username', 'event', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'event' => SecurityEvent::class,
        ];
    }

    // FR-AT-03: log tidak dapat diubah atau dihapus oleh siapa pun.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('security_logs bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('security_logs bersifat append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
