<?php

declare(strict_types=1);

namespace App\Domain\Users\Enums;

enum LoginResult
{
    case Success;
    case InvalidCredentials;
    // Percobaan gagal ke-5 yang baru saja memicu penguncian 30 menit.
    case LockedOut;
    case TemporarilyLocked;
    case Locked;
    case Inactive;
}
