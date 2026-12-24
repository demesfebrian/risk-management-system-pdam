<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Policies\RiskContextPolicy;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Support\Delegations;
use Database\Factories\RiskContextFactory;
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
 * @property int $org_unit_id
 * @property int $risk_period_id
 * @property int $owner_id
 * @property RiskContextStatus $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read OrgUnit $orgUnit
 * @property-read RiskPeriod $period
 * @property-read User $owner
 * @property-read User $creator
 * @property-read Collection<int, RiskContextObjective> $objectives
 * @property-read Collection<int, RiskContextStakeholder> $stakeholders
 * @property-read Collection<int, RiskContextRegulation> $regulations
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['owner_id'])]
#[UseFactory(RiskContextFactory::class)]
#[UsePolicy(RiskContextPolicy::class)]
class RiskContext extends Model implements Approvable
{
    use Auditable;
    use HasApprovals;

    /** @use HasFactory<RiskContextFactory> */
    use HasFactory;

    public const int MAX_ROWS = 30;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return ['status' => RiskContextStatus::class];
    }

    public function auditLabel(): ?string
    {
        $this->loadMissing(['orgUnit', 'period']);

        return $this->orgUnit->code.' · '.$this->period->name;
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /**
     * @return BelongsTo<RiskPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(RiskPeriod::class, 'risk_period_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<RiskContextObjective, $this>
     */
    public function objectives(): HasMany
    {
        return $this->hasMany(RiskContextObjective::class)->orderBy('position');
    }

    /**
     * @return HasMany<RiskContextStakeholder, $this>
     */
    public function stakeholders(): HasMany
    {
        return $this->hasMany(RiskContextStakeholder::class)->orderBy('position');
    }

    /**
     * @return HasMany<RiskContextRegulation, $this>
     */
    public function regulations(): HasMany
    {
        return $this->hasMany(RiskContextRegulation::class)->orderBy('position');
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = RiskContextStatus::from($state->value);
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    public function approverId(): int
    {
        return $this->owner_id;
    }

    public function workflowOrgUnitId(): int
    {
        return $this->org_unit_id;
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
        return route('contexts.show', $this);
    }

    public function workflowTitle(): string
    {
        return $this->auditLabel() ?? '';
    }

    // Konteks yang ditolak boleh dihapus agar unit dapat menyusun ulang untuk periode yang sama.
    public function isDeletable(): bool
    {
        return $this->status === RiskContextStatus::Rejected
            || ($this->status->isEditable() && ! $this->hasWorkflowHistory());
    }

    /**
     * FR-WF-04: konteks yang menunggu persetujuan pengguna; data buatannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<RiskContext>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', RiskContextStatus::Submitted)
            ->whereIn('owner_id', Delegations::approverIds($user))
            ->where('created_by', '!=', $user->id);
    }

    /**
     * FR-UM-06: tanpa risks.view-all, hanya konteks unit pengguna (termasuk sub-unit).
     *
     * @param  Builder<RiskContext>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can(Permission::RisksViewAll->value)) {
            return;
        }

        $query->whereIn('org_unit_id', $user->scopedOrgUnitIds());
    }
}
