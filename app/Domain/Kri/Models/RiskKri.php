<?php

declare(strict_types=1);

namespace App\Domain\Kri\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Policies\RiskKriPolicy;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Concerns\HasApprovals;
use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Support\Delegations;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $risk_id
 * @property int $kri_id
 * @property ?string $yellow_threshold
 * @property ?string $red_threshold
 * @property ?int $responsible_id
 * @property RiskKriStatus $status
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Risk $risk
 * @property-read Kri $kri
 * @property-read User $creator
 * @property-read ?User $responsible
 * @property-read Collection<int, KriValue> $values
 * @property-read ?KriValue $latestValue
 * @property-read Collection<int, \App\Domain\Workflow\Models\Approval> $approvals
 */
#[Fillable(['yellow_threshold', 'red_threshold', 'responsible_id'])]
#[UsePolicy(RiskKriPolicy::class)]
class RiskKri extends Model implements Approvable
{
    use Auditable;
    use HasApprovals;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'yellow_threshold' => 'decimal:4',
            'red_threshold' => 'decimal:4',
            'status' => RiskKriStatus::class,
        ];
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.display_timezone'))->startOfDay();
    }

    // Dibandingkan sebagai tanggal: tengah malam UTC jatuh sesudah tengah malam WIB, sehingga periode yang mulai hari ini akan ikut tertolak.
    public static function periodHasStarted(CarbonImmutable $periodStart): bool
    {
        return $periodStart->toDateString() <= self::today()->toDateString();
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
     * @return BelongsTo<Kri, $this>
     */
    public function kri(): BelongsTo
    {
        return $this->belongsTo(Kri::class);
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
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    // Formulir D.6: tanpa penunjukan khusus, Risk Owner yang bertanggung jawab atas KRI.
    public function responsibleUser(): User
    {
        return $this->responsible ?? $this->risk->owner;
    }

    /**
     * @return HasMany<KriValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(KriValue::class)->orderBy('period_start');
    }

    /**
     * @return HasOne<KriValue, $this>
     */
    public function latestValue(): HasOne
    {
        return $this->hasOne(KriValue::class)->latestOfMany('period_start');
    }

    public function evaluate(float $value): KriStatus
    {
        return KriStatus::evaluate(
            $value,
            $this->yellow_threshold !== null ? (float) $this->yellow_threshold : null,
            $this->red_threshold !== null ? (float) $this->red_threshold : null,
            $this->kri->direction,
        );
    }

    // Nilai hanya dicatat terhadap ambang yang sudah disetujui Risk Owner.
    public function acceptsValues(): bool
    {
        return $this->status === RiskKriStatus::Approved;
    }

    /**
     * @param  Builder<RiskKri>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('risk', fn (Builder $risk) => $risk->visibleTo($user));
    }

    /**
     * Status warna dari nilai periode terbaru.
     *
     * @param  Builder<RiskKri>  $query
     */
    public function scopeWithLatestStatus(Builder $query, KriStatus $status): void
    {
        $query->whereHas('latestValue', fn (Builder $value) => $value->where('status', $status));
    }

    /**
     * FR-WF-04: data buatannya sendiri tidak ikut (BR-06).
     *
     * @param  Builder<RiskKri>  $query
     */
    public function scopeAwaitingApprovalBy(Builder $query, User $user): void
    {
        $query->where('status', RiskKriStatus::Submitted)
            ->where('created_by', '!=', $user->id)
            ->whereHas('risk', fn (Builder $risk) => $risk->whereIn('owner_id', Delegations::approverIds($user)));
    }

    public function workflowState(): ?WorkflowState
    {
        return WorkflowState::tryFrom($this->status->value);
    }

    public function applyWorkflowState(WorkflowState $state): void
    {
        $this->status = RiskKriStatus::from($state->value);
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
        return route('kri.show', $this);
    }

    public function workflowTitle(): string
    {
        $this->loadMissing(['risk', 'kri']);

        return $this->risk->code.' · '.$this->kri->name;
    }
}
