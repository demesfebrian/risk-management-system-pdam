<?php

declare(strict_types=1);

namespace App\Domain\Risks\Models;

use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Policies\RiskImportPolicy;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan proses impor, bukan data risiko; risiko yang dibuat dicatat di audit trail masing-masing.
 *
 * @property int $id
 * @property int $user_id
 * @property string $original_name
 * @property RiskImportStatus $status
 * @property int $row_count
 * @property ?list<array<string, mixed>> $payload
 * @property ?list<string> $created_codes
 * @property ?string $error
 * @property ?string $ip_address
 * @property ?string $user_agent
 * @property ?\Illuminate\Support\Carbon $started_at
 * @property ?\Illuminate\Support\Carbon $finished_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'original_name', 'status', 'row_count', 'payload', 'created_codes', 'error', 'ip_address', 'user_agent', 'started_at', 'finished_at'])]
#[UsePolicy(RiskImportPolicy::class)]
class RiskImport extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RiskImportStatus::class,
            'payload' => 'array',
            'created_codes' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
