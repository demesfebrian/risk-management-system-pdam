<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Incidents\Policies\IncidentTypePolicy;
use Database\Factories\IncidentTypeFactory;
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
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
#[Fillable(['code', 'name', 'description', 'is_active'])]
#[UseFactory(IncidentTypeFactory::class)]
#[UsePolicy(IncidentTypePolicy::class)]
class IncidentType extends Model
{
    use Auditable;

    /** @use HasFactory<IncidentTypeFactory> */
    use HasFactory;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->code.' '.$this->name;
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }
}
