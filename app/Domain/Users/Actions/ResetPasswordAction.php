<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Data\UserCredentials;
use App\Domain\Users\Models\User;

// FR-UM-04: Super Admin men-generate ulang password; pengguna wajib menggantinya saat login berikutnya.
// Tanpa actor berarti dijalankan dari CLI oleh pengelola server (rms:reset-password).
class ResetPasswordAction
{
    public function __construct(
        private readonly GeneratePasswordAction $generatePassword,
        private readonly RecordSecurityEventAction $recordEvent,
    ) {
    }

    public function execute(User $user, ?User $actor): UserCredentials
    {
        $password = $this->generatePassword->execute();

        // Hash password berubah sehingga sesi lama pengguna diputus oleh middleware auth.session.
        $user->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        $this->recordEvent->execute(SecurityEvent::PasswordReset, user: $user, actor: $actor);

        return new UserCredentials($user, $password);
    }
}
