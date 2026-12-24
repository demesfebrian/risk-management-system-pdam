<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Support\TeamReportWindow;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Lampiran laporan Tim MR (Buku Pedoman 10.2): setiap keputusan persetujuan pada periode laporan, langsung dari riwayatnya.
class BuildApprovalListAction
{
    public function execute(TeamReportWindow $window): ReportSection
    {
        $approvals = Approval::query()
            ->where('created_at', '>=', $window->startsAt)
            ->where('created_at', '<', $window->endsBefore)
            ->whereIn('action', array_filter(ApprovalAction::cases(), fn (ApprovalAction $action): bool => $action->isApproverAction()))
            ->with(['user', 'approvable'])
            ->get()
            ->loadMorph('approvable', [
                RiskContext::class => ['orgUnit'],
                RiskAssessment::class => ['risk'],
                RiskTreatment::class => ['risk'],
                TreatmentProgressUpdate::class => ['treatment.risk'],
                TreatmentExtension::class => ['treatment.risk'],
                RiskKri::class => ['risk'],
            ])
            ->map(fn (Approval $approval): array => [
                'at' => $approval->created_at,
                'id' => $approval->id,
                'row' => $this->row(
                    $this->code($approval->approvable),
                    __('audit.entities.'.$approval->approvable_type),
                    $approval->user,
                    ($approval->approvable_type === 'risk_treatment' && $approval->step >= RiskTreatment::DIREKSI_STEP ? Role::Direksi : Role::RiskOwner)->label(),
                    $approval->action->label(),
                    $approval->created_at,
                ),
            ]);
        $opinions = RiskAcceptanceOpinion::query()
            ->where('created_at', '>=', $window->startsAt)
            ->where('created_at', '<', $window->endsBefore)
            ->with(['user', 'treatment.risk'])
            ->get()
            ->map(fn (RiskAcceptanceOpinion $opinion): array => [
                'at' => $opinion->created_at,
                'id' => 0,
                'row' => $this->row($opinion->treatment->risk->code, __('audit.entities.risk_treatment'), $opinion->user, $opinion->capacity->label(), __('treatments.opinion.short'), $opinion->created_at),
            ]);

        $entries = [...$approvals->all(), ...$opinions->all()];
        usort($entries, fn (array $a, array $b): int => [$a['at']->getTimestamp(), $a['id']] <=> [$b['at']->getTimestamp(), $b['id']]);

        return new ReportSection(
            title: __('team-reports.sections.approvals'),
            columns: [
                new ReportColumn(__('reports.columns.risk_code'), width: 20),
                new ReportColumn(__('team-reports.columns.data_type'), width: 26),
                new ReportColumn(__('team-reports.columns.account'), width: 34),
                new ReportColumn(__('team-reports.columns.role'), width: 24),
                new ReportColumn(__('team-reports.columns.decision'), width: 18),
                new ReportColumn(__('team-reports.columns.time'), width: 18),
            ],
            rows: array_column($entries, 'row'),
            note: __('team-reports.notes.approvals'),
            attachment: true,
        );
    }

    /**
     * @return list<string>
     */
    private function row(string $code, string $type, User $user, string $role, string $decision, Carbon $at): array
    {
        return [$code, $type, $user->name.' ('.$user->username.')', $role, $decision, $at->copy()->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i')];
    }

    // Dokumen turunan memakai kode risikonya; konteks risiko tidak terikat satu risiko, jadi yang ditulis unitnya.
    private function code(?Model $document): string
    {
        return match (true) {
            $document instanceof Risk, $document instanceof Incident => $document->code,
            $document instanceof RiskContext => $document->orgUnit->code,
            $document instanceof RiskAssessment, $document instanceof RiskTreatment, $document instanceof RiskKri => $document->risk->code,
            $document instanceof TreatmentProgressUpdate, $document instanceof TreatmentExtension => $document->treatment->risk->code,
            default => '-',
        };
    }
}
