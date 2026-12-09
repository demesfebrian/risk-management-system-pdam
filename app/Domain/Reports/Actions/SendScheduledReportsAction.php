<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Exceptions\TooManyPendingReportsException;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Users\Enums\UserStatus;
use Carbon\CarbonImmutable;

// FR-RP-07: jadwal yang jatuh tempo hari ini diminta ke queue; tiap jadwal diklaim sekali per hari lewat last_run_on.
class SendScheduledReportsAction
{
    public function __construct(private readonly RequestReportAction $requestReport)
    {
    }

    public function execute(?CarbonImmutable $now = null): int
    {
        $today = ($now ?? CarbonImmutable::now((string) config('app.display_timezone')))->startOfDay();
        $requested = 0;

        ReportSchedule::query()->dueOn($today)->with('user')->chunkById(100, function ($schedules) use ($today, &$requested): void {
            foreach ($schedules as $schedule) {
                $requested += $this->run($schedule, $today);
            }
        });

        return $requested;
    }

    private function run(ReportSchedule $schedule, CarbonImmutable $today): int
    {
        $claimed = ReportSchedule::query()
            ->whereKey($schedule->id)
            ->where(fn ($query) => $query->whereNull('last_run_on')->orWhereDate('last_run_on', '<', $today->toDateString()))
            ->update(['last_run_on' => $today->toDateString()]);

        $user = $schedule->user;

        // Tanpa email, laporan terjadwal tidak punya tujuan; hak pengguna dapat berubah sejak jadwal dibuat.
        if ($claimed === 0 || $user->status !== UserStatus::Active || blank($user->email) || ! $user->can('create', GeneratedReport::class)) {
            return 0;
        }

        $periodId = $schedule->type->usesPeriod() ? BuildDashboardAction::defaultPeriodId($user) : null;

        if ($schedule->type->usesPeriod() && $periodId === null) {
            return 0;
        }

        $filters = new ReportFilters(
            periodId: $periodId,
            unitId: $schedule->unit_id,
            categoryId: $schedule->category_id,
            from: $schedule->type->usesDateRange() ? $today->startOfYear() : null,
            to: $schedule->type->usesDateRange() ? $today : null,
        );

        try {
            $this->requestReport->execute($user, $schedule->type, $schedule->format, $filters, $schedule);
        } catch (TooManyPendingReportsException) {
            return 0;
        }

        return 1;
    }
}
