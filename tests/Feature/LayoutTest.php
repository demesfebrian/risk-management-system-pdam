<?php

declare(strict_types=1);

use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Http\Presenters\Navigation;
use Inertia\Testing\AssertableInertia as Assert;

function visibleRoutes(?User $user): array
{
    return collect(Navigation::visibleSections($user))->flatMap(fn (array $section) => array_column($section['items'], 'route'))->all();
}

it('renders the login page with the configured organization name', function () {
    config(['rms.organization.name' => 'Perumda Air Minum Contoh']);

    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Perumda Air Minum Contoh');
});

it('hides navigation items whose route is not registered', function () {
    expect(visibleRoutes(null))->not->toContain('risks.index');
});

it('shows navigation items that need no permission', function () {
    expect(visibleRoutes(null))->toContain('dashboard');
});

it('shows permission-guarded navigation items only to users with the permission', function () {
    expect(visibleRoutes(userWithRole(Role::RiskAdmin)))->not->toContain('users.index')
        ->and(visibleRoutes(userWithRole(Role::SuperAdmin)))->toContain('users.index');
});

it('renders the application layout with the sidebar and user menu', function () {
    $user = User::factory()->create(['name' => 'Budi Santoso']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.0.items.0.href', route('dashboard'))
            ->where('navigation.0.items.0.label', __('app.nav.dashboard'))
            ->where('navigation.0.items.0.active', true)
            ->where('auth.user.name', 'Budi Santoso')
            ->where('accountUrls.logout', route('logout')));
});
