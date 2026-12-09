<?php

declare(strict_types=1);

use App\Domain\Audit\Models\SecurityLog;
use App\Domain\Users\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

it('regenerates a forgotten password from the CLI and unlocks the account', function () {
    $user = userWithRole(Role::SuperAdmin, ['username' => 'superadmin']);
    $user->forceFill(['failed_login_attempts' => 4, 'locked_until' => now()->addMinutes(30), 'must_change_password' => false])->save();
    $oldHash = $user->password;

    $this->artisan('rms:reset-password', ['username' => 'superadmin', '--no-interaction' => true])->assertSuccessful();

    $user->refresh();
    expect($user->password)->not->toBe($oldHash)
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->failed_login_attempts)->toBe(0)
        ->and($user->locked_until)->toBeNull()
        ->and(SecurityLog::where('user_id', $user->id)->where('event', 'password_reset')->whereNull('actor_id')->exists())->toBeTrue();
});

it('fails for an unknown username', function () {
    $this->artisan('rms:reset-password', ['username' => 'tidak.ada', '--no-interaction' => true])->assertFailed();
});

it('provides the password visibility toggle label to the login form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('translations.auth.show_password', __('auth.show_password')));
});
