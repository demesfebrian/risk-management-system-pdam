<?php

declare(strict_types=1);

namespace App\Domain\Risks\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $applied_by
 * @property ?int $undone_by
 * @property ?CarbonImmutable $undone_at
 * @property-read Collection<int, RiskMigrationItem> $items
 */
#[Fillable(['applied_by', 'undone_by', 'undone_at'])]
class RiskMigrationBatch extends Model
{
    protected function casts(): array
    {
        return ['undone_at' => 'immutable_datetime'];
    }

    /**
     * @return HasMany<RiskMigrationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RiskMigrationItem::class);
    }
}
