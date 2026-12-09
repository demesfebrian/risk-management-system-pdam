<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Support\NotificationText;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Users\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Storage;

// FR-RP-07: laporan terjadwal dilampirkan di email; file yang terlalu besar hanya dapat diunduh dari aplikasi.
class ScheduledReportNotification extends RmsNotification
{
    public function __construct(public readonly GeneratedReport $report)
    {
    }

    public function kind(): string
    {
        return 'report.scheduled';
    }

    public function title(): string
    {
        return NotificationText::make('report_scheduled.title', ['type' => $this->report->type->label()]);
    }

    public function body(): string
    {
        return NotificationText::make('report_scheduled.body', [
            'type' => $this->report->type->label(),
            'format' => $this->report->format->label(),
            'days' => (int) config('rms.reports.retention_days'),
        ]);
    }

    public function url(): string
    {
        return route('reports.index');
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = parent::toMail($notifiable);
        $disk = $this->report->disk;
        $path = $this->report->path;

        if ($disk !== null && $path !== null
            && (int) $this->report->size <= (int) config('rms.reports.max_mail_attachment_bytes')
            && Storage::disk($disk)->exists($path)) {
            $mail->attachData(Storage::disk($disk)->get($path) ?? '', (string) $this->report->file_name, ['mime' => $this->report->format->mimeType()]);
        }

        return $mail;
    }
}
