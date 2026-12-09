<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Enums\ScheduleFrequency;
use App\Domain\Reports\Policies\ReportSchedulePolicy;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan pengiriman, bukan data risiko, sehingga tidak dicatat di audit trail.
 *
 * @property int $id
 * @property int $user_id
 * @property ReportType $type
 * @property ReportFormat $format
 * @property ScheduleFrequency $frequency
 * @property int $day
 * @property ?int $unit_id
 * @property ?int $category_id
 * @property bool $is_active
 * @property ?CarbonImmutable $last_run_on
 * @property-read User $user
 */
#[Fillable(['user_id', 'type', 'format', 'frequency', 'day', 'unit_id', 'category_id', 'is_active'])]
#[UsePolicy(ReportSchedulePolicy::class)]
class ReportSchedule extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'format' => ReportFormat::class,
            'frequency' => ScheduleFrequency::class,
            'day' => 'integer',
            'is_active' => 'boolean',
            'last_run_on' => 'immutable_date',
        ];
    }

    /**
     * @param  Builder<ReportSchedule>  $query
     */
    public function scopeDueOn(Builder $query, CarbonImmutable $date): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $inner) => $inner->whereNull('last_run_on')->orWhereDate('last_run_on', '<', $date->toDateString()))
            ->where(fn (Builder $inner) => $inner
                ->where(fn (Builder $weekly) => $weekly->where('frequency', ScheduleFrequency::Weekly)->where('day', $date->dayOfWeekIso))
                ->orWhere(fn (Builder $monthly) => $monthly->where('frequency', ScheduleFrequency::Monthly)->where('day', $date->day)));
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'unit_id');
    }

    /**
     * @return BelongsTo<RiskCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
