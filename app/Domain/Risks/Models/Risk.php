<?php

declare(strict_types=1);

namespace App\Domain\Risks\Models;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Attachments\Concerns\HasAttachments;
use App\Domain\Attachments\Contracts\Attachable;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Contexts\Models\RiskContextObjective;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Policies\RiskPolicy;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Support\Delegations;
use Carbon\CarbonImmutable;
use Database\Factories\RiskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @property int $id
 * @property string $code
 * @property string $title
 * @property ?string $description
 * @property int $org_unit_id
 * @property int $risk_category_id
 * @property ?int $process_area_id
 * @property bool $public_health
 * @property bool $needs_reassessment
 * @property ?string $objective
 * @property ?int $risk_context_objective_id
 * @property ?string $sop_code
 * @property ?string $sop_reference
 * @property int $owner_id
 * @property CarbonImmutable $identified_at
 * @property RiskStatus $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read OrgUnit $orgUnit
 * @property-read RiskCategory $category
 * @property-read ?RiskContextObjective $contextObjective
 * @property-read User $owner
 * @property-read User $creator
 * @property-read Collection<int, RiskCause> $causes
 * @property-read Collection<int, RiskImpact> $impacts
 * @property-read Collection<int, \App\Domain\Attachments\Models\Attachment> $attachments
 * @property-read Collection<int, RiskAssessment> $assessments
 * @property-read Collection<int, RiskTreatment> $treatments
 * @property-read Collection<int, Incident> $incidents
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['title', 'description', 'org_unit_id', 'risk_category_id', 'process_area_id', 'public_health', 'objective', 'risk_context_objective_id', 'sop_code', 'sop_reference', 'owner_id', 'identified_at'])]
#[UseFactory(RiskFactory::class)]
#[UsePolicy(RiskPolicy::class)]
class Risk extends Model implements Approvable, Attachable
{
    use Auditable;
    use HasApprovals;
    use HasAttachments;

    /** @use HasFactory<RiskFactory> */
    use HasFactory;

