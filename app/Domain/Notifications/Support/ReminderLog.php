<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Klaim atomik lewat unique key: bila perintah terjalankan dua kali, pengingat yang sama tidak terkirim ulang.
final class ReminderLog
{
    public static function claim(string $reminder, Model $remindable, string $marker): bool
    {
        return DB::table('sent_reminders')->insertOrIgnore([
            'reminder' => $reminder,
            'remindable_type' => $remindable->getMorphClass(),
            'remindable_id' => $remindable->getKey(),
            'marker' => $marker,
            'sent_at' => now(),
        ]) === 1;
    }
}
