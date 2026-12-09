<?php

declare(strict_types=1);

namespace App\Domain\Users\Enums;

enum UserStatus: string
{
    case Active = 'active';
    // Dikunci manual oleh Super Admin; berbeda dari penguncian otomatis 30 menit (locked_until).
    case Locked = 'locked';
    case Inactive = 'inactive';

    public function label(): string
    {
        return __('users.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Locked => 'warning',
            self::Inactive => 'neutral',
        };
    }
}
