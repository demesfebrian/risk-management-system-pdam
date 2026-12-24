<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

use Illuminate\Notifications\DatabaseNotification;

final class NotificationLink
{
    // Hanya tautan ke aplikasi ini yang diikuti agar data notifikasi tidak bisa dipakai untuk open redirect.
    public static function resolve(DatabaseNotification $notification): string
    {
        $url = (string) ($notification->data['url'] ?? '');

        return str_starts_with($url, url('/').'/') || $url === url('/') ? $url : route('notifications.index');
    }
}
