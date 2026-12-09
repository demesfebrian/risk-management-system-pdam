<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\UpdateBrandingAction;
use App\Domain\MasterData\Models\AppSetting;
use App\Domain\MasterData\Support\Branding;
use App\Domain\MasterData\Support\ColorContrast;
use App\Domain\Users\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake(UpdateBrandingAction::DISK));

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function brandingPayload(array $overrides = []): array
{
    return ['name' => 'Perumda Air Minum Contoh', 'short_name' => 'AMC', 'primary_color' => '#1E3A8A', ...$overrides];
}

it('restricts the identity page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('master-data.branding'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('master-data/branding')->has('masterDataTabs', 10));
    }
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
]);

it('lets only Risk Admin change the identity', function () {
    $spi = userWithRole(Role::Spi);

    $this->actingAs($spi)->put(route('master-data.branding.update'), brandingPayload())->assertForbidden();
    $this->actingAs($spi)->delete(route('master-data.branding.reset'))->assertForbidden();
    $this->actingAs($spi)->get(route('master-data.branding'))->assertInertia(fn (Assert $page) => $page->where('can.update', false));

    expect(AppSetting::count())->toBe(0);
});

it('falls back to the config values until the identity is set (OSR-09)', function () {
    config(['rms.organization.name' => 'Nama Bawaan', 'rms.organization.short_name' => 'NB']);

    $branding = Branding::current();

    expect($branding->name)->toBe('Nama Bawaan')
        ->and($branding->shortName)->toBe('NB')
        ->and($branding->primaryColor)->toBeNull()
        ->and($branding->logoPath)->toBeNull();
});

it('saves the identity and shares it with every page (OSR-09)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['primary_color' => '#1e3a8a']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('master-data.branding.flash.saved'));

    expect(Branding::current())->name->toBe('Perumda Air Minum Contoh')->shortName->toBe('AMC')->primaryColor->toBe('#1E3A8A');

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('organization.name', 'Perumda Air Minum Contoh')
        ->where('organization.shortName', 'AMC')
        ->where('organization.primaryColor', '#1E3A8A')
        ->where('organization.primaryForeground', '#FFFFFF'));
});

it('applies the primary color from the server-rendered document', function () {
    app(UpdateBrandingAction::class)->execute('Perumda Air Minum Contoh', 'AMC', '#1E3A8A');

    $this->get(route('login'))->assertOk()->assertSee('--primary: #1E3A8A', false)->assertSee('--primary-foreground: #FFFFFF', false);
});

it('keeps the default theme when no color is set', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('--primary:', false);
});

it('validates the identity fields', function (array $overrides, string $field) {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.branding.update'), brandingPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'empty name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'empty short name' => [['short_name' => ''], 'short_name'],
    'short name too long' => [['short_name' => str_repeat('a', 21)], 'short_name'],
    'not a hex color' => [['primary_color' => 'biru'], 'primary_color'],
    'css injection' => [['primary_color' => '#000000;}body{display:none'], 'primary_color'],
]);

it('rejects a color too light for a white background', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.branding.update'), brandingPayload(['primary_color' => '#FFFF00']))
        ->assertSessionHasErrors(['primary_color' => __('master-data.branding.errors.low_contrast')]);

    expect(ColorContrast::againstWhite('#FFFF00'))->toBeLessThan(ColorContrast::MIN_AGAINST_WHITE)
        ->and(ColorContrast::againstWhite('#1E3A8A'))->toBeGreaterThan(ColorContrast::MIN_AGAINST_WHITE)
        ->and(ColorContrast::foregroundFor('#1E3A8A'))->toBe('#FFFFFF')
        ->and(ColorContrast::foregroundFor('#FACC15'))->toBe('#171717');
});

it('clears the color when the field is emptied', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload());
    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['primary_color' => '']))->assertSessionHasNoErrors();

    expect(Branding::current()->primaryColor)->toBeNull();
});

it('stores an uploaded logo privately and serves it to guests (OSR-09)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['logo' => UploadedFile::fake()->image('logo.png', 120, 120)]), ['Accept' => 'text/html'])
        ->assertSessionHasNoErrors();

    $path = Branding::current()->logoPath;
    expect($path)->not->toBeNull()
        ->and($path)->not->toContain('logo.png');
    Storage::disk(UpdateBrandingAction::DISK)->assertExists($path);

    auth()->logout();
    $this->get(route('branding.logo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('organization.logoUrl', fn ($url) => str_contains((string) $url, '/branding/logo')));
});

it('replaces and removes the logo, deleting the old file', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $disk = Storage::disk(UpdateBrandingAction::DISK);

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['logo' => UploadedFile::fake()->image('a.png')]));
    $first = Branding::current()->logoPath;

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['logo' => UploadedFile::fake()->image('b.jpg')]));
    $second = Branding::current()->logoPath;

    expect($second)->not->toBe($first);
    $disk->assertMissing($first);
    $disk->assertExists($second);

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['remove_logo' => true]))->assertSessionHasNoErrors();

    expect(Branding::current()->logoPath)->toBeNull();
    $disk->assertMissing($second);
    $this->get(route('branding.logo'))->assertNotFound();
});

it('keeps the logo when the form is saved without a new file', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['logo' => UploadedFile::fake()->image('a.png')]));
    $path = Branding::current()->logoPath;

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['name' => 'Nama Baru']));

    expect(Branding::current()->logoPath)->toBe($path);
});

it('rejects logos that are not small PNG or JPG images', function (UploadedFile $file) {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.branding.update'), brandingPayload(['logo' => $file]))
        ->assertSessionHasErrors('logo');

    expect(Branding::current()->logoPath)->toBeNull();
})->with([
    'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'pdf' => fn () => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
    'php disguised as png' => function () {
        // UploadedFile::fake() hanya menebak tipe dari nama; file sungguhan dibaca isinya.
        $path = tempnam(sys_get_temp_dir(), 'rms');
        file_put_contents($path, '<?php echo 1;');

        return new UploadedFile($path, 'logo.png', 'image/png', null, true);
    },
    'too large' => fn () => UploadedFile::fake()->image('logo.png')->size(513),
]);

it('restores the defaults and deletes the logo', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload(['logo' => UploadedFile::fake()->image('a.png')]));
    $path = Branding::current()->logoPath;

    $this->actingAs($admin)->delete(route('master-data.branding.reset'))->assertSessionHas('status', __('master-data.branding.flash.reset'));

    expect(AppSetting::whereIn('key', Branding::KEYS)->count())->toBe(0)
        ->and(Branding::current()->name)->toBe(config('rms.organization.name'));
    Storage::disk(UpdateBrandingAction::DISK)->assertMissing($path);
});

it('records identity changes in the audit trail (FR-AT-01)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->put(route('master-data.branding.update'), brandingPayload());

    expect(AuditLog::where('auditable_type', 'app_setting')->where('user_id', $admin->id)->count())->toBeGreaterThanOrEqual(3);
});

it('uses the configured name in the notification email sign-off', function () {
    app(UpdateBrandingAction::class)->execute('Perumda Air Minum Contoh', 'AMC', null);
    $user = userWithRole(Role::RiskOfficer);

    $notification = new class () extends App\Domain\Notifications\Notifications\RmsNotification {
        public function kind(): string
        {
            return 'test';
        }

        public function title(): string
        {
            return 'Judul';
        }

        public function body(): string
        {
            return 'Isi';
        }

        public function url(): string
        {
            return '/inbox';
        }
    };
    $mail = $notification->toMail($user);
    expect($mail->salutation)->toBe(__('notifications.mail.salutation', ['app' => 'AMC']));
});
