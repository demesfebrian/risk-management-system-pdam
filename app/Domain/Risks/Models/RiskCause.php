<?php

declare(strict_types=1);

namespace App\Domain\Risks\Models;

use App\Domain\Audit\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $risk_id
 * @property string $description
 * @property ?string $controllability
 * @property int $position
 */
#[Fillable(['description', 'position', 'controllability'])]
class RiskCause extends Model
{
    use Auditable;

    /** C = dapat dikendalikan, UC = tidak dapat dikendalikan. */
    public const array CONTROLLABILITY = ['C', 'UC'];

    public function auditLabel(): ?string
    {
        return Str::limit($this->description, 80);
    }

    /**
     * @return BelongsTo<Risk, $this>
     */
    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }
}
