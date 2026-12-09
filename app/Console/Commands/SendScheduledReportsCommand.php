<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Reports\Actions\SendScheduledReportsAction;
use Illuminate\Console\Command;

// Dijalankan scheduler sekali sehari; aman dijalankan ulang karena tiap jadwal hanya diklaim sekali per hari.
class SendScheduledReportsCommand extends Command
{
    protected $signature = 'rms:send-scheduled-reports';

    protected $description = 'Meminta laporan terjadwal yang jatuh tempo hari ini (FR-RP-07)';

    public function handle(SendScheduledReportsAction $send): int
    {
        $this->info(__('notifications.command.scheduled_reports', ['count' => $send->execute()]));

        return self::SUCCESS;
    }
}
