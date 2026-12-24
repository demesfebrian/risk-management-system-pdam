<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\DefaultRiskMatrixTemplate;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;

// Matriks baru langsung berisi skala dan level awal agar selalu dalam keadaan lengkap.
class CreateRiskMatrixAction
{
    public function execute(string $name, int $likelihoodSize, int $impactSize, bool $activate = false): RiskMatrix
    {
        return DB::transaction(function () use ($name, $likelihoodSize, $impactSize, $activate): RiskMatrix {
            $matrix = RiskMatrix::create([
                'name' => $name,
                'likelihood_size' => $likelihoodSize,
                'impact_size' => $impactSize,
            ]);

            foreach ([
                MatrixAxis::Likelihood->value => DefaultRiskMatrixTemplate::likelihood($likelihoodSize),
                MatrixAxis::Impact->value => DefaultRiskMatrixTemplate::impact($impactSize),
            ] as $axis => $scale) {
                foreach ($scale as $value => $row) {
                    $matrix->scales()->create(['axis' => $axis, 'value' => $value] + $row);
                }
            }

            // Isi awal sel adalah perkalian; Risk Admin dapat mengubah tiap sel sesudahnya.
            for ($likelihood = 1; $likelihood <= $likelihoodSize; $likelihood++) {
                for ($impact = 1; $impact <= $impactSize; $impact++) {
                    $matrix->cells()->create(['likelihood' => $likelihood, 'impact' => $impact, 'score' => $likelihood * $impact]);
                }
            }

            $matrix->levels()->createMany(DefaultRiskMatrixTemplate::levels($likelihoodSize * $impactSize));

            if ($activate) {
                app(ActivateRiskMatrixAction::class)->execute($matrix);
            }

            return $matrix->load(['scales', 'levels', 'cells']);
        });
    }
}
