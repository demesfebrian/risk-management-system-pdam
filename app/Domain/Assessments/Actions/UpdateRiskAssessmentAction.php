<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Actions;

use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;
use LogicException;

// BR-04: hanya Draft yang diubah langsung. BR-05: periode yang ditutup terkunci.
class UpdateRiskAssessmentAction
{
    public function __construct(private readonly SyncAssessmentDetailsAction $syncDetails)
    {
    }

    public function execute(RiskAssessment $assessment, RiskAssessmentData $data): RiskAssessment
    {
        if (! $assessment->status->isEditable()) {
            throw new LogicException('Penilaian yang sudah diajukan atau disetujui tidak dapat diubah langsung.');
        }

        $assessment->period->ensureOpen();

        // Draft selalu dihitung ulang dengan matriks aktif saat disimpan.
        $matrix = RiskMatrix::active() ?? throw new NoActiveRiskMatrixException();

        return DB::transaction(function () use ($assessment, $data, $matrix): RiskAssessment {
            $assessment->risk_matrix_id = $matrix->id;
            $this->syncDetails->execute($assessment, $data, $matrix);

            return $assessment->load(['scores', 'controls']);
        });
    }
}
