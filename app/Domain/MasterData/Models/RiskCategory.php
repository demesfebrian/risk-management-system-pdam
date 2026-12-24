<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Policies\RiskCategoryPolicy;
use Database\Factories\RiskCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ?string $description
 * @property ?int $parent_id
 * @property ?int $appetite
 * @property ?int $tolerance
 * @property ?string $tolerance_description
 * @property bool $allows_acceptance
 * @property bool $is_active
 * @property-read ?RiskCategory $parent
 */
#[Fillable(['code', 'name', 'description', 'parent_id', 'appetite', 'tolerance', 'tolerance_description', 'allows_acceptance', 'is_active'])]
#[UseFactory(RiskCategoryFactory::class)]
#[UsePolicy(RiskCategoryPolicy::class)]
class RiskCategory extends Model
{
    use Auditable;
    /** @use HasFactory<RiskCategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'appetite' => 'integer',
            'tolerance' => 'integer',
            'allows_acceptance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<RiskCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<RiskCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @param  Builder<RiskCategory>  $query
     */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * @param  Builder<RiskCategory>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isTopLevel(): bool
    {
        return $this->parent_id === null;
    }

    public function effectiveAppetite(): ?int
    {
        return $this->isTopLevel() ? $this->appetite : $this->parent?->appetite;
    }

    public function effectiveAllowsAcceptance(): bool
    {
        return $this->isTopLevel() ? $this->allows_acceptance : ($this->parent === null || $this->parent->allows_acceptance);
    }

    public function effectiveToleranceDescription(): ?string
    {
        return $this->isTopLevel() ? $this->tolerance_description : $this->parent?->tolerance_description;
    }
}
