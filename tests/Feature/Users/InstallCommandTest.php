<?php

declare(strict_types=1);

use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

it('creates the first Super Admin with a forced password change (OSR-03)', function () {
    $this->artisan('rms:install', ['--name' => 'Admin Utama', '--username' => 'admin.utama', '--no-interaction' => true])
        ->assertSuccessful();

    $user = User::where('username', 'admin.utama')->firstOrFail();

    expect($user->hasRole(Role::SuperAdmin->value))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue();
});

it('seeds all seven roles', function () {
    $this->artisan('rms:install', ['--name' => 'Admin Utama', '--no-interaction' => true])->assertSuccessful();

    expect(RoleModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::cases())->map->value->sort()->values()->all());
});

it('refuses to create a second Super Admin', function () {
    $this->artisan('rms:install', ['--name' => 'Admin Utama', '--no-interaction' => true])->assertSuccessful();

    $this->artisan('rms:install', ['--name' => 'Admin Kedua', '--username' => 'admin.kedua', '--no-interaction' => true])
        ->assertFailed();

    expect(User::where('username', 'admin.kedua')->exists())->toBeFalse();
});

it('rejects an invalid username', function () {
    $this->artisan('rms:install', ['--name' => 'Admin', '--username' => 'Admin Utama!', '--no-interaction' => true])
        ->assertFailed();

    expect(User::count())->toBe(0);
});

it('does not seed any user account (OSR-03)', function () {
    $this->seed();

    expect(User::count())->toBe(0);
});
