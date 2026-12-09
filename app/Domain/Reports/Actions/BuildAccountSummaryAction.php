<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;

// Ringkasan akun untuk dashboard Super Admin, yang tidak melihat data risiko.
class BuildAccountSummaryAction
{
    /**
     * @return array{active: int, locked: int, inactive: int, password_expired: int}
     */
    public function execute(): array
    {
        $users = User::query()->get(['id', 'status', 'locked_until', 'password_changed_at']);

        return [
            'active' => $users->where('status', UserStatus::Active)->count(),
            'locked' => $users->filter(fn (User $user): bool => $user->status === UserStatus::Locked || $user->isTemporarilyLocked())->count(),
            'inactive' => $users->where('status', UserStatus::Inactive)->count(),
            'password_expired' => $users->filter(fn (User $user): bool => $user->status === UserStatus::Active && $user->passwordExpired())->count(),
        ];
    }
}
