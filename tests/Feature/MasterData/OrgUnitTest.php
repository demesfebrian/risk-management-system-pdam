<?php

declare(strict_types=1);

use App\Domain\MasterData\Actions\UpdateOrgUnitAction;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function orgUnitPayload(OrgUnit $unit, array $overrides = []): array
{
    return [
        'code' => $unit->code,
        'name' => $unit->name,
        'level' => $unit->level->value,
        'parent_id' => $unit->parent_id,
        'is_active' => $unit->is_active,
        ...$overrides,
    ];
}

it('restricts access to the work unit page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('master-data.org-units'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('master-data/org-units')->has('masterDataTabs', 10));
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

it('lets only Risk Admin manage work units', function () {
    $spi = userWithRole(Role::Spi);
    $unit = OrgUnit::factory()->create();

    expect($spi->can('create', OrgUnit::class))->toBeFalse()
        ->and($spi->can('update', $unit))->toBeFalse()
        ->and($spi->can('delete', $unit))->toBeFalse();

    $this->actingAs($spi)->post(route('master-data.org-units.store'), ['code' => 'X', 'name' => 'X', 'level' => OrgUnitLevel::Bagian->value])->assertForbidden();
    $this->actingAs($spi)->delete(route('master-data.org-units.destroy', $unit))->assertForbidden();
    $this->actingAs($spi)->get(route('master-data.org-units'))
        ->assertInertia(fn (Assert $page) => $page->where('can.create', false)->where('units.0.can.update', false));
});

it('creates a hierarchical work unit (FR-MD-01)', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $parent = OrgUnit::factory()->create(['level' => OrgUnitLevel::Direksi]);

    $this->actingAs($admin)->post(route('master-data.org-units.store'), [
        'code' => ' bag-prod ',
        'name' => 'Bagian Produksi',
        'level' => OrgUnitLevel::Bagian->value,
        'parent_id' => (string) $parent->id,
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    $unit = OrgUnit::where('code', 'BAG-PROD')->firstOrFail();
    expect($unit->parent_id)->toBe($parent->id)
        ->and($unit->level)->toBe(OrgUnitLevel::Bagian)
        ->and($unit->is_active)->toBeTrue();
});

it('rejects a duplicate code', function () {
    $admin = userWithRole(Role::RiskAdmin);
    OrgUnit::factory()->create(['code' => 'IPA-1']);

    $this->actingAs($admin)->post(route('master-data.org-units.store'), [
        'code' => 'IPA-1',
        'name' => 'IPA Lain',
        'level' => OrgUnitLevel::Ipa->value,
        'is_active' => true,
    ])->assertSessionHasErrors('code');
});

it('prevents a unit from becoming its own ancestor', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $root = OrgUnit::factory()->create();
    $child = OrgUnit::factory()->create(['parent_id' => $root->id]);
    $grandchild = OrgUnit::factory()->create(['parent_id' => $child->id]);

    foreach ([$root, $grandchild] as $invalidParent) {
        $this->actingAs($admin)
            ->put(route('master-data.org-units.update', $root), orgUnitPayload($root, ['parent_id' => (string) $invalidParent->id]))
            ->assertSessionHasErrors(['parent_id' => __('master-data.org_units.parent_cycle')]);
    }

    expect($root->fresh()->parent_id)->toBeNull();
    expect(fn () => app(UpdateOrgUnitAction::class)->execute(
        $root,
        $root->code,
        $root->name,
        $root->level,
        $grandchild->id,
        true,
    ))->toThrow(InvalidArgumentException::class);
});

it('moves a unit under another branch', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $a = OrgUnit::factory()->create();
    $b = OrgUnit::factory()->create();
    $child = OrgUnit::factory()->create(['parent_id' => $a->id]);

    $this->actingAs($admin)
        ->put(route('master-data.org-units.update', $child), orgUnitPayload($child, ['parent_id' => (string) $b->id]))
        ->assertSessionHasNoErrors();

    expect($child->fresh()->parent_id)->toBe($b->id);
});

it('deletes an unused unit', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $unit = OrgUnit::factory()->create();

    $this->actingAs($admin)->delete(route('master-data.org-units.destroy', $unit))->assertSessionMissing('error');

    expect(OrgUnit::find($unit->id))->toBeNull();
});

it('refuses to delete a unit that has sub-units or users', function (string $dependency) {
    $admin = userWithRole(Role::RiskAdmin);
    $unit = OrgUnit::factory()->create();

    if ($dependency === 'sub-unit') {
        OrgUnit::factory()->create(['parent_id' => $unit->id]);
    } else {
        User::factory()->create()->orgUnits()->attach($unit);
    }

    $this->actingAs($admin)
        ->delete(route('master-data.org-units.destroy', $unit))
        ->assertSessionHas('error', __('master-data.org_units.in_use', ['name' => $unit->name]));

    expect(OrgUnit::find($unit->id))->not->toBeNull();
})->with(['sub-unit', 'pengguna']);

it('orders units as a tree', function () {
    $direksi = OrgUnit::factory()->create(['name' => 'Direksi']);
    $produksi = OrgUnit::factory()->create(['name' => 'Bagian Produksi', 'parent_id' => $direksi->id]);
    $ipa = OrgUnit::factory()->create(['name' => 'IPA Utama', 'parent_id' => $produksi->id]);
    $cabang = OrgUnit::factory()->create(['name' => 'Cabang Barat', 'parent_id' => $direksi->id]);

    $rows = OrgUnit::flattenTree(OrgUnit::all());

    expect(array_map(fn ($row) => [$row['unit']->id, $row['depth']], $rows))->toBe([
        [$direksi->id, 0],
        [$produksi->id, 1],
        [$ipa->id, 2],
        [$cabang->id, 1],
    ]);
});
