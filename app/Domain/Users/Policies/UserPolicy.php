<?php

declare(strict_types=1);

namespace App\Domain\Users\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::UsersManage->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::UsersManage->value);
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->can(Permission::UsersManage->value);
    }

    // Pengguna mengganti password sendiri lewat halaman ganti password, bukan reset.
    public function resetPassword(User $actor, User $user): bool
    {
        return $actor->can(Permission::UsersManage->value) && $actor->isNot($user);
    }

    // Mencegah Super Admin mengunci atau menonaktifkan akunnya sendiri.
    public function changeStatus(User $actor, User $user): bool
    {
        return $actor->can(Permission::UsersManage->value) && $actor->isNot($user);
    }
}
