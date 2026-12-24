<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Reports\Support\PdfRenderer;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Models\Approval;

// FR-RT-09: Berita Acara Penerimaan Risiko (Formulir D.7). Persetujuannya elektronik, sehingga tidak ada kolom tanda tangan.
class RenderAcceptancePdfAction
{
    public function execute(RiskTreatment $treatment): string
    {
        return PdfRenderer::render('treatments.acceptance-pdf', $this->viewData($treatment));
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(RiskTreatment $treatment): array
    {
        $treatment->loadMissing(['risk.orgUnit', 'risk.owner', 'risk.category.parent', 'opinion.user']);

        return [
            'treatment' => $treatment,
            'risk' => $treatment->risk,
            'residual' => $treatment->residualSummary(),
            'matrix' => $treatment->residualMatrixName(),
            'stages' => $this->stages($treatment),
            'isApproved' => $treatment->status === TreatmentStatus::Approved,
            'timezone' => (string) config('app.display_timezone'),
        ];
    }

    /**
     * Persetujuan dan pendapat menurut urutan waktu. Peran ditulis menurut tahapnya, karena satu akun dapat memegang beberapa peran.
     *
     * @return list<array{order: int, decision: string, account: string, role: string, at: \Illuminate\Support\Carbon, note: ?string}>
     */
    private function stages(RiskTreatment $treatment): array
    {
        $approvals = $treatment->approvals()->with('user')->get()->map(fn (Approval $approval): array => [
            'order' => $approval->action->isApproverAction() ? ($approval->step >= RiskTreatment::DIREKSI_STEP ? 3 : 1) : 0,
            'decision' => $approval->action->label(),
            'account' => $approval->user->name.' ('.$approval->user->username.')',
            'role' => match (true) {
                ! $approval->action->isApproverAction() => Role::RiskOfficer->label(),
                $approval->step >= RiskTreatment::DIREKSI_STEP => Role::Direksi->label(),
                default => Role::RiskOwner->label(),
            },
            'at' => $approval->created_at,
            'note' => $approval->comment,
        ]);
        $opinions = $treatment->opinions()->with('user')->get()->map(fn (RiskAcceptanceOpinion $opinion): array => [
            'order' => 2,
            'decision' => __('treatments.opinion.short'),
            'account' => $opinion->user->name.' ('.$opinion->user->username.')',
            'role' => $opinion->capacity->label(),
            'at' => $opinion->created_at,
            'note' => $opinion->opinion,
        ]);

        $rows = [...$approvals->all(), ...$opinions->all()];
        // Urutan tahap menjadi penentu bila dua langkah tercatat pada detik yang sama.
        usort($rows, fn (array $a, array $b): int => [$a['at']->getTimestamp(), $a['order']] <=> [$b['at']->getTimestamp(), $b['order']]);

        return $rows;
    }
}
