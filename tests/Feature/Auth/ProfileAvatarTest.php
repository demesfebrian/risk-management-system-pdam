<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Users\Actions\UpdateAvatarAction;
use App\Domain\Users\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake(UpdateAvatarAction::DISK));

it('shows the profile page to every role', function (Role $role) {
    $this->actingAs(userWithRole($role))->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('profile/edit')->where('profile.hasPhoto', false)->where('accountUrls.logout', route('logout'))->where('accountUrls.passwordEdit', route('password.edit')));
})->with(Role::cases());

it('lets users upload their own photo and shares its url', function () {
    $user = userWithRole(Role::RiskOfficer);

    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('me.png', 200, 200)])
        ->assertRedirect()->assertSessionHas('status');

    $user->refresh();
    Storage::disk(UpdateAvatarAction::DISK)->assertExists($user->avatar_path);

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('profile.hasPhoto', true)->where('auth.user.avatarUrl', $user->avatarUrl()));
});

it('replaces the previous file and removes the photo on request', function () {
    $user = userWithRole(Role::RiskOfficer);
    $disk = Storage::disk(UpdateAvatarAction::DISK);

    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('a.png')]);
    $first = $user->refresh()->avatar_path;
    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('b.jpg')]);
    $second = $user->refresh()->avatar_path;

    $disk->assertMissing($first);
    $disk->assertExists($second);

    $this->actingAs($user)->delete(route('profile.avatar.destroy'))->assertRedirect();

    expect($user->refresh()->avatar_path)->toBeNull();
    $disk->assertMissing($second);
});

it('only changes the photo of the signed-in user', function () {
    $user = userWithRole(Role::RiskOfficer);
    $other = userWithRole(Role::RiskOfficer);

    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('me.png')]);

    expect($other->refresh()->avatar_path)->toBeNull();
});

it('rejects unsafe or oversized files', function (UploadedFile $file) {
    $user = userWithRole(Role::RiskOfficer);

    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => $file])->assertSessionHasErrors('photo');

    expect($user->refresh()->avatar_path)->toBeNull();
})->with([
    'svg' => fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'pdf' => fn () => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    'too large' => fn () => UploadedFile::fake()->image('big.png')->size(2048),
    'too many pixels' => fn () => UploadedFile::fake()->image('wide.png', 4001, 10),
]);

it('requires a file', function () {
    $this->actingAs(userWithRole(Role::RiskOfficer))->post(route('profile.avatar.update'), [])->assertSessionHasErrors('photo');
});

it('serves photos only to signed-in users', function () {
    $owner = userWithRole(Role::RiskOfficer);
    $this->actingAs($owner)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('me.png')]);
    $url = route('avatars.show', $owner->refresh());

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs(userWithRole(Role::Spi))->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(userWithRole(Role::Spi))->get(route('avatars.show', userWithRole(Role::Spi)))->assertNotFound();
});

it('records photo changes in the audit log', function () {
    $user = userWithRole(Role::RiskOfficer);

    $this->actingAs($user)->post(route('profile.avatar.update'), ['photo' => UploadedFile::fake()->image('me.png')]);

    expect(AuditLog::where('user_id', $user->id)->get()->contains(fn (AuditLog $log) => array_key_exists('avatar_path', (array) $log->new_values)))->toBeTrue();
});
