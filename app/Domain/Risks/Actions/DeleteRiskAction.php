<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Assessments\Actions\DeleteRiskAssessmentAction;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Attachments\Actions\DeleteAttachmentAction;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Kri\Actions\DeleteRiskKriAction;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\DeleteTreatmentAction;
use App\Domain\Treatments\Models\RiskTreatment;
use Illuminate\Support\Facades\DB;
use LogicException;

// Hanya Draft yang belum pernah diajukan yang dapat dihapus; risiko yang sudah diajukan menjadi bagian dari jejak persetujuan.
class DeleteRiskAction
{
    public function __construct(
        private readonly DeleteAttachmentAction $deleteAttachment,
        private readonly DeleteRiskAssessmentAction $deleteAssessment,
        private readonly DeleteTreatmentAction $deleteTreatment,
        private readonly DeleteRiskKriAction $deleteRiskKri,
    ) {
    }

    public function execute(Risk $risk): void
    {
        if (! $risk->status->isEditable() || $risk->hasWorkflowHistory()) {
            throw new LogicException("Risiko {$risk->code} sudah pernah diajukan sehingga tidak dapat dihapus.");
        }

        DB::transaction(function () use ($risk): void {
            // Penilaian pada periode tertutup atau yang sudah diajukan menolak dihapus (BR-04, BR-05), sehingga risikonya juga tertahan.
            $risk->assessments()->with(['risk', 'period'])->get()->each(fn (RiskAssessment $assessment) => $this->deleteAssessment->execute($assessment));
            // Rencana mitigasi yang pernah diajukan menolak dihapus, sehingga risikonya juga tertahan.
            $risk->treatments()->get()->each(fn (RiskTreatment $treatment) => $this->deleteTreatment->execute($treatment));
            $risk->kris()->get()->each(fn (RiskKri $riskKri) => $this->deleteRiskKri->execute($riskKri));
            $risk->attachments()->get()->each(fn (Attachment $attachment) => $this->deleteAttachment->execute($attachment));
            $risk->causes()->get()->each->delete();
            $risk->impacts()->get()->each->delete();
            $risk->delete();
        });
    }
}
