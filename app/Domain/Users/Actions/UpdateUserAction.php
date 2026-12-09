<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Users\Data\AssignmentSnapshot;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateUserAction
{
    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $orgUnitIds
     */
    public function execute(
        User $user,
        string $name,
        string $username,
        ?string $email,
        array $roles,
        array $orgUnitIds,
    ): User {
        return DB::transaction(function () use ($user, $name, $username, $email, $roles, $orgUnitIds): User {
            $before = AssignmentSnapshot::of($user);

            $user->fill(['name' => $name, 'username' => $username, 'email' => $email])->save();
            $user->syncRoles(array_map(fn (Role $role): string => $role->value, $roles));
            $user->orgUnits()->sync($orgUnitIds);

            AssignmentSnapshot::of($user)->auditChangesSince($before, $user);

            return $user;
        });
    }
}
