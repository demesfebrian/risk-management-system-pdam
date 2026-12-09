<?php

declare(strict_types=1);

use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\SecurityLog;
use App\Domain\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;

it('forces a password change on first login (FR-UM-03)', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.edit'));
    $this->get(route('password.edit'))->assertOk()->assertSee(__('auth.change_password.reason_first_login'));
});

it('forces a password change after 90 days (FR-UM-07)', function () {
    $user = User::factory()->create(['password_changed_at' => now()->subDays(90)]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.edit'));
    $this->get(route('password.edit'))->assertSee(__('auth.change_password.reason_expired'));
});

it('does not force a change for a password younger than 90 days', function () {
    $user = User::factory()->create(['password_changed_at' => now()->subDays(89)]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

it('changes the password and lifts the obligation', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->put(route('password.update'), [
        'current_password' => UserFactory::TEST_PASSWORD,
        'password' => 'password-baru-yang-panjang',
        'password_confirmation' => 'password-baru-yang-panjang',
    ])->assertRedirect(route('dashboard'));

    $user->refresh();
    expect(Hash::check('password-baru-yang-panjang', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->password_changed_at->isToday())->toBeTrue()
        ->and(SecurityLog::where('event', SecurityEvent::PasswordChanged)->exists())->toBeTrue();

    $this->get(route('dashboard'))->assertOk();
});

it('enforces the password policy', function (array $input, string $errorField) {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->put(route('password.update'), $input + ['current_password' => UserFactory::TEST_PASSWORD])
        ->assertSessionHasErrors($errorField);

    expect($user->fresh()->must_change_password)->toBeTrue();
})->with([
    'kurang dari 12 karakter' => [['password' => 'pendek12345', 'password_confirmation' => 'pendek12345'], 'password'],
    'sama dengan password lama' => [['password' => UserFactory::TEST_PASSWORD, 'password_confirmation' => UserFactory::TEST_PASSWORD], 'password'],
    'konfirmasi tidak cocok' => [['password' => 'password-baru-panjang', 'password_confirmation' => 'beda-sama-sekali'], 'password'],
]);

it('requires the correct current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('password.update'), [
        'current_password' => 'bukan-password-ini',
        'password' => 'password-baru-yang-panjang',
        'password_confirmation' => 'password-baru-yang-panjang',
    ])->assertSessionHasErrors('current_password');
});