    public const int MAX_FACTORS = 20;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'identified_at' => 'immutable_date',
            'public_health' => 'boolean',
            'needs_reassessment' => 'boolean',
            'status' => RiskStatus::class,
        ];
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
     * @return BelongsTo<RiskCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class, 'risk_category_id');
    }

    // Buku Pedoman v8 bagian 3.9: kategori tertentu dan risiko kesehatan masyarakat tidak boleh diterima.
    public function acceptanceAllowed(): bool
    {
        $this->loadMissing('category.parent');

        return ! $this->public_health && $this->category->effectiveAllowsAcceptance();
    }

    /**
     * @return BelongsTo<ProcessArea, $this>
     */
    public function processArea(): BelongsTo
    {
        return $this->belongsTo(ProcessArea::class);
    }

    /**
     * @return BelongsTo<RiskContextObjective, $this>
     */
    public function contextObjective(): BelongsTo
    {
        return $this->belongsTo(RiskContextObjective::class, 'risk_context_objective_id');
    }

    // Sasaran dari konteks dan teks lama tampil bersama agar isian sebelum modul konteks ada tidak hilang.
    public function objectiveText(): ?string
    {
        return implode("\n", array_filter([$this->contextObjective?->summary(), $this->objective])) ?: null;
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
     * @return HasMany<RiskCause, $this>
     */
    public function causes(): HasMany
    {
        return $this->hasMany(RiskCause::class)->orderBy('position');
    }

    /**
     * @return HasMany<RiskImpact, $this>
     */
    public function impacts(): HasMany
    {
        return $this->hasMany(RiskImpact::class)->orderBy('position');
    }

    /**
     * @return HasMany<RiskAssessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class);
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /**
     * @return HasMany<RiskKri, $this>
     */
    public function kris(): HasMany
    {
        return $this->hasMany(RiskKri::class)->orderBy('id');
    }

    // Penilaian periode terbaru yang belum ditolak, dipakai sebagai dasar perbandingan dengan appetite (FR-RT-07).
    public function latestAssessment(): ?RiskAssessment
    {
        return $this->assessments()
            ->where('status', '!=', AssessmentStatus::Rejected)
            ->orderByDesc(RiskPeriod::query()->select('start_date')->whereColumn('risk_periods.id', 'risk_assessments.risk_period_id'))
            ->orderByDesc('id')
            ->with(['scores', 'risk.category.parent'])
            ->first();
    }

    /**
     * @return HasMany<RiskTreatment, $this>
     */
    public function treatments(): HasMany
    {
        return $this->hasMany(RiskTreatment::class)->orderBy('id');
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = RiskStatus::from($state->value);
    }

    public function makerId(): int
    {
        return $this->created_by;
    }

    // Risk Owner yang dipilih saat identifikasi menjadi approver risiko ini.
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
        return false;
    }

    public function ensureWorkflowOpen(): void
    {
    }

    public function workflowUrl(): string
    {
        return route('risks.show', $this);
    }

    public function workflowTitle(): string
    {
        return $this->code.' '.$this->title;
    }

    /**
     * FR-WF-04: risiko yang menunggu persetujuan pengguna; data buatannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<Risk>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', RiskStatus::Submitted)
            ->whereIn('owner_id', Delegations::approverIds($user))
            ->where('created_by', '!=', $user->id);
    }

    /**
     * Risk Owner yang berwenang atas unit ini atau unit induknya (mis. Kepala Bagian untuk sub-bagiannya).
     *
     * @return Collection<int, User>
     */
    public static function ownerCandidatesFor(OrgUnit $unit): Collection
    {
        return User::query()
            ->role(Role::RiskOwner->value)
            ->where('status', UserStatus::Active)
            ->whereHas('orgUnits', fn (Builder $query) => $query->whereIn('org_units.id', $unit->selfAndAncestorIds()))
            ->orderBy('name')
            ->get();
    }

    /**
     * FR-UM-06: Risk Officer dan Risk Owner hanya melihat risiko unitnya (termasuk sub-unit).
     *
     * @param  Builder<Risk>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can(Permission::RisksViewAll->value)) {
            return;
        }

        $query->whereIn('org_unit_id', $user->scopedOrgUnitIds());
    }

    /**
     * FR-RT-10: masa berlaku penerimaan habis dan belum ada penanganan penggantinya, sehingga risiko perlu ditinjau.
     *
     * @param  Builder<Risk>  $query
     */
    public function scopeWithExpiredAcceptance(Builder $query, ?CarbonImmutable $today = null): void
    {
        $date = ($today ?? RiskTreatment::today())->toDateString();

        $query->whereNotIn('risks.status', [RiskStatus::Closed, RiskStatus::Rejected])
            ->whereHas('treatments', fn (Builder $expired) => $expired
                ->where('response', TreatmentResponse::Accept)
                ->where('status', TreatmentStatus::Approved)
                ->where('valid_until', '<', $date)
                // Mitigasi yang disetujui sesudahnya tetap dihitung sebagai tindak lanjut walau sudah selesai.
                ->whereNotExists(fn (QueryBuilder $newer) => $newer->from('risk_treatments as newer')
                    ->whereColumn('newer.risk_id', 'risk_treatments.risk_id')
                    ->whereColumn('newer.id', '>', 'risk_treatments.id')
                    ->where('newer.status', TreatmentStatus::Approved->value)
                    ->where('newer.response', '!=', TreatmentResponse::Accept->value)))
            ->whereDoesntHave('treatments', fn (Builder $covering) => $covering
                ->where('status', TreatmentStatus::Approved)
                ->where(fn (Builder $either) => $either
                    ->where(fn (Builder $plan) => $plan->where('response', '!=', TreatmentResponse::Accept)->whereNull('completed_at'))
                    ->orWhere(fn (Builder $valid) => $valid
                        ->where('response', TreatmentResponse::Accept)
                        ->where(fn (Builder $until) => $until->whereNull('valid_until')->orWhere('valid_until', '>=', $date)))));
    }

    /**
     * FR-RR-07: filter unit mencakup sub-unit dan filter kategori level 1 mencakup sub-kategorinya.
     *
     * @param  Builder<Risk>  $query
     */
    public function scopeFiltered(Builder $query, RiskFilters $filters): void
    {
        $query
            ->when($filters->search, function (Builder $query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(fn (Builder $inner) => $inner->where('code', 'like', $term)->orWhere('title', 'like', $term)->orWhere('sop_code', 'like', $term)->orWhere('sop_reference', 'like', $term));
            })
            ->when($filters->unitId, fn (Builder $query, int $unitId) => $query->whereIn('org_unit_id', OrgUnit::withDescendantIds([$unitId])))
            ->when($filters->categoryId, fn (Builder $query, int $categoryId) => $query->where(
                fn (Builder $inner) => $inner->where('risk_category_id', $categoryId)
                    ->orWhereIn('risk_category_id', RiskCategory::query()->where('parent_id', $categoryId)->select('id'))
            ))
            ->when($filters->processAreaId, fn (Builder $query, int $areaId) => $query->where('process_area_id', $areaId))
            ->when($filters->needsReassessment, fn (Builder $query) => $query->where('needs_reassessment', true))
            ->when($filters->status, fn (Builder $query, RiskStatus $status) => $query->where('status', $status));
    }
}
