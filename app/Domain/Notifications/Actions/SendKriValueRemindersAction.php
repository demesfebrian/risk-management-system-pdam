<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Notifications\Notifications\KriValueMissingNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Notifications\Support\ReminderLog;
use App\Domain\Risks\Enums\RiskStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

// FR-KRI-06: maker unit diingatkan sekali bila nilai periode yang sudah berakhir belum dicatat 5 hari setelahnya.
// KRI harian tidak diingatkan agar tidak membanjiri notifikasi.
class SendKriValueRemindersAction
{
    public const string REMINDER = 'kri_value_missing';

    public const int GRACE_DAYS = 5;

    public function execute(?CarbonImmutable $today = null): int
    {
        $today ??= RiskKri::today();
        $sent = 0;
        $makers = [];

        RiskKri::query()
            ->where('status', RiskKriStatus::Approved)
            ->whereHas('kri', fn (Builder $kri) => $kri->where('frequency', '!=', KriFrequency::Daily))
            ->whereHas('risk', fn (Builder $risk) => $risk->whereNotIn('status', [RiskStatus::Closed, RiskStatus::Rejected]))
            ->with(['risk', 'kri'])
            ->chunkById(200, function ($riskKris) use ($today, &$sent, &$makers): void {
                foreach ($riskKris as $riskKri) {
                    $frequency = $riskKri->kri->frequency;
                    $periodStart = $frequency->previousPeriodStart($today);
                    $periodEnd = $frequency->periodEnd($periodStart);

                    // Periode yang berakhir sebelum KRI dipasang tidak ditagih.
                    if ($today->lessThan($periodEnd->addDays(self::GRACE_DAYS)) || $periodEnd->lessThan($riskKri->created_at->toImmutable()->startOfDay())) {
                        continue;
                    }

                    $recorded = KriValue::query()
                        ->where('risk_kri_id', $riskKri->id)
                        ->whereDate('period_start', $periodStart->toDateString())
                        ->exists();

                    if ($recorded || ! ReminderLog::claim(self::REMINDER, $riskKri, $periodStart->toDateString())) {
                        continue;
                    }

                    $recipients = $makers[$riskKri->risk->org_unit_id] ??= Recipients::makersFor($riskKri->risk->org_unit_id);
                    Notification::send($recipients, new KriValueMissingNotification($riskKri, $periodStart));
                    $sent += $recipients->count();
                }
            });

        return $sent;
    }
}
