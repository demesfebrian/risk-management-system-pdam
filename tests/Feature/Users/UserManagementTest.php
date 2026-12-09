<?php

declare(strict_types=1);

use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\SecurityLog;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function userPayload(array $overrides = []): array
{
    return [
        'name' => 'Siti Rahmawati',
        'username' => 'siti.rahmawati',
        'email' => null,
        'roles' => [Role::Spi->value],
        'org_unit_ids' => [],
        ...$overrides,
    ];
}

it('lets only the Super Admin open user management', function (Role $role, int $status) {
    $user = userWithRole($role);

    $response = $this->actingAs($user)->get(route('users.index'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('users/index')->where('can.create', true)->where('credentials', null));
    }
})->with([
    'Super Admin' => [Role::SuperAdmin, 200],
    'Risk Admin' => [Role::RiskAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
    'SPI' => [Role::Spi, 403],
]);

it('creates an account with a one-time password shown once (FR-UM-02)', function () {
    $admin = userWithRole(Role::SuperAdmin);
    $unit = OrgUnit::factory()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), userPayload(['roles' => [Role::RiskOfficer->value], 'org_unit_ids' => [$unit->id]]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('credentials');

    $credentials = session('credentials');
    $user = User::where('username', 'siti.rahmawati')->firstOrFail();

    expect($credentials['username'])->toBe('siti.rahmawati')
        ->and(strlen($credentials['password']))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($credentials['password'], $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole(Role::RiskOfficer->value))->toBeTrue()
        ->and($user->orgUnits->pluck('id')->all())->toBe([$unit->id])
        ->and(SecurityLog::where('event', SecurityEvent::AccountCreated)->where('actor_id', $admin->id)->exists())->toBeTrue();

    $this->actingAs($admin)->withSession(['credentials' => $credentials])->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page->where('credentials.username', 'siti.rahmawati'));
    $this->actingAs($admin)->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page->where('credentials', null));
});

it('suggests a unique username from the name', function () {
    $admin = userWithRole(Role::SuperAdmin);
    User::factory()->create(['username' => 'siti.rahmawati']);

    $this->actingAs($admin)->getJson(route('users.username', ['name' => 'Siti Rahmawati']))
        ->assertOk()
        ->assertJson(['username' => 'siti.rahmawati2']);
    $this->actingAs($admin)->getJson(route('users.username', ['name' => '']))->assertOk()->assertJson(['username' => '']);
    $this->actingAs(userWithRole(Role::RiskAdmin))->getJson(route('users.username', ['name' => 'Budi']))->assertForbidden();
});

it('requires a work unit for Risk Owner and Risk Officer (FR-UM-06)', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->post(route('users.store'), userPayload(['name' => 'Andi', 'username' => 'andi', 'roles' => [Role::RiskOwner->value]]))
        ->assertSessionHasErrors('org_unit_ids');
});

