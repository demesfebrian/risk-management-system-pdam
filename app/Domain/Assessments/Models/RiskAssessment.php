<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Policies\RiskAssessmentPolicy;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasWorkflowHooks;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use App\Domain\Workflow\Support\Delegations;
use Database\Factories\RiskAssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $risk_id
 * @property int $risk_period_id
 * @property int $risk_matrix_id
 * @property AssessmentStatus $status
 * @property ?string $residual_increase_reason
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Risk $risk
 * @property-read RiskPeriod $period
 * @property-read RiskMatrix $matrix
 * @property-read User $creator
 * @property-read Collection<int, RiskAssessmentScore> $scores
 * @property-read Collection<int, RiskControl> $controls
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['residual_increase_reason'])]
#[UseFactory(RiskAssessmentFactory::class)]
#[UsePolicy(RiskAssessmentPolicy::class)]
class RiskAssessment extends Model implements Approvable, HasWorkflowHooks
{
    use Auditable;
    use HasApprovals;

    /** @use HasFactory<RiskAssessmentFactory> */
    use HasFactory;

    public const int MAX_CONTROLS = 20;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssessmentStatus::class,
        ];
    }

    public function auditLabel(): ?string
    {
        $this->loadMissing(['risk', 'period']);

        return $this->risk->code.' · '.$this->period->name;
    }

    /**
     * @return BelongsTo<Risk, $this>
     */
    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    /**
     * @return BelongsTo<RiskPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(RiskPeriod::class, 'risk_period_id');
    }

    /**
     * @return BelongsTo<RiskMatrix, $this>
     */
    public function matrix(): BelongsTo
    {
        return $this->belongsTo(RiskMatrix::class, 'risk_matrix_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<RiskAssessmentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(RiskAssessmentScore::class);
    }

    /**
     * @return HasMany<RiskControl, $this>
     */
    public function controls(): HasMany
    {
        return $this->hasMany(RiskControl::class)->orderBy('position');
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = AssessmentStatus::from($state->value);
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    // Penilaian disetujui oleh Risk Owner risikonya.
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
        return $this->period->isClosed();
    }

    public function ensureWorkflowOpen(): void
    {
        $this->period->ensureOpen();
    }

    public function workflowUrl(): string
    {
        return route('assessments.show', $this);
    }

    public function workflowTitle(): string
    {
        return $this->auditLabel() ?? '';
    }

    /**
     * FR-WF-04: penilaian yang menunggu persetujuan pengguna; data buatannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<RiskAssessment>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', AssessmentStatus::Submitted)
            ->where('created_by', '!=', $user->id)
            ->whereHas('risk', fn (Builder $risk) => $risk->whereIn('owner_id', Delegations::approverIds($user)));
    }

    public function score(ScoreType $type): ?RiskAssessmentScore
    {
        return $this->scores->first(fn (RiskAssessmentScore $score): bool => $score->type === $type);
    }

    // FR-RA-06: dibandingkan dengan appetite kategori risiko (sub-kategori mewarisi dari induknya).
    public function appetite(): ?int
    {
        $this->loadMissing('risk.category.parent');

        return $this->risk->category->effectiveAppetite();
    }

    public function exceedsAppetite(): bool
    {
        $appetite = $this->appetite();
        $residual = $this->score(ScoreType::Residual);

        return $appetite !== null && $residual !== null && $residual->score > $appetite;
    }

    // BR-03: penilaian dengan residual di atas appetite tidak dapat diajukan atau disetujui tanpa penanganan.
    public function beforeWorkflowTransition(ApprovalAction $action, User $actor): void
    {
        if (! in_array($action, [ApprovalAction::Submit, ApprovalAction::Approve], true)) {
            return;
        }

        $this->load('scores');

        // Risiko yang tidak boleh diterima wajib bermitigasi walau residualnya di bawah selera.
        if (! $this->risk->acceptanceAllowed() && ! RiskTreatment::hasMitigationPlan($this->risk, requireApprovedPlan: $action === ApprovalAction::Approve)) {
            throw new WorkflowBlockedException($action === ApprovalAction::Submit
                ? 'assessments.errors.mitigation_required'
                : 'assessments.errors.mitigation_approval_required');
        }

        if (! $this->exceedsAppetite()) {
            return;
        }

        if (! RiskTreatment::coversAppetiteBreach($this->risk, requireApprovedPlan: $action === ApprovalAction::Approve)) {
            throw new WorkflowBlockedException($action === ApprovalAction::Submit
                ? 'assessments.errors.treatment_required'
                : 'assessments.errors.treatment_approval_required');
        }
    }

    // Tanda "perlu dinilai ulang" hanya hilang oleh penilaian matriks aktif yang disetujui.
    public function afterWorkflowTransition(ApprovalAction $action, User $actor): void
    {
        if ($action === ApprovalAction::Approve && $this->risk->needs_reassessment && $this->matrix->is_active) {
            $this->risk->forceFill(['needs_reassessment' => false])->save();
        }
    }
}
