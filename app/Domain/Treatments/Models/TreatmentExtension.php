<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Policies\TreatmentExtensionPolicy;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Contracts\HasWorkflowHooks;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use App\Domain\Workflow\Support\Delegations;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_treatment_id
 * @property CarbonImmutable $previous_due_date
 * @property CarbonImmutable $requested_due_date
 * @property string $reason
 * @property TreatmentStatus $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read RiskTreatment $treatment
 * @property-read User $creator
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['requested_due_date', 'reason'])]
#[UsePolicy(TreatmentExtensionPolicy::class)]
class TreatmentExtension extends Model implements Approvable, HasWorkflowHooks
{
    use Auditable;
    use HasApprovals;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'previous_due_date' => 'immutable_date',
            'requested_due_date' => 'immutable_date',
            'status' => TreatmentStatus::class,
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->workflowTitle();
    }

    /**
     * @return BelongsTo<RiskTreatment, $this>
     */
    public function treatment(): BelongsTo
    {
        return $this->belongsTo(RiskTreatment::class, 'risk_treatment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<TreatmentExtension>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', TreatmentStatus::Submitted)
            ->where('created_by', '!=', $user->id)
            ->whereHas('treatment.risk', fn (Builder $risk) => $risk->whereIn('owner_id', Delegations::approverIds($user)));
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = TreatmentStatus::from($state->value);
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    public function approverId(): int
    {
        return $this->treatment->risk->owner_id;
    }

    public function workflowOrgUnitId(): int
    {
        return $this->treatment->risk->org_unit_id;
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
        return route('treatments.extensions.show', $this);
    }

    public function workflowTitle(): string
    {
        $this->loadMissing('treatment.risk');

        return $this->treatment->workflowTitle().' · '.$this->requested_due_date->format('d/m/Y');
    }

    // FR-RT-06: tenggat baru harus lebih lambat dari tenggat yang berlaku saat diajukan dan disetujui.
    public function beforeWorkflowTransition(ApprovalAction $action, User $actor): void
    {
        if (! in_array($action, [ApprovalAction::Submit, ApprovalAction::Approve], true)) {
            return;
        }

        $treatment = $this->treatment;

        if (! $treatment->isActive() || $treatment->due_date === null) {
            throw new WorkflowBlockedException('treatments.errors.treatment_not_active');
        }

        if (! $this->requested_due_date->greaterThan($treatment->due_date)) {
            throw new WorkflowBlockedException('treatments.errors.extension_not_later', ['date' => $treatment->due_date->format('d/m/Y')]);
        }

        if ($action === ApprovalAction::Submit) {
            $this->previous_due_date = $treatment->due_date;
        }
    }

    public function afterWorkflowTransition(ApprovalAction $action, User $actor): void
    {
        if ($action !== ApprovalAction::Approve) {
            return;
        }

        $treatment = $this->treatment;
        $treatment->due_date = $this->requested_due_date;
        $treatment->save();
    }
}
