<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Actions;

use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Exceptions\AssessmentAlreadyExistsException;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

// FR-RA-01..05, FR-RR-08: satu penilaian per risiko per periode, dimulai sebagai Draft.
class CreateRiskAssessmentAction
{
    public function __construct(private readonly SyncAssessmentDetailsAction $syncDetails)
    {
    }

    public function execute(Risk $risk, RiskPeriod $period, RiskAssessmentData $data, User $creator): RiskAssessment
    {
        $period->ensureOpen();

        if ($risk->status === RiskStatus::Closed || $risk->status === RiskStatus::Rejected) {
            throw new LogicException("Risiko {$risk->code} sudah ditutup atau ditolak sehingga tidak dinilai lagi.");
        }

        $matrix = RiskMatrix::active() ?? throw new NoActiveRiskMatrixException();

        return DB::transaction(function () use ($risk, $period, $data, $creator, $matrix): RiskAssessment {
            // Dikunci agar dua penyimpanan bersamaan tidak membuat dua penilaian untuk periode yang sama.
            $existing = RiskAssessment::query()
                ->where('risk_id', $risk->id)
                ->where('risk_period_id', $period->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw new AssessmentAlreadyExistsException($existing);
            }

            $assessment = new RiskAssessment();
            $assessment->forceFill([
                'risk_id' => $risk->id,
                'risk_period_id' => $period->id,
                'risk_matrix_id' => $matrix->id,
                'created_by' => $creator->id,
            ]);
            $assessment->setRelation('risk', $risk)->setRelation('period', $period);

            $this->syncDetails->execute($assessment, $data, $matrix);

            return $assessment;
        });
    }
}
