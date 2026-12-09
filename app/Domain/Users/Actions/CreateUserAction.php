<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Data\AssignmentSnapshot;
use App\Domain\Users\Data\UserCredentials;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

// FR-UM-02: akun dibuat Super Admin dengan password awal acak yang wajib diganti saat login pertama.
class CreateUserAction
{
    public function __construct(
        private readonly GeneratePasswordAction $generatePassword,
        private readonly RecordSecurityEventAction $recordEvent,
    ) {
    }

    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $orgUnitIds
     */
    public function execute(
        string $name,
        string $username,
        ?string $email,
        array $roles,
        array $orgUnitIds,
        ?User $actor,
    ): UserCredentials {
        $password = $this->generatePassword->execute();

        $user = DB::transaction(function () use ($name, $username, $email, $roles, $orgUnitIds, $password): User {
            $user = new User(['name' => $name, 'username' => $username, 'email' => $email]);
            $user->forceFill([
                'password' => $password,
                'status' => UserStatus::Active,
                'must_change_password' => true,
                'password_changed_at' => now(),
            ])->save();

            $user->syncRoles(array_map(fn (Role $role): string => $role->value, $roles));
            $user->orgUnits()->sync($orgUnitIds);

            AssignmentSnapshot::of($user)->auditChangesSince(AssignmentSnapshot::empty(), $user);

            return $user;
        });

        $this->recordEvent->execute(SecurityEvent::AccountCreated, user: $user, actor: $actor);

        return new UserCredentials($user, $password);
    }
}
