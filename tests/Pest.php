<?php

declare(strict_types=1);

use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function userWithRole(Role $role, array $attributes = []): User
{
    (new RolesAndPermissionsSeeder())->run();

    $user = User::factory()->create($attributes);
    $user->assignRole($role->value);

    return $user;
}

/**
 * Baris kotak tugas (FR-WF-04) per bagian: awaiting atau returned.
 *
 * @return list<array{key: string, type: string, title: string, unit: string, href: string, since: ?string}>
 */
function inboxRows(object $test, User $user, string $section = 'awaiting'): array
{
    $rows = [];
    $test->actingAs($user)->get(route('inbox'))
        ->assertInertia(function (Assert $page) use (&$rows, $section) {
            $page->component('workflow/inbox');
            $rows = $page->toArray()['props'][$section];
        });

    return $rows;
}

/**
 * @return list<string>
 */
function inboxTitles(object $test, User $user, string $section = 'awaiting'): array
{
    return array_column(inboxRows($test, $user, $section), 'title');
}
