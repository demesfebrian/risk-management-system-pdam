<?php

declare(strict_types=1);

use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\SecurityLog;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Database\Factories\UserFactory;

function login(string $username, string $password = UserFactory::TEST_PASSWORD): \Illuminate\Testing\TestResponse
{
    return test()->post(route('login.store'), ['username' => $username, 'password' => $password]);
}

it('shows the login form to guests and redirects them away from protected pages', function () {
    $this->get(route('login'))->assertOk()->assertSee(__('auth.login.title'));
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('logs in with username and password (FR-UM-01)', function () {
    $user = User::factory()->create(['username' => 'budi.santoso']);

    login('budi.santoso')->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(SecurityLog::where('event', SecurityEvent::LoginSucceeded)->where('user_id', $user->id)->exists())->toBeTrue();
});

it('rejects a wrong password with a generic message and counts the failure', function () {
    $user = User::factory()->create(['username' => 'budi']);

    login('budi', 'salah-password')->assertSessionHasErrors(['username' => __('auth.failed')]);

    $this->assertGuest();
    expect($user->fresh()->failed_login_attempts)->toBe(1)
        ->and(SecurityLog::where('event', SecurityEvent::LoginFailed)->count())->toBe(1);
});

it('gives the same message for an unknown username', function () {
    login('tidak.ada', 'apa-saja')->assertSessionHasErrors(['username' => __('auth.failed')]);

    expect(SecurityLog::where('username', 'tidak.ada')->where('event', SecurityEvent::LoginFailed)->exists())->toBeTrue();
});

it('locks the account for 30 minutes after 5 failed attempts (FR-UM-07)', function () {
    $user = User::factory()->create(['username' => 'budi']);

    foreach (range(1, 4) as $attempt) {
        login('budi', 'salah')->assertSessionHasErrors(['username' => __('auth.failed')]);
    }

    login('budi', 'salah')->assertSessionHasErrors('username');
    expect($user->fresh()->isTemporarilyLocked())->toBeTrue()
        ->and(SecurityLog::where('event', SecurityEvent::AccountLockedOut)->exists())->toBeTrue();

    // Password benar pun ditolak selama masa kunci.
    login('budi')->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->travel(31)->minutes();

    login('budi')->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->failed_login_attempts)->toBe(0);
});

it('resets the failure counter after a successful login', function () {
    $user = User::factory()->create(['username' => 'budi']);

    login('budi', 'salah');
    login('budi', 'salah');
    login('budi')->assertRedirect(route('dashboard'));

    expect($user->fresh()->failed_login_attempts)->toBe(0);
});

it('refuses login for locked and inactive accounts', function (UserStatus $status, string $message) {
    User::factory()->status($status)->create(['username' => 'budi']);

    login('budi')->assertSessionHasErrors(['username' => __($message)]);

    $this->assertGuest();
    expect(SecurityLog::where('event', SecurityEvent::LoginBlocked)->exists())->toBeTrue();
})->with([
    'dikunci' => [UserStatus::Locked, 'auth.account_locked'],
    'nonaktif' => [UserStatus::Inactive, 'auth.account_inactive'],
]);

it('ends the session of an account that gets deactivated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['status' => UserStatus::Inactive])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('logs out and records the event', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    expect(SecurityLog::where('event', SecurityEvent::Logout)->where('user_id', $user->id)->exists())->toBeTrue();
});

it('does not allow security logs to be changed or deleted (FR-AT-03)', function () {
    User::factory()->create(['username' => 'budi']);
    login('budi', 'salah');

    $log = SecurityLog::firstOrFail();

    expect(fn () => $log->update(['username' => 'lain']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});
