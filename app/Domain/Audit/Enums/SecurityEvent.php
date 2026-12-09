<?php

declare(strict_types=1);

namespace App\Domain\Audit\Enums;

enum SecurityEvent: string
{
    case LoginSucceeded = 'login_succeeded';
    case LoginFailed = 'login_failed';
    case LoginBlocked = 'login_blocked';
    case AccountLockedOut = 'account_locked_out';
    case Logout = 'logout';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';
    case AccountCreated = 'account_created';
    case AccountLocked = 'account_locked';
    case AccountUnlocked = 'account_unlocked';
    case AccountDeactivated = 'account_deactivated';
    case AccountActivated = 'account_activated';

    public function label(): string
    {
        return __('audit.security_events.'.$this->value);
    }
}
