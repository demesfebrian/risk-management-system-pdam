<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;

// FR-UM-04: mengunci, membuka, menonaktifkan, dan mengaktifkan kembali akun.
class ChangeUserStatusAction
{
    public function __construct(private readonly RecordSecurityEventAction $recordEvent)
    {
    }

    public function execute(User $user, UserStatus $status, User $actor): User
    {
        $previous = $user->status;

        $user->forceFill(['status' => $status]);

        if ($status === UserStatus::Active) {
            // Membuka akun juga melepas penguncian otomatis akibat salah password.
            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null]);
        }

        $user->save();

        $event = match ($status) {
            UserStatus::Active => $previous === UserStatus::Inactive
                ? SecurityEvent::AccountActivated
                : SecurityEvent::AccountUnlocked,
            UserStatus::Locked => SecurityEvent::AccountLocked,
            UserStatus::Inactive => SecurityEvent::AccountDeactivated,
        };

        $this->recordEvent->execute($event, user: $user, actor: $actor);

        return $user;
    }
}
