<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Policies\RiskPeriodPolicy;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\RiskPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property PeriodType $type
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property PeriodStatus $status
 * @property ?\Illuminate\Support\Carbon $closed_at
 * @property ?int $closed_by
 * @property-read ?User $closedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RiskPeriodLog> $logs
 */
#[Fillable(['name', 'type', 'start_date', 'end_date'])]
#[UseFactory(RiskPeriodFactory::class)]
#[UsePolicy(RiskPeriodPolicy::class)]
class RiskPeriod extends Model
{
    use Auditable;
    /** @use HasFactory<RiskPeriodFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'type' => PeriodType::class,
            'status' => PeriodStatus::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<RiskPeriodLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(RiskPeriodLog::class)->latest('id');
    }

    /**
     * @param  Builder<RiskPeriod>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', PeriodStatus::Open);
    }

    public function isClosed(): bool
    {
        return $this->status === PeriodStatus::Closed;
    }

    // BR-05: dipanggil modul lain sebelum mengubah data yang terikat ke periode ini.
    public function ensureOpen(): void
    {
        if ($this->isClosed()) {
            throw new PeriodClosedException($this);
        }
    }

    public function contains(CarbonImmutable $date): bool
    {
        return $date->betweenIncluded($this->start_date, $this->end_date);
    }
}
