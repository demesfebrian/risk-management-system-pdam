<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Exceptions\MasterDataInUseException;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;
use LogicException;

class DeleteRiskMatrixAction
{
    public function execute(RiskMatrix $matrix): void
    {
        if ($matrix->is_active) {
            throw new LogicException('Matriks aktif tidak dapat dihapus.');
        }

        if (RiskAssessment::query()->where('risk_matrix_id', $matrix->id)->exists()) {
            throw new MasterDataInUseException("Matriks {$matrix->name} sudah dipakai penilaian risiko.");
        }

        // Skala dan level dihapus lewat model, bukan cascade database, agar nilai lamanya tercatat (FR-AT-01).
        DB::transaction(function () use ($matrix): void {
            $matrix->levels()->get()->each->delete();
            $matrix->scales()->get()->each->delete();
            $matrix->delete();
        });
    }
}
