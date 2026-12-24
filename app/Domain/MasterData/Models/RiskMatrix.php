<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Policies\RiskMatrixPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int $likelihood_size
 * @property int $impact_size
 * @property bool $is_active
 * @property-read Collection<int, RiskMatrixScale> $scales
 * @property-read Collection<int, RiskLevel> $levels
 * @property-read Collection<int, RiskMatrixCell> $cells
 */
#[Fillable(['name', 'likelihood_size', 'impact_size'])]
#[UsePolicy(RiskMatrixPolicy::class)]
class RiskMatrix extends Model
{
    use Auditable;
    public const int MIN_SIZE = 3;

    public const int MAX_SIZE = 10;

    protected function casts(): array
    {
        return [
            'likelihood_size' => 'integer',
            'impact_size' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function active(): ?self
    {
        return self::query()->where('is_active', true)->with(['scales', 'levels', 'cells'])->first();
    }

    /**
     * @return HasMany<RiskMatrixCell, $this>
     */
    public function cells(): HasMany
    {
        return $this->hasMany(RiskMatrixCell::class)->orderBy('likelihood')->orderBy('impact');
    }

    /**
     * @return HasMany<RiskMatrixCategoryCriterion, $this>
     */
    public function categoryCriteria(): HasMany
    {
        return $this->hasMany(RiskMatrixCategoryCriterion::class)->orderBy('category_code')->orderBy('impact');
    }

    // Satu-satunya jalur pembacaan besaran: nilai sel matriks, bukan perkalian.
    public function scoreFor(int $likelihood, int $impact): ?int
    {
        return $this->cells->first(fn (RiskMatrixCell $cell): bool => $cell->likelihood === $likelihood && $cell->impact === $impact)?->score;
    }

    /**
     * @return HasMany<RiskMatrixScale, $this>
     */
    public function scales(): HasMany
    {
        return $this->hasMany(RiskMatrixScale::class)->orderBy('value');
    }

    /**
     * @return HasMany<RiskLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(RiskLevel::class)->orderBy('min_score');
    }

    /**
     * @return Collection<int, RiskMatrixScale>
     */
    public function scalesFor(MatrixAxis $axis): Collection
    {
        return $this->scales->where('axis', $axis)->values();
    }

    public function maxScore(): int
    {
        return (int) ($this->cells->max('score') ?? 0);
    }

    /**
     * Rentang level harus menutup 1..skor maksimum tanpa celah dan tanpa tumpang tindih (FR-MD-04).
     *
     * @param  iterable<array{min_score: int, max_score: int}>  $levels
     */
    public static function rangesCoverScores(iterable $levels, int $maxScore): bool
    {
        $sorted = collect($levels)->sortBy('min_score')->values();
        $expectedMin = 1;

        foreach ($sorted as $level) {
            if ($level['min_score'] !== $expectedMin || $level['max_score'] < $level['min_score']) {
                return false;
            }
            $expectedMin = $level['max_score'] + 1;
        }

        return $sorted->isNotEmpty() && $expectedMin === $maxScore + 1;
    }

    public function levelForScore(int $score): ?RiskLevel
    {
        return $this->levels->first(fn (RiskLevel $level): bool => $score >= $level->min_score && $score <= $level->max_score);
    }
}
