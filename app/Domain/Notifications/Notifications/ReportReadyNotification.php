<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Reports\Models\GeneratedReport;

// FR-RP-05, FR-NT-01: laporan dari queue sudah dapat diunduh.
class ReportReadyNotification extends RmsNotification
{
    public function __construct(public readonly GeneratedReport $report)
    {
    }

    public function kind(): string
    {
        return 'report.ready';
    }

    public function title(): string
    {
        return NotificationText::make('report_ready.title', ['type' => $this->report->type->label()]);
    }

    public function body(): string
    {
        return NotificationText::make('report_ready.body', [
            'type' => $this->report->type->label(),
            'format' => $this->report->format->label(),
            'days' => (int) config('rms.reports.retention_days'),
        ]);
    }

    public function url(): string
    {
        return route('reports.index');
    }
}
