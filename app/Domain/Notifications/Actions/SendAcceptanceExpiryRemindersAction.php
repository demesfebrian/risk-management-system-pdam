<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Notifications\AcceptanceExpiryNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Notifications\Support\ReminderLog;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Support\OpinionGivers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

// FR-RT-10: H-30, H-14, H-7, H-1, lalu setelah lewat diulang tiap 7 hari sampai risikonya ditinjau.
class SendAcceptanceExpiryRemindersAction
{
    public const string REMINDER = 'acceptance_expiry';

    private const array DAYS_BEFORE = [1, 7, 14, 30];

    private const int EXPIRED_REPEAT_DAYS = 7;

    public function execute(?CarbonImmutable $today = null): int
    {
        $today ??= RiskTreatment::today();
        $sent = 0;

        RiskTreatment::query()
            ->where('status', TreatmentStatus::Approved)
            ->where('response', TreatmentResponse::Accept)
            ->whereNotNull('valid_until')
            ->where('valid_until', '<=', $today->addDays(max(self::DAYS_BEFORE))->toDateString())
            ->whereHas('risk', fn (Builder $risk) => $risk->whereNotIn('status', [RiskStatus::Closed, RiskStatus::Rejected]))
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
        /** @var CarbonImmutable $validUntil */
        $validUntil = $treatment->valid_until;
        // Dibandingkan sebagai tanggal: valid_until bertanggal UTC sedangkan hari ini mengikuti zona waktu tampilan.
        $daysLeft = (int) CarbonImmutable::parse($today->toDateString())->diffInDays(CarbonImmutable::parse($validUntil->toDateString()), false);

        if ($this->isSuperseded($treatment) || ($daysLeft < 0 && ! Risk::query()->whereKey($treatment->risk_id)->withExpiredAcceptance($today)->exists())) {
            return 0;
        }

        $marker = $daysLeft < 0 ? 'expired:'.intdiv(-$daysLeft - 1, self::EXPIRED_REPEAT_DAYS) : $this->stage($daysLeft);

        if (! ReminderLog::claim(self::REMINDER, $treatment, $marker.':'.$validUntil->toDateString())) {
            return 0;
        }

        $recipients = Recipients::byIds([$treatment->created_by, $treatment->risk->owner_id]);

        // Penerimaan yang sudah lewat membuka kembali selisih terhadap selera, sehingga Ketua Tim MR ikut diberi tahu.
        if ($daysLeft < 0) {
            $recipients = $recipients->merge(OpinionGivers::chairs())->unique('id')->values();
        }

        Notification::send($recipients, new AcceptanceExpiryNotification($treatment, $daysLeft));

        return $recipients->count();
    }

    private function isSuperseded(RiskTreatment $treatment): bool
    {
        return RiskTreatment::query()
            ->where('risk_id', $treatment->risk_id)
            ->where('response', TreatmentResponse::Accept)
            ->where('status', TreatmentStatus::Approved)
            ->where('valid_until', '>', $treatment->valid_until?->toDateString())
            ->exists();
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
