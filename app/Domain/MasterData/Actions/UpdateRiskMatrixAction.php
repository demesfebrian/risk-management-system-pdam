<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// FR-MD-03, FR-MD-04: memperbarui nama, deskripsi skala, dan level risiko dalam satu transaksi.
class UpdateRiskMatrixAction
{
    /**
     * @param  array<int, array{label: string, description: ?string}>  $likelihood
     * @param  array<int, array{label: string, description: ?string, financial_criteria: ?string}>  $impact
     * @param  list<array{name: string, min_score: int, max_score: int, color: string}>  $levels
     */
    public function execute(RiskMatrix $matrix, string $name, array $likelihood, array $impact, array $levels): RiskMatrix
    {
        if (
            array_keys($likelihood) !== range(1, $matrix->likelihood_size)
            || array_keys($impact) !== range(1, $matrix->impact_size)
            || ! RiskMatrix::rangesCoverScores($levels, $matrix->maxScore())
        ) {
            throw new InvalidArgumentException('Skala atau rentang level tidak lengkap.');
        }

        return DB::transaction(function () use ($matrix, $name, $likelihood, $impact, $levels): RiskMatrix {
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

            // Dihapus satu per satu agar setiap level lama tercatat di audit trail (FR-AT-01).
            $matrix->levels()->get()->each->delete();
            $matrix->levels()->createMany($levels);

            return $matrix->load(['scales', 'levels']);
        });
    }
}
