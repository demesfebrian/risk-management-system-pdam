<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\RiskScore;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\RiskMatrix;
use InvalidArgumentException;
use LogicException;

// BR-01: skor = kemungkinan × dampak; level dari rentang skor pada matriks aktif.
class CalculateRiskScoreAction
{
    public function execute(int $likelihood, int $impact, ?RiskMatrix $matrix = null): RiskScore
    {
        $matrix ??= RiskMatrix::active() ?? throw new NoActiveRiskMatrixException();

        if ($likelihood < 1 || $likelihood > $matrix->likelihood_size || $impact < 1 || $impact > $matrix->impact_size) {
            throw new InvalidArgumentException("Nilai di luar skala matriks {$matrix->likelihood_size}×{$matrix->impact_size}.");
        }

        $score = $likelihood * $impact;
        $level = $matrix->levelForScore($score)
            ?? throw new LogicException("Skor {$score} tidak tercakup rentang level matriks.");

        return new RiskScore($likelihood, $impact, $score, $level);
    }
}
