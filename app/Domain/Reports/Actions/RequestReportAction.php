<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Exceptions\TooManyPendingReportsException;
use App\Domain\Reports\Jobs\GenerateReport;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Users\Models\User;

// FR-RP-05, NFR-01: laporan dibuat di queue worker agar layar pengguna tidak tertahan.
class RequestReportAction
{
    public function execute(User $user, ReportType $type, ReportFormat $format, ReportFilters $filters, ?ReportSchedule $schedule = null): GeneratedReport
    {
        // Batas antrean per pengguna mencegah queue penuh oleh satu orang; permintaan yang macet lebih dari
        // satu jam (misalnya worker mati) tidak dihitung agar pengguna tidak terkunci.
        $max = (int) config('rms.reports.max_pending');
        $pending = GeneratedReport::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [ReportStatus::Pending, ReportStatus::Processing])
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($pending >= $max) {
            throw TooManyPendingReportsException::limit($max);
        }

        $report = GeneratedReport::create([
            'user_id' => $user->id,
            'schedule_id' => $schedule?->id,
            'type' => $type,
            'format' => $format,
            'filters' => $filters->toArray(),
            'status' => ReportStatus::Pending,
        ]);

        GenerateReport::dispatch($report->id)->afterCommit();

        return $report;
    }
}
