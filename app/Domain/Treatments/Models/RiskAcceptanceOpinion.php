<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Treatments\Enums\OpinionCapacity;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_treatment_id
 * @property string $opinion
 * @property OpinionCapacity $capacity
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read RiskTreatment $treatment
 * @property-read User $user
 */
#[Fillable(['opinion', 'capacity', 'user_id'])]
class RiskAcceptanceOpinion extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['capacity' => OpinionCapacity::class];
    }

    public function auditLabel(): ?string
    {
        return $this->treatment->workflowTitle();
    }

    /**
     * @return BelongsTo<RiskTreatment, $this>
     */
    public function treatment(): BelongsTo
    {
        return $this->belongsTo(RiskTreatment::class, 'risk_treatment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
