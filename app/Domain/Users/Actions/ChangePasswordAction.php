<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Models\User;

// FR-UM-03, FR-UM-07: penggantian password oleh pengguna sendiri memulai ulang masa berlaku 90 hari.
class ChangePasswordAction
{
    public function __construct(private readonly RecordSecurityEventAction $recordEvent)
    {
    }

    public function execute(User $user, #[\SensitiveParameter] string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $this->recordEvent->execute(SecurityEvent::PasswordChanged, user: $user, actor: $user);
    }
}