it('allows multiple roles and units per user (FR-UM-05)', function () {
    $admin = userWithRole(Role::SuperAdmin);
    $units = OrgUnit::factory()->count(2)->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('users.update', $user), userPayload([
            'name' => $user->name,
            'username' => $user->username,
            'roles' => [Role::RiskOwner->value, Role::RiskOfficer->value],
            'org_unit_ids' => $units->pluck('id')->all(),
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('users.flash.updated'));

    $user->refresh();
    expect($user->getRoleNames()->sort()->values()->all())->toBe(['risk-officer', 'risk-owner'])
        ->and($user->orgUnits)->toHaveCount(2);
});

it('rejects a duplicate username', function () {
    User::factory()->create(['username' => 'budi']);

    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->post(route('users.store'), userPayload(['name' => 'Budi Lain', 'username' => 'budi']))
        ->assertSessionHasErrors('username');
});

it('resets a password, forcing a change and clearing any lockout (FR-UM-04)', function () {
    $admin = userWithRole(Role::SuperAdmin);
    $user = User::factory()->create(['locked_until' => now()->addMinutes(20), 'failed_login_attempts' => 3]);
    $oldHash = $user->password;

    $this->actingAs($admin)->post(route('users.reset-password', $user))->assertSessionHas('credentials');
    $credentials = session('credentials');

    $user->refresh();
    expect($user->password)->not->toBe($oldHash)
        ->and(Hash::check($credentials['password'], $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->isTemporarilyLocked())->toBeFalse()
        ->and(SecurityLog::where('event', SecurityEvent::PasswordReset)->exists())->toBeTrue();
});

it('locks, unlocks, deactivates, and reactivates accounts (FR-UM-04)', function (UserStatus $from, UserStatus $to, SecurityEvent $event) {
    $admin = userWithRole(Role::SuperAdmin);
    $user = User::factory()->status($from)->create();

    $this->actingAs($admin)->put(route('users.status', $user), ['status' => $to->value])->assertSessionHasNoErrors();

    expect($user->fresh()->status)->toBe($to)
        ->and(SecurityLog::where('event', $event)->where('user_id', $user->id)->exists())->toBeTrue();
})->with([
    'kunci' => [UserStatus::Active, UserStatus::Locked, SecurityEvent::AccountLocked],
    'buka kunci' => [UserStatus::Locked, UserStatus::Active, SecurityEvent::AccountUnlocked],
    'nonaktifkan' => [UserStatus::Active, UserStatus::Inactive, SecurityEvent::AccountDeactivated],
    'aktifkan' => [UserStatus::Inactive, UserStatus::Active, SecurityEvent::AccountActivated],
]);

it('rejects an unknown status value', function () {
    $user = User::factory()->create();

    $this->actingAs(userWithRole(Role::SuperAdmin))->put(route('users.status', $user), ['status' => 'hapus'])->assertSessionHasErrors('status');
});

it('prevents the Super Admin from locking or resetting their own account', function () {
    $admin = userWithRole(Role::SuperAdmin);

    $this->actingAs($admin)->put(route('users.status', $admin), ['status' => UserStatus::Inactive->value])->assertForbidden();
    $this->actingAs($admin)->post(route('users.reset-password', $admin))->assertForbidden();

    expect($admin->fresh()->status)->toBe(UserStatus::Active);

    $this->actingAs($admin)->get(route('users.index', ['search' => $admin->username]))
        ->assertInertia(fn (Assert $page) => $page->where('users.data.0.can.changeStatus', false)->where('users.data.0.can.resetPassword', false)->where('users.data.0.can.update', true));
});

it('forbids user management actions for other roles', function () {
    $riskAdmin = userWithRole(Role::RiskAdmin);
    $target = User::factory()->create();

    $this->actingAs($riskAdmin)->post(route('users.store'), userPayload())->assertForbidden();
    $this->actingAs($riskAdmin)->post(route('users.reset-password', $target))->assertForbidden();
    $this->actingAs($riskAdmin)->put(route('users.status', $target), ['status' => 'locked'])->assertForbidden();

    expect($riskAdmin->can('resetPassword', $target))->toBeFalse()
        ->and($riskAdmin->can('changeStatus', $target))->toBeFalse()
        ->and($riskAdmin->can('create', User::class))->toBeFalse();
});

it('filters the user list', function () {
    $admin = userWithRole(Role::SuperAdmin, ['name' => 'Admin Sistem']);
    User::factory()->create(['name' => 'Budi Santoso']);
    User::factory()->status(UserStatus::Inactive)->create(['name' => 'Citra Nonaktif']);

    $names = fn (array $query) => collect($this->actingAs($admin)->get(route('users.index', $query))->viewData('page')['props']['users']['data'])->pluck('name')->all();

    expect($names(['search' => 'budi']))->toBe(['Budi Santoso'])
        ->and($names(['status' => UserStatus::Inactive->value]))->toBe(['Citra Nonaktif'])
        ->and($names(['role' => Role::SuperAdmin->value]))->toBe(['Admin Sistem']);
});

it('offers active and inactive work units with their state for assignment', function () {
    $admin = userWithRole(Role::SuperAdmin);
    OrgUnit::factory()->create(['name' => 'Unit Aktif']);
    OrgUnit::factory()->create(['name' => 'Unit Lama', 'is_active' => false]);

    $this->actingAs($admin)->get(route('users.index'))->assertInertia(fn (Assert $page) => $page
        ->where('options.orgUnits', fn ($units) => collect($units)->where('label', 'Unit Aktif')->first()['isActive'] === true
            && collect($units)->where('label', 'Unit Lama')->first()['isActive'] === false));
});
