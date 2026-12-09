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
 * @property int $position
 */
#[Fillable(['description', 'position'])]
class RiskImpact extends Model
{
    use Auditable;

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
