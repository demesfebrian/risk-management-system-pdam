<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Notifications\Notifications\WorkflowEscalationNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Notifications\Support\ReminderLog;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasApprovalSteps;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Support\Delegations;
use App\Domain\Workflow\Support\EscalationSettings;
use App\Domain\Workflow\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

// FR-WF-05: dokumen berstatus Submitted yang belum diputuskan lebih dari N hari kerja diteruskan ke atasan approver.
class EscalateStaleApprovalsAction
{
    public const string REMINDER = 'workflow_escalation';

    /**
     * @var list<class-string<Model&Approvable>>
     */
    private const array DOCUMENTS = [
        RiskContext::class,
        Risk::class,
        RiskAssessment::class,
        RiskTreatment::class,
        TreatmentProgressUpdate::class,
        TreatmentExtension::class,
        RiskKri::class,
        Incident::class,
    ];

    public function execute(?CarbonImmutable $now = null): int
    {
        $days = EscalationSettings::days();

        if ($days === 0) {
            return 0;
        }

        $now ??= CarbonImmutable::now();
        $sent = 0;

        foreach (self::DOCUMENTS as $model) {
            $model::query()
                ->where('status', WorkflowState::Submitted->value)
                ->chunkById(200, function ($documents) use ($days, $now, &$sent): void {
                    foreach ($documents as $document) {
                        $sent += $this->escalate($document, $days, $now);
                    }
                });
        }

        return $sent;
    }

    private function escalate(Model&Approvable $document, int $days, CarbonImmutable $now): int
    {
        if ($document->workflowState() !== WorkflowState::Submitted || $document->isWorkflowLocked()) {
            return 0;
        }

        $since = $this->waitingSince($document);

        if (WorkingDays::elapsed($since, $now) < $days) {
            return 0;
        }

        $step = $document instanceof HasApprovalSteps ? $document->currentApprovalStep() : 1;

        // Penanda memuat tahap dan waktu pengajuan, sehingga pengajuan ulang atau tahap berikutnya memulai hitungan baru.
        if (! ReminderLog::claim(self::REMINDER, $document, 'step'.$step.':'.$since->getTimestamp())) {
            return 0;
        }

        $approvers = $document instanceof HasApprovalSteps ? $document->approversForCurrentStep() : Delegations::withDelegates(Recipients::byIds([$document->approverId()]));
        // Tahap Direksi tidak punya atasan di struktur unit, sehingga diteruskan ke Risk Admin.
        $superiors = $step > 1 ? Recipients::riskAdmins() : Recipients::escalationFor($document->workflowOrgUnitId());
        $recipients = $approvers->merge($superiors)->unique('id')->values();

        Notification::send($recipients, new WorkflowEscalationNotification(
            $document,
            $days,
            $approvers->pluck('name')->implode(', ') ?: '-',
            (string) OrgUnit::query()->whereKey($document->workflowOrgUnitId())->value('name'),
        ));

        return $recipients->count();
    }

    // Pengajuan terakhir atau kenaikan tahap; dokumen lama tanpa riwayat memakai waktu ubah terakhir.
    private function waitingSince(Model&Approvable $document): CarbonImmutable
    {
        $at = $document->approvals()
            ->where('to_status', WorkflowState::Submitted->value)
            ->reorder('id', 'desc')
            ->value('created_at') ?? $document->getAttribute('updated_at');
        $since = CarbonImmutable::parse($at);

        // Waktu tunggu Direksi baru dihitung sejak pendapat diberikan (FR-RT-08).
        $opinionAt = $document instanceof RiskTreatment ? $document->opinion?->created_at : null;

        return $opinionAt !== null && $opinionAt->greaterThan($since) ? CarbonImmutable::instance($opinionAt) : $since;
    }
}
