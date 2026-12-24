<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\BpkpRiskMatrixTemplate as Template;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;

// Matriks lama tidak diubah; penilaian lama tetap menunjuk matriks yang dipakai saat dinilai.
class CreateBpkpRiskMatrixAction
{
    public function execute(bool $activate = false): RiskMatrix
    {
        $matrix = DB::transaction(function (): RiskMatrix {
            $existing = RiskMatrix::query()->where('name', Template::NAME)->first();
            if ($existing !== null) {
                return $existing;
            }

            $matrix = RiskMatrix::create(['name' => Template::NAME, 'likelihood_size' => 5, 'impact_size' => 5]);

            foreach ([MatrixAxis::Likelihood->value => Template::LIKELIHOOD, MatrixAxis::Impact->value => Template::IMPACT] as $axis => $scale) {
                foreach ($scale as $value => $row) {
                    $matrix->scales()->create(['axis' => $axis, 'value' => $value] + $row);
                }
            }

            foreach (Template::CELLS as $likelihood => $row) {
                foreach ($row as $index => $score) {
                    $matrix->cells()->create(['likelihood' => $likelihood, 'impact' => $index + 1, 'score' => $score]);
                }
            }

            $matrix->levels()->createMany(Template::LEVELS);

            foreach (Template::CATEGORY_CRITERIA as $code => $impacts) {
                foreach ($impacts as $index => $description) {
                    $matrix->categoryCriteria()->create(['category_code' => $code, 'impact' => $index + 1, 'description' => $description]);
                }
            }

            return $matrix;
        });

        if ($activate && ! $matrix->is_active) {
            app(ActivateRiskMatrixAction::class)->execute($matrix);
        }

        return $matrix->refresh()->load(['scales', 'levels', 'cells', 'categoryCriteria']);
    }
}
