<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Policies\OrgUnitPolicy;
use App\Domain\Users\Models\User;
use Database\Factories\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property OrgUnitLevel $level
 * @property ?int $parent_id
 * @property bool $is_active
 */
#[Fillable(['code', 'name', 'level', 'parent_id', 'is_active'])]
#[UseFactory(OrgUnitFactory::class)]
#[UsePolicy(OrgUnitPolicy::class)]
class OrgUnit extends Model
{
    use Auditable;
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'level' => OrgUnitLevel::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<OrgUnit, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @param  Builder<OrgUnit>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Mengurutkan unit sebagai pohon (induk diikuti anak-anaknya) beserta kedalamannya.
     *
     * @param  Collection<int, OrgUnit>  $units
     * @return list<array{unit: OrgUnit, depth: int}>
     */
    public static function flattenTree(Collection $units): array
    {
        $ids = $units->pluck('id')->all();
        $byParent = $units->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            // Unit yang induknya tersaring keluar tetap tampil sebagai akar.
            ->groupBy(fn (OrgUnit $unit) => in_array($unit->parent_id, $ids, true) ? $unit->parent_id : 0);

        $rows = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$rows, $byParent): void {
            foreach ($byParent->get($parentId, []) as $unit) {
                $rows[] = ['unit' => $unit, 'depth' => $depth];
                $walk($unit->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $rows;
    }

    /**
     * @return list<int>
     */
    public function descendantIds(): array
    {
        return array_values(array_diff(self::withDescendantIds([$this->id]), [$this->id]));
    }

    /**
     * Unit yang diberikan beserta seluruh turunannya.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public static function withDescendantIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $byParent = self::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $result = $ids;
        $stack = $ids;

        while ($stack !== []) {
            $current = array_pop($stack);
            foreach ($byParent->get($current, []) as $child) {
                if (! in_array($child->id, $result, true)) {
                    $result[] = $child->id;
                    $stack[] = $child->id;
                }
            }
        }

        return $result;
    }

    /**
     * Unit ini beserta seluruh induknya sampai tingkat teratas.
     *
     * @return list<int>
     */
    public function selfAndAncestorIds(): array
    {
        $parents = self::query()->pluck('parent_id', 'id');
        $ids = [$this->id];
        $current = $this->parent_id;

        while ($current !== null && ! in_array($current, $ids, true)) {
            $ids[] = $current;
            $current = $parents->get($current);
        }

        return $ids;
    }
}
