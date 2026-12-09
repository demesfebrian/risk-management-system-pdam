<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Data\LoginAttempt;
use App\Domain\Users\Enums\LoginResult;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Memverifikasi kredensial dan menerapkan penguncian akun (FR-UM-01, FR-UM-07).
// Tidak membuat sesi; itu tanggung jawab lapisan HTTP.
class AttemptLoginAction
{
    public const int MAX_ATTEMPTS = 5;

    public const int LOCKOUT_MINUTES = 30;

    public function __construct(private readonly RecordSecurityEventAction $recordEvent)
    {
    }

    public function execute(string $username, #[\SensitiveParameter] string $password): LoginAttempt
    {
        $attempt = DB::transaction(function () use ($username, $password): LoginAttempt {
            $user = User::query()->where('username', $username)->lockForUpdate()->first();

            if ($user === null) {
                // Samakan waktu respons dengan username yang ada agar username tidak bisa ditebak dari timing.
                Hash::check($password, self::dummyHash());

                return new LoginAttempt(LoginResult::InvalidCredentials);
            }

            if ($user->isTemporarilyLocked()) {
                return new LoginAttempt(LoginResult::TemporarilyLocked, $user);
            }

            if (! Hash::check($password, $user->password)) {
                return $this->registerFailure($user);
            }

            if ($user->status !== UserStatus::Active) {
                return new LoginAttempt(
                    $user->status === UserStatus::Locked ? LoginResult::Locked : LoginResult::Inactive,
                    $user,
                );
            }

            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ])->save();

            return new LoginAttempt(LoginResult::Success, $user);
        });

        $this->recordEvent->execute(
            match ($attempt->result) {
                LoginResult::Success => SecurityEvent::LoginSucceeded,
                LoginResult::InvalidCredentials => SecurityEvent::LoginFailed,
                LoginResult::LockedOut => SecurityEvent::AccountLockedOut,
                default => SecurityEvent::LoginBlocked,
            },
            user: $attempt->user,
            username: $username,
        );

        return $attempt;
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(40));
    }

    private function registerFailure(User $user): LoginAttempt
    {
        $attempts = $user->failed_login_attempts + 1;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => now()->addMinutes(self::LOCKOUT_MINUTES),
            ])->save();

            return new LoginAttempt(LoginResult::LockedOut, $user);
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();

        return new LoginAttempt(LoginResult::InvalidCredentials, $user);
    }
}
