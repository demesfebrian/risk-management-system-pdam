<?php

declare(strict_types=1);

namespace App\Domain\Reports\Jobs;

use App\Domain\Reports\Actions\RenderTeamReportFileAction;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Models\TeamReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Laporan seluruh perusahaan bisa ratusan halaman, jadi filenya disiapkan di antrean.
class RenderTeamReportFiles implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $reportId)
    {
    }

    public function handle(RenderTeamReportFileAction $render): void
    {
        $report = TeamReport::find($this->reportId);

        if ($report === null || ! $report->isPublished()) {
            return;
        }

        foreach (ReportFormat::cases() as $format) {
            $render->stored($report, $format);
        }
    }
}
