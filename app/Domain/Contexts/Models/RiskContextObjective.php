<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Contexts\Enums\ObjectiveSource;
use App\Domain\Risks\Models\Risk;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $risk_context_id
 * @property string $description
 * @property string $target
 * @property ?string $measure_unit
 * @property ObjectiveSource $source
 * @property int $position
 * @property-read RiskContext $context
 */
#[Fillable(['description', 'target', 'measure_unit', 'source', 'position'])]
class RiskContextObjective extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['source' => ObjectiveSource::class];
    }

    public function auditLabel(): ?string
    {
        return Str::limit($this->description, 80);
    }

    public function summary(): string
    {
        return "{$this->description} ({$this->targetLabel()})";
    }

    public function targetLabel(): string
    {
        return trim($this->target.' '.$this->measure_unit);
    }

    /**
     * @return BelongsTo<RiskContext, $this>
     */
    public function context(): BelongsTo
    {
        return $this->belongsTo(RiskContext::class, 'risk_context_id');
    }

    /**
     * @return HasMany<Risk, $this>
     */
    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }
}
