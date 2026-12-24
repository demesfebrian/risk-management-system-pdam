<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Policies\ProcessAreaPolicy;
use App\Domain\Risks\Models\Risk;
use Database\Factories\ProcessAreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property ?string $scope
 * @property bool $is_active
 */
#[Fillable(['name', 'scope', 'is_active'])]
#[UseFactory(ProcessAreaFactory::class)]
#[UsePolicy(ProcessAreaPolicy::class)]
class ProcessArea extends Model
{
    use Auditable;

    /** @use HasFactory<ProcessAreaFactory> */
    use HasFactory;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function auditLabel(): ?string
    {
        return $this->name;
    }

    /**
     * @return HasMany<Risk, $this>
     */
    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }
}
