<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Notifications\TreatmentDueNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Notifications\Support\ReminderLog;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

// FR-RT-05: H-14, H-7, H-1, lalu overdue di hari pertama lewat tenggat dan diulang tiap 7 hari sampai selesai.
class SendTreatmentRemindersAction
{
    public const string REMINDER = 'treatment_due';

    private const array DAYS_BEFORE = [1, 7, 14];

    private const int OVERDUE_REPEAT_DAYS = 7;

    public function execute(?CarbonImmutable $today = null): int
    {
        $today ??= RiskTreatment::today();
        $sent = 0;

        RiskTreatment::query()
            ->where('status', TreatmentStatus::Approved)
            ->where('response', '!=', TreatmentResponse::Accept)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->where('due_date', '<=', $today->addDays(max(self::DAYS_BEFORE))->toDateString())
            ->with('risk')
            ->chunkById(200, function ($treatments) use ($today, &$sent): void {
                foreach ($treatments as $treatment) {
                    $sent += $this->remind($treatment, $today);
                }
            });

        return $sent;
    }

    private function remind(RiskTreatment $treatment, CarbonImmutable $today): int
    {
        /** @var CarbonImmutable $due */
        $due = $treatment->due_date;
        $daysLeft = (int) $today->diffInDays($due, false);

        // Tenggat disertakan di penanda agar perpanjangan memulai ulang rangkaian pengingat.
        $marker = $daysLeft < 0
            ? 'overdue:'.intdiv(-$daysLeft - 1, self::OVERDUE_REPEAT_DAYS).':'.$due->toDateString()
            : $this->stage($daysLeft).':'.$due->toDateString();

        if (! ReminderLog::claim(self::REMINDER, $treatment, $marker)) {
            return 0;
        }

        $recipients = Recipients::byIds([$treatment->pic_id, $treatment->created_by]);
        Notification::send($recipients, new TreatmentDueNotification($treatment, $daysLeft));

        return $recipients->count();
    }

    // Tahap terdekat yang sudah tercapai, sehingga satu hari yang terlewat tidak menghilangkan pengingat.
    private function stage(int $daysLeft): string
    {
        foreach (self::DAYS_BEFORE as $days) {
            if ($daysLeft <= $days) {
                return 'h'.$days;
            }
        }

        return 'h'.max(self::DAYS_BEFORE);
    }
}
