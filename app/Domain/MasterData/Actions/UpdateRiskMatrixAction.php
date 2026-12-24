<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// FR-MD-03, FR-MD-04: memperbarui nama, deskripsi skala, nilai sel, dan level risiko dalam satu transaksi.
class UpdateRiskMatrixAction
{
    /**
     * @param  array<int, array{label: string, description: ?string}>  $likelihood
     * @param  array<int, array{label: string, description: ?string, financial_criteria: ?string}>  $impact
     * @param  list<array{name: string, min_score: int, max_score: int, color: string}>  $levels
     * @param  array<int, array<int, int>>|null  $cells  nilai sel per kemungkinan lalu dampak; null berarti tidak diubah
     */
    public function execute(RiskMatrix $matrix, string $name, array $likelihood, array $impact, array $levels, ?array $cells = null): RiskMatrix
    {
        $maxScore = $cells === null ? $matrix->maxScore() : self::maxOf($cells);

        if (
            array_keys($likelihood) !== range(1, $matrix->likelihood_size)
            || array_keys($impact) !== range(1, $matrix->impact_size)
            || ($cells !== null && ! self::isComplete($cells, $matrix))
            || ! RiskMatrix::rangesCoverScores($levels, $maxScore)
        ) {
            throw new InvalidArgumentException('Skala, nilai sel, atau rentang level tidak lengkap.');
        }

        return DB::transaction(function () use ($matrix, $name, $likelihood, $impact, $levels, $cells): RiskMatrix {
            $matrix->update(['name' => $name]);

            foreach ([MatrixAxis::Likelihood->value => $likelihood, MatrixAxis::Impact->value => $impact] as $axis => $scale) {
                foreach ($scale as $value => $row) {
                    $matrix->scales()->updateOrCreate(['axis' => $axis, 'value' => $value], [
                        'label' => $row['label'],
                        'description' => $row['description'],
                        'financial_criteria' => $axis === MatrixAxis::Impact->value ? ($row['financial_criteria'] ?? null) : null,
                    ]);
                }
            }

            foreach ($cells ?? [] as $likelihoodValue => $row) {
                foreach ($row as $impactValue => $score) {
                    $matrix->cells()->updateOrCreate(['likelihood' => $likelihoodValue, 'impact' => $impactValue], ['score' => $score]);
                }
            }

            // Dihapus satu per satu agar setiap level lama tercatat di audit trail (FR-AT-01).
            $matrix->levels()->get()->each->delete();
            $matrix->levels()->createMany($levels);

            return $matrix->load(['scales', 'levels', 'cells']);
        });
    }

    /**
     * @param  array<int, array<int, int>>  $cells
     */
    public static function isComplete(array $cells, RiskMatrix $matrix): bool
    {
        if (array_keys($cells) !== range(1, $matrix->likelihood_size)) {
            return false;
        }

        foreach ($cells as $row) {
            if (array_keys($row) !== range(1, $matrix->impact_size)) {
                return false;
            }
            foreach ($row as $score) {
                if ($score < 1) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<int, int>>  $cells
     */
    public static function maxOf(array $cells): int
    {
        return $cells === [] ? 0 : max(array_map(fn (array $row): int => $row === [] ? 0 : max($row), $cells));
    }
}
