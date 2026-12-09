<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Policies\AuditLogPolicy;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property ?int $user_id
 * @property ?string $username
 * @property AuditEvent $event
 * @property string $auditable_type
 * @property int $auditable_id
 * @property ?string $auditable_label
 * @property ?array<string, mixed> $old_values
 * @property ?array<string, mixed> $new_values
 * @property ?string $ip_address
 * @property ?string $user_agent
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read ?User $user
 */
#[Fillable([
    'user_id', 'username', 'event', 'auditable_type', 'auditable_id', 'auditable_label',
    'old_values', 'new_values', 'ip_address', 'user_agent',
])]
#[UsePolicy(AuditLogPolicy::class)]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    // FR-AT-03: log tidak dapat diubah atau dihapus oleh siapa pun.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('audit_logs bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('audit_logs bersifat append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nama field yang berubah, gabungan nilai lama dan baru, dalam urutan kemunculan.
     *
     * @return list<string>
     */
    public function changedFields(): array
    {
        return array_values(array_unique([
            ...array_keys($this->old_values ?? []),
            ...array_keys($this->new_values ?? []),
        ]));
    }
}
