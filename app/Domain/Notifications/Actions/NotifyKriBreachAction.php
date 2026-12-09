<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Kri\Models\KriValue;
use App\Domain\Notifications\Notifications\KriBreachNotification;
use App\Domain\Notifications\Support\Recipients;
use Illuminate\Support\Facades\Notification;

// FR-KRI-04: Risk Owner risiko dan Risk Admin diberi tahu bila status periode terbaru berubah menjadi Kuning atau Merah.
// Koreksi periode lama dan koreksi yang tidak mengubah status tidak memicu notifikasi ulang.
class NotifyKriBreachAction
{
    public function execute(KriValue $kriValue, bool $statusChanged): void
    {
        if (! $statusChanged || ! $kriValue->status->isBreach()) {
            return;
        }

        $newerExists = KriValue::query()
            ->where('risk_kri_id', $kriValue->risk_kri_id)
            ->whereDate('period_start', '>', $kriValue->period_start->toDateString())
            ->exists();

        if ($newerExists) {
            return;
        }

        $kriValue->loadMissing(['riskKri.risk', 'riskKri.kri']);

        $recipients = Recipients::byIds([$kriValue->riskKri->risk->owner_id])
            ->merge(Recipients::riskAdmins())
            ->unique('id');

        Notification::send($recipients, new KriBreachNotification($kriValue));
    }
}
