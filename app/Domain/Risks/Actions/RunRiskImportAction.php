<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\ControlData;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Audit\Support\AuditContext;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Data\RiskImportAssessment;
use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Exceptions\RiskImportFailedException;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Throwable;

// FR-RR-05: semua baris disimpan dalam satu transaksi; satu baris gagal berarti tidak ada risiko yang tersimpan.
class RunRiskImportAction
{
    public function __construct(
        private readonly CreateRiskAction $createRisk,
        private readonly CreateRiskAssessmentAction $createAssessment,
    ) {
    }

    public function execute(RiskImport $import): void
    {
        // Klaim atomik agar impor yang sama tidak diproses dua kali bila job terkirim ulang.
        $claimed = RiskImport::query()
            ->whereKey($import->id)
            ->where('status', RiskImportStatus::Pending)
            ->update(['status' => RiskImportStatus::Processing, 'started_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $import->refresh();

        try {
            $codes = AuditContext::runAs($import->user, $import->ip_address, $import->user_agent, fn (): array => DB::transaction(fn (): array => $this->createRisks($import)));
        } catch (RiskImportFailedException $e) {
            $this->finish($import, RiskImportStatus::Failed, error: $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->finish($import, RiskImportStatus::Failed, error: __('risks.import.errors.unexpected'));

            return;
        }

        $this->finish($import, RiskImportStatus::Completed, codes: $codes);
    }

    /**
     * @return list<string>
     */
    private function createRisks(RiskImport $import): array
    {
        // Hak dan cakupan unit diperiksa ulang karena bisa berubah sejak file divalidasi.
        $user = $import->user;
        if ($user->status !== UserStatus::Active || ! $user->can('create', Risk::class)) {
            throw new RiskImportFailedException(__('risks.import.errors.not_allowed'));
        }

        $codes = [];
        foreach ($import->payload ?? [] as $row) {
            $data = RiskData::fromPayload($row['data']);

            if (! $user->canAccessOrgUnit($data->orgUnitId)) {
                throw new RiskImportFailedException(__('risks.import.errors.row_failed', [
                    'row' => $row['row'],
                    'message' => __('risks.import.errors.unit_out_of_scope'),
                ]));
            }

            try {
                $risk = $this->createRisk->execute($data, $user);
                $codes[] = $risk->code;

                if (is_array($row['assessment'] ?? null)) {
                    $this->assess($risk, RiskImportAssessment::fromPayload($row['assessment']), $user);
                }
            } catch (PeriodClosedException|NoActiveRiskMatrixException|LogicException|InvalidArgumentException $e) {
                throw new RiskImportFailedException(__('risks.import.errors.row_failed', ['row' => $row['row'], 'message' => $e->getMessage()]));
            }
        }

        return $codes;
    }

    // Skor residual yang kosong di file disamakan dengan inheren: tidak ada pengurangan yang diklaim sebelum pengendalian dinilai.
    private function assess(Risk $risk, RiskImportAssessment $assessment, User $user): void
    {
        $justification = __('risks.import.assessment_justification');
        $controlNote = __('risks.import.control_note');

        $data = new RiskAssessmentData(
            inherent: new ScoreInput($assessment->inherentLikelihood, $assessment->inherentImpact, $justification),
            residual: new ScoreInput($assessment->residualLikelihood, $assessment->residualImpact, $assessment->residualFromInherent ? __('risks.import.residual_justification') : $justification),
            target: null,
            controls: array_map(
                fn (string $name): ControlData => new ControlData($name, ControlType::Preventive, ControlEffectiveness::PartiallyEffective, $controlNote),
                $assessment->controls,
            ),
        );

        $this->createAssessment->execute($risk, RiskPeriod::query()->findOrFail($assessment->periodId), $data, $user);
    }

    /**
     * @param  list<string>  $codes
     */
    private function finish(RiskImport $import, RiskImportStatus $status, array $codes = [], ?string $error = null): void
    {
        $import->forceFill([
            'status' => $status,
            'created_codes' => $status === RiskImportStatus::Completed ? $codes : null,
            'error' => $error !== null ? mb_substr($error, 0, 1000) : null,
            // Data baris tidak disimpan lebih lama dari yang diperlukan.
            'payload' => null,
            'finished_at' => now(),
        ])->save();
    }
}
