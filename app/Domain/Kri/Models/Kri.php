<?php

declare(strict_types=1);

namespace App\Domain\Kri\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Policies\KriPolicy;
use Database\Factories\KriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ?string $description
 * @property string $unit
 * @property KriFrequency $frequency
 * @property KriDirection $direction
 * @property ?string $source
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
#[Fillable(['code', 'name', 'description', 'unit', 'frequency', 'direction', 'source', 'is_active'])]
#[UseFactory(KriFactory::class)]
#[UsePolicy(KriPolicy::class)]
class Kri extends Model
{
    use Auditable;

    /** @use HasFactory<KriFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'frequency' => KriFrequency::class,
            'direction' => KriDirection::class,
            'is_active' => 'boolean',
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->code.' · '.$this->name;
    }

    /**
     * @return HasMany<RiskKri, $this>
     */
    public function riskKris(): HasMany
    {
        return $this->hasMany(RiskKri::class);
    }
}
