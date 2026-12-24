<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Models;

use App\Domain\Attachments\Concerns\HasAttachments;
use App\Domain\Attachments\Contracts\Attachable;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Policies\IncidentPolicy;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Support\Delegations;
use Carbon\CarbonImmutable;
use Database\Factories\IncidentFactory;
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
 * @property string $code
 * @property string $title
 * @property string $description
 * @property string $cause
 * @property ?string $location
 * @property ?string $immediate_action
 * @property ?string $disruption_hours
 * @property ?int $affected_customers
 * @property int $org_unit_id
 * @property int $incident_type_id
 * @property int $risk_category_id
 * @property ?int $risk_id
 * @property CarbonImmutable $occurred_at
 * @property ?string $occurred_time
 * @property CarbonImmutable $discovered_at
 * @property string $potential_loss
 * @property string $actual_loss
 * @property string $recovery_amount
 * @property string $net_loss
 * @property int $verifier_id
 * @property IncidentStatus $status
 * @property ?\Illuminate\Support\Carbon $escalated_at
 * @property ?CarbonImmutable $closed_at
 * @property ?int $closed_by
 * @property ?string $closing_note
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read OrgUnit $orgUnit
 * @property-read IncidentType $type
 * @property-read RiskCategory $category
 * @property-read ?Risk $risk
 * @property-read User $verifier
 * @property-read User $creator
 * @property-read ?User $closer
 * @property-read Collection<int, IncidentAction> $actions
 * @property-read Collection<int, \App\Domain\Attachments\Models\Attachment> $attachments
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['title', 'description', 'cause', 'location', 'immediate_action', 'disruption_hours', 'affected_customers', 'org_unit_id', 'incident_type_id', 'risk_category_id', 'risk_id', 'occurred_at', 'occurred_time', 'discovered_at', 'potential_loss', 'actual_loss', 'recovery_amount', 'verifier_id'])]
#[UseFactory(IncidentFactory::class)]
#[UsePolicy(IncidentPolicy::class)]
class Incident extends Model implements Approvable, Attachable
{
    use Auditable;
    use HasApprovals;
    use HasAttachments;

    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_date',
            'discovered_at' => 'immutable_date',
            'closed_at' => 'immutable_date',
            'potential_loss' => 'decimal:2',
            'actual_loss' => 'decimal:2',
            'recovery_amount' => 'decimal:2',
            'net_loss' => 'decimal:2',
            'status' => IncidentStatus::class,
            'escalated_at' => 'datetime',
        ];
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.display_timezone'))->startOfDay();
    }

    public function auditLabel(): ?string
    {
        return $this->code.' '.$this->title;
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /**
     * @return BelongsTo<IncidentType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class, 'incident_type_id');
    }

    /**
     * @return BelongsTo<RiskCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class, 'risk_category_id');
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
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<IncidentAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(IncidentAction::class)->orderBy('due_date')->orderBy('id');
    }

    public function hasOpenActions(): bool
    {
        return $this->actions()->whereNull('completed_at')->exists();
    }

    /**
     * Risk Owner unit insiden atau unit induknya; pelapor tidak dapat memverifikasi laporannya sendiri (BR-06).
     *
     * @return Collection<int, User>
     */
    public static function verifierCandidatesFor(OrgUnit $unit, ?User $reporter = null): Collection
    {
        return Risk::ownerCandidatesFor($unit)
            ->reject(fn (User $user): bool => $reporter !== null && $user->id === $reporter->id)
            ->values();
    }

    /**
     * FR-LE-04: risiko di register unit yang sama yang masih dipantau.
     *
     * @return Collection<int, Risk>
     */
    public static function linkableRisksFor(int $orgUnitId): Collection
    {
        return Risk::query()
            ->where('org_unit_id', $orgUnitId)
            ->whereNotIn('status', [RiskStatus::Rejected, RiskStatus::Closed])
            ->orderBy('code')
            ->get();
    }

    /**
     * PIC tindakan korektif: akun aktif di unit insiden, unit induknya, atau sub-unitnya.
     *
     * @return Collection<int, User>
     */
    public function picCandidates(): Collection
    {
        $unit = $this->orgUnit;
        $unitIds = array_values(array_unique([...$unit->selfAndAncestorIds(), ...OrgUnit::withDescendantIds([$unit->id])]));

        return User::query()
            ->where('status', UserStatus::Active)
            ->whereHas('orgUnits', fn (Builder $query) => $query->whereIn('org_units.id', $unitIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  Builder<Incident>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can(Permission::RisksViewAll->value)) {
            return;
        }

        $query->whereIn('org_unit_id', $user->scopedOrgUnitIds());
    }

    /**
     * FR-WF-04: laporan yang menunggu verifikasi pengguna; laporannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<Incident>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', IncidentStatus::Submitted)
            ->whereIn('verifier_id', Delegations::approverIds($user))
            ->where('created_by', '!=', $user->id);
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = IncidentStatus::from($state->value);
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    public function approverId(): int
    {
        return $this->verifier_id;
    }

    public function workflowOrgUnitId(): int
    {
        return $this->org_unit_id;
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
        return route('incidents.show', $this);
    }

    public function workflowTitle(): string
    {
        return $this->code.' '.$this->title;
    }
}
