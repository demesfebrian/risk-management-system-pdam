<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Notifications\Actions\EscalateStaleApprovalsAction;
use App\Domain\Notifications\Actions\SendAcceptanceExpiryRemindersAction;
use App\Domain\Notifications\Actions\SendKriValueRemindersAction;
use App\Domain\Notifications\Actions\SendTreatmentRemindersAction;
use Illuminate\Console\Command;

// Dijalankan scheduler sekali sehari; aman dijalankan ulang karena setiap pengingat diklaim di sent_reminders.
class SendRemindersCommand extends Command
{
    protected $signature = 'rms:send-reminders';

    protected $description = 'Mengirim pengingat tenggat mitigasi, masa berlaku penerimaan risiko, nilai KRI yang belum dicatat, dan eskalasi approval yang menggantung (FR-RT-05, FR-RT-10, FR-KRI-06, FR-WF-05)';

    public function handle(SendTreatmentRemindersAction $treatments, SendAcceptanceExpiryRemindersAction $acceptances, SendKriValueRemindersAction $kriValues, EscalateStaleApprovalsAction $escalations): int
    {
        $this->info(__('notifications.command.treatments', ['count' => $treatments->execute()]));
        $this->info(__('notifications.command.acceptances', ['count' => $acceptances->execute()]));
        $this->info(__('notifications.command.kri', ['count' => $kriValues->execute()]));

        $this->info(__('notifications.command.escalated', ['count' => $escalations->execute()]));

        return self::SUCCESS;
    }
}
