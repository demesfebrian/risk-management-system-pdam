<?php

declare(strict_types=1);

namespace App\Domain\Reports\Jobs;

use App\Domain\Reports\Actions\GenerateReportAction;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\GeneratedReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateReport implements ShouldQueue
{
    use Queueable;

    // Tidak diulang otomatis; pengguna cukup meminta ulang setelah melihat statusnya gagal.
    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $reportId)
    {
    }

    public function handle(GenerateReportAction $generate): void
    {
        $report = GeneratedReport::find($this->reportId);

        if ($report !== null && ! $report->status->isFinished()) {
            $generate->execute($report);
        }
    }

    public function failed(?Throwable $exception): void
    {
        GeneratedReport::query()
            ->whereKey($this->reportId)
            ->whereIn('status', [ReportStatus::Pending, ReportStatus::Processing])
            ->update([
                'status' => ReportStatus::Failed,
                'error' => __('reports.errors.unexpected'),
                'finished_at' => now(),
            ]);
    }
}
