<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Incidents\Policies\IncidentActionPolicy;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * FR-LE-05: tindakan korektif atas insiden yang sudah diverifikasi.
 *
 * @property int $id
 * @property int $incident_id
 * @property string $description
 * @property int $pic_id
 * @property CarbonImmutable $due_date
 * @property ?CarbonImmutable $completed_at
 * @property ?string $completion_note
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Incident $incident
 * @property-read User $pic
 */
#[Fillable(['description', 'pic_id', 'due_date'])]
#[UsePolicy(IncidentActionPolicy::class)]
class IncidentAction extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'due_date' => 'immutable_date',
            'completed_at' => 'immutable_date',
        ];
    }

    public function auditLabel(): ?string
    {
        return Str::limit(Str::squish($this->description), 80);
    }

    /**
     * @return BelongsTo<Incident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isOverdue(?CarbonImmutable $today = null): bool
    {
        return ! $this->isCompleted() && ($today ?? Incident::today())->greaterThan($this->due_date);
    }
}
