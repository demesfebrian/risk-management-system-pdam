<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\TeamReportWindow;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Models\Approval;

// Lampiran laporan Tim MR (Buku Pedoman 10.2): setiap keputusan persetujuan pada periode laporan, langsung dari riwayatnya.
class BuildApprovalListAction
{
    public function execute(TeamReportWindow $window): ReportSection
    {
        $approvals = ApprovalRecords::withDocuments(Approval::query()
            ->where('created_at', '>=', $window->startsAt)
            ->where('created_at', '<', $window->endsBefore)
            ->whereIn('action', array_filter(ApprovalAction::cases(), fn (ApprovalAction $action): bool => $action->isApproverAction()))
            ->get())
            ->map(fn (Approval $approval): array => ['at' => $approval->created_at, 'id' => $approval->id, 'row' => ApprovalRecords::row($approval)]);
        $opinions = RiskAcceptanceOpinion::query()
            ->where('created_at', '>=', $window->startsAt)
            ->where('created_at', '<', $window->endsBefore)
            ->with(['user', 'treatment.risk'])
            ->get()
            ->map(fn (RiskAcceptanceOpinion $opinion): array => [
                'at' => $opinion->created_at,
                'id' => 0,
                'row' => ApprovalRecords::entry($opinion->treatment->risk->code, 'risk_treatment', $opinion->user, $opinion->capacity->label(), __('treatments.opinion.short'), $opinion->created_at),
            ]);

        $entries = [...$approvals->all(), ...$opinions->all()];
        usort($entries, fn (array $a, array $b): int => [$a['at']->getTimestamp(), $a['id']] <=> [$b['at']->getTimestamp(), $b['id']]);

        return ApprovalRecords::table(array_column($entries, 'row'), __('team-reports.notes.approvals').' '.__('reports.electronic'));
    }
}
