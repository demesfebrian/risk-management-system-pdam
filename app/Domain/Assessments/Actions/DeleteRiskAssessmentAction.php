<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use Illuminate\Support\Facades\DB;
use LogicException;

class DeleteRiskAssessmentAction
{
    public function execute(RiskAssessment $assessment): void
    {
        // Penilaian yang ditolak dihapus agar periode yang sama dapat dinilai ulang; riwayat di approvals tetap tersimpan.
        $deletable = $assessment->status === AssessmentStatus::Rejected
            || ($assessment->status->isEditable() && ! $assessment->hasWorkflowHistory());

        if (! $deletable) {
            throw new LogicException('Penilaian yang sudah pernah diajukan tidak dapat dihapus kecuali ditolak.');
        }

        $assessment->period->ensureOpen();

        // Skor dan kontrol dihapus lewat model, bukan cascade database, agar nilai lamanya tercatat (FR-AT-01).
        DB::transaction(function () use ($assessment): void {
            $assessment->controls()->get()->each->delete();
            $assessment->scores()->get()->each->delete();
            $assessment->delete();
        });
    }
}
