<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Notifications\Notifications\ReportReadyNotification;
use App\Domain\Notifications\Notifications\ScheduledReportNotification;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\GeneratedReport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateReportAction
{
    public function __construct(
        private readonly BuildReportDocumentAction $buildDocument,
        private readonly RenderPdfReportAction $renderPdf,
        private readonly RenderXlsxReportAction $renderXlsx,
    ) {
    }

    public function execute(GeneratedReport $report): void
    {
        $user = $report->user;

        // Hak pengguna dapat berubah selama permintaan menunggu di antrean.
        if (! $user->can('create', GeneratedReport::class)) {
            $report->update(['status' => ReportStatus::Failed, 'error' => __('reports.errors.forbidden'), 'finished_at' => now()]);

            return;
        }

        $report->update(['status' => ReportStatus::Processing, 'started_at' => now()]);

        $document = $this->buildDocument->execute($report->type, $user, $report->reportFilters());
        $contents = match ($report->format) {
            ReportFormat::Pdf => $this->renderPdf->execute($document),
            ReportFormat::Xlsx => $this->renderXlsx->execute($document),
        };

        $disk = (string) config('rms.reports.disk');
        $path = $report->user_id.'/'.Str::uuid()->toString().'.'.$report->format->value;
        Storage::disk($disk)->put($path, $contents);

        $stamp = $report->created_at->timezone((string) config('app.display_timezone'))->format('Ymd-Hi');

        $report->update([
            'status' => ReportStatus::Completed,
            'disk' => $disk,
            'path' => $path,
            'file_name' => Str::slug($report->type->label()).'-'.$stamp.'.'.$report->format->value,
            'size' => strlen($contents),
            'finished_at' => now(),
        ]);

        // FR-RP-07: laporan terjadwal dikirim sebagai lampiran email; permintaan manual cukup diberi tahu sudah siap.
        $user->notify($report->schedule_id !== null ? new ScheduledReportNotification($report) : new ReportReadyNotification($report));
    }
}
