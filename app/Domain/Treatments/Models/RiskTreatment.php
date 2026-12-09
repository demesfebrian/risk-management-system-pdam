<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Policies\RiskTreatmentPolicy;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasApprovalSteps;
use App\Domain\Workflow\Contracts\HasWorkflowHooks;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use App\Domain\Workflow\Support\Delegations;
use Carbon\CarbonImmutable;
use Database\Factories\RiskTreatmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $risk_id
 * @property TreatmentResponse $response
 * @property string $action_plan
 * @property ?int $pic_id
 * @property ?CarbonImmutable $start_date
 * @property ?CarbonImmutable $due_date
 * @property ?string $budget
 * @property ?string $expected_output
 * @property int $progress
 * @property ?CarbonImmutable $completed_at
 * @property TreatmentStatus $status
 * @property int $approval_steps
 * @property int $approval_step
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Risk $risk
 * @property-read ?User $pic
 * @property-read User $creator
 * @property-read Collection<int, TreatmentProgressUpdate> $progressUpdates
 * @property-read Collection<int, TreatmentExtension> $extensions
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['response', 'action_plan', 'pic_id', 'start_date', 'due_date', 'budget', 'expected_output'])]
#[UseFactory(RiskTreatmentFactory::class)]
#[UsePolicy(RiskTreatmentPolicy::class)]
class RiskTreatment extends Model implements Approvable, HasApprovalSteps, HasWorkflowHooks
{
    use Auditable;
    use HasApprovals;

    /** @use HasFactory<RiskTreatmentFactory> */
    use HasFactory;

    public const int DIREKSI_STEP = 2;

    protected $attributes = [
        'status' => 'draft',
        'progress' => 0,
        'approval_steps' => 1,
        'approval_step' => 1,
    ];

    protected function casts(): array
    {
        return [
            'response' => TreatmentResponse::class,
            'start_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'completed_at' => 'immutable_date',
            'budget' => 'decimal:2',
            'progress' => 'integer',
            'status' => TreatmentStatus::class,
            'approval_steps' => 'integer',
            'approval_step' => 'integer',
        ];
    }

    // Tanggal kerja mengikuti zona waktu tampilan, sehingga At Risk dan Overdue sesuai kalender pengguna.
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.display_timezone'))->startOfDay();
    }

    public function auditLabel(): ?string
    {
        return $this->workflowTitle();
    }

    /**
     * @return BelongsTo<Risk, $this>
     */
    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<TreatmentProgressUpdate, $this>
     */
    public function progressUpdates(): HasMany
    {
        return $this->hasMany(TreatmentProgressUpdate::class)->orderBy('id');
    }

    /**
     * @return HasMany<TreatmentExtension, $this>
     */
    public function extensions(): HasMany
    {
        return $this->hasMany(TreatmentExtension::class)->orderBy('id');
    }

    /**
     * PIC wajib punya akun aktif di unit risiko, unit induknya, atau sub-unitnya.
     *
     * @return Collection<int, User>
     */
    public static function picCandidatesFor(Risk $risk): Collection
    {
        $unit = $risk->orgUnit;
        $unitIds = array_values(array_unique([...$unit->selfAndAncestorIds(), ...OrgUnit::withDescendantIds([$unit->id])]));

        return User::query()
            ->where('status', UserStatus::Active)
            ->whereHas('orgUnits', fn (Builder $query) => $query->whereIn('org_units.id', $unitIds))
            ->orderBy('name')
            ->get();
    }

    // FR-RT-04: hanya rencana aksi yang sudah disetujui yang dipantau.
    public function progressStatus(?CarbonImmutable $today = null): ?TreatmentProgressStatus
    {
        if ($this->status !== TreatmentStatus::Approved || ! $this->response->requiresActionPlan() || $this->due_date === null) {
            return null;
        }

        if ($this->completed_at !== null) {
            return TreatmentProgressStatus::Completed;
        }

        $today ??= self::today();

        if ($today->greaterThan($this->due_date)) {
            return TreatmentProgressStatus::Overdue;
        }

        return $today->diffInDays($this->due_date) <= TreatmentProgressStatus::AT_RISK_DAYS
            ? TreatmentProgressStatus::AtRisk
            : TreatmentProgressStatus::OnTrack;
    }

    public function isActive(): bool
    {
        return $this->status === TreatmentStatus::Approved
            && $this->response->requiresActionPlan()
            && $this->completed_at === null;
    }

    // FR-RT-07: penerimaan risiko yang residual terakhirnya di atas appetite perlu persetujuan Direksi.
    public function requiresDireksiApproval(): bool
    {
        return $this->response === TreatmentResponse::Accept
            && ($this->risk->latestAssessment()?->exceedsAppetite() ?? false);
    }

    public function isApprovedByDireksi(): bool
    {
        return $this->status === TreatmentStatus::Approved && $this->approval_steps >= self::DIREKSI_STEP;
    }

    /**
     * BR-03: residual di atas appetite harus ditangani rencana aksi yang berjalan atau penerimaan yang disetujui Direksi.
     * Saat diajukan, rencana aksi yang masih menunggu persetujuan sudah cukup; saat disetujui, rencananya harus sudah disetujui.
     */
    public static function coversAppetiteBreach(Risk $risk, bool $requireApprovedPlan): bool
    {
        $planStatuses = $requireApprovedPlan
            ? [TreatmentStatus::Approved]
            : [TreatmentStatus::Submitted, TreatmentStatus::Approved];

        return self::query()
            ->where('risk_id', $risk->id)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $plan) => $plan
                    ->where('response', '!=', TreatmentResponse::Accept)
                    ->whereIn('status', $planStatuses)
                    ->whereNull('completed_at'))
                ->orWhere(fn (Builder $acceptance) => $acceptance
                    ->where('response', TreatmentResponse::Accept)
                    ->where('status', TreatmentStatus::Approved)
                    ->where('approval_steps', '>=', self::DIREKSI_STEP)))
            ->exists();
    }

    public function hasPendingChildren(): bool
    {
        $pending = array_map(fn (TreatmentStatus $status): string => $status->value, array_filter(
            TreatmentStatus::cases(),
            fn (TreatmentStatus $status): bool => $status->isPending(),
        ));

        return $this->progressUpdates()->whereIn('status', $pending)->exists()
            || $this->extensions()->whereIn('status', $pending)->exists();
    }

    /**
     * @param  Builder<RiskTreatment>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('risk', fn (Builder $risk) => $risk->visibleTo($user));
    }

    /**
     * @param  Builder<RiskTreatment>  $query
     */
    public function scopeWithProgressStatus(Builder $query, TreatmentProgressStatus $status, ?CarbonImmutable $today = null): void
    {
        $today ??= self::today();
        $atRiskLimit = $today->addDays(TreatmentProgressStatus::AT_RISK_DAYS)->toDateString();

        $query->where('status', TreatmentStatus::Approved)
            ->where('response', '!=', TreatmentResponse::Accept)
            ->whereNotNull('due_date');

        match ($status) {
            TreatmentProgressStatus::Completed => $query->whereNotNull('completed_at'),
            TreatmentProgressStatus::Overdue => $query->whereNull('completed_at')->where('due_date', '<', $today->toDateString()),
            TreatmentProgressStatus::AtRisk => $query->whereNull('completed_at')->whereBetween('due_date', [$today->toDateString(), $atRiskLimit]),
            TreatmentProgressStatus::OnTrack => $query->whereNull('completed_at')->where('due_date', '>', $atRiskLimit),
        };
    }

    /**
     * FR-WF-04: data buatannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<RiskTreatment>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $canApproveAcceptance = $user->can(Permission::RisksApproveAcceptance->value);

        $query->where('status', TreatmentStatus::Submitted)
            ->where('created_by', '!=', $user->id)
            ->where(function (Builder $query) use ($user, $canApproveAcceptance): void {
                $query->where(fn (Builder $first) => $first
                    ->where('approval_step', 1)
                    ->whereHas('risk', fn (Builder $risk) => $risk->whereIn('owner_id', Delegations::approverIds($user))));

                if ($canApproveAcceptance) {
                    $query->orWhere('approval_step', self::DIREKSI_STEP);
                }
            });
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = TreatmentStatus::from($state->value);
        $this->approval_step = 1;
    }

    public function currentApprovalStep(): int
    {
        return $this->approval_step;
    }

    public function approvalStepCount(): int
    {
        return $this->approval_steps;
    }

    public function isApproverForCurrentStep(User $user): bool
    {
        return $this->approval_step >= self::DIREKSI_STEP
            ? $user->can(Permission::RisksApproveAcceptance->value)
            : $user->can(Permission::RisksApprove->value) && Delegations::actsFor($user, $this->approverId());
    }

    public function advanceApprovalStep(): void
    {
        $this->approval_step++;
    }

    public function approversForCurrentStep(): Collection
    {
        if ($this->approval_step >= self::DIREKSI_STEP) {
            return User::permission(Permission::RisksApproveAcceptance->value)->where('status', UserStatus::Active)->get();
        }

        return Delegations::withDelegates(User::query()->whereKey($this->approverId())->where('status', UserStatus::Active)->get());
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    public function approverId(): int
    {
        return $this->risk->owner_id;
    }

    public function workflowOrgUnitId(): int
    {
        return $this->risk->org_unit_id;
    }

    public function isWorkflowLocked(): bool
    {
        return false;
    }

    public function ensureWorkflowOpen(): void
    {
    }

    public function workflowUrl(): string
    {
        return route('treatments.show', $this);
    }

    public function workflowTitle(): string
    {
        $this->loadMissing('risk');

        return $this->risk->code.' · '.Str::limit(Str::squish($this->action_plan), 80);
    }

    // Revisi ditahan selama ada update progres atau perpanjangan yang belum selesai diproses.
    public function beforeWorkflowTransition(ApprovalAction $action, User $actor): void
    {
        if ($action === ApprovalAction::Revise && $this->hasPendingChildren()) {
            throw new WorkflowBlockedException('treatments.errors.pending_children');
        }

        // Jumlah tahap ditetapkan saat diajukan agar tidak berubah di tengah jalan ketika penilaian baru dibuat.
        if ($action === ApprovalAction::Submit) {
            $this->approval_steps = $this->requiresDireksiApproval() ? self::DIREKSI_STEP : 1;
        }
    }

    public function afterWorkflowTransition(ApprovalAction $action, User $actor): void
    {
    }
}
