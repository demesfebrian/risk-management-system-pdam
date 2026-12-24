<?php

declare(strict_types=1);

use App\Domain\MasterData\Actions\CreateRiskCategoryAction;
use App\Domain\MasterData\Actions\InstallBpkpTaxonomyAction;
use App\Domain\MasterData\Actions\UpdateRiskCategoryAction;
use App\Domain\MasterData\Data\RiskCategoryData;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Enums\Role;
use Database\Seeders\Pdam\RiskTaxonomySeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function categoryPayload(RiskCategory $category, array $overrides = []): array
{
    return [
        'code' => $category->code,
        'name' => $category->name,
        'description' => $category->description,
        'parent_id' => $category->parent_id,
        'appetite' => $category->appetite,
        'tolerance_description' => $category->tolerance_description,
        'is_active' => $category->is_active,
        ...$overrides,
    ];
}

it('restricts access to the taxonomy page by role', function (Role $role, int $status) {
    $this->actingAs(userWithRole($role))->get(route('master-data.categories'))->assertStatus($status);
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
]);

it('lets only Risk Admin manage categories', function () {
    $spi = userWithRole(Role::Spi);
    $category = RiskCategory::factory()->create();

    expect($spi->can('create', RiskCategory::class))->toBeFalse()
        ->and($spi->can('update', $category))->toBeFalse()
        ->and($spi->can('delete', $category))->toBeFalse();

    $this->actingAs($spi)->put(route('master-data.categories.update', $category), categoryPayload($category))->assertForbidden();
    $this->actingAs($spi)->get(route('master-data.categories'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/categories')->where('can.create', false)->where('groups.0.parent.can.update', false));
});

it('creates a level 1 category with appetite and a tolerance description (FR-MD-05)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)
        ->post(route('master-data.categories.store'), ['code' => 'ops', 'name' => 'Operasional', 'appetite' => '8', 'tolerance_description' => 'NRW paling tinggi 2 poin persen di atas target', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $category = RiskCategory::where('code', 'OPS')->firstOrFail();
    expect($category->isTopLevel())->toBeTrue()
        ->and($category->appetite)->toBe(8)
        ->and($category->tolerance_description)->toBe('NRW paling tinggi 2 poin persen di atas target')
        ->and($category->tolerance)->toBeNull();
});

it('does not write the legacy numeric tolerance and keeps an existing value untouched', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $category = RiskCategory::factory()->create(['appetite' => 6, 'tolerance' => 10]);

    $this->actingAs($admin)
        ->put(route('master-data.categories.update', $category), categoryPayload($category, ['tolerance' => '99', 'tolerance_description' => 'Uraian baru']))
        ->assertSessionHasNoErrors();

    expect($category->fresh())->tolerance->toBe(10)->tolerance_description->toBe('Uraian baru');
});

it('makes sub-categories inherit appetite and tolerance description from the parent', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $parent = RiskCategory::factory()->create(['appetite' => 6, 'tolerance_description' => 'Gangguan paling lama 24 jam']);

    $this->actingAs($admin)
        ->post(route('master-data.categories.store'), ['code' => 'OPS.01', 'name' => 'Gangguan pompa', 'parent_id' => (string) $parent->id, 'appetite' => '20', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $child = RiskCategory::where('code', 'OPS.01')->firstOrFail();
    expect($child->parent_id)->toBe($parent->id)
        ->and($child->appetite)->toBeNull()
        ->and($child->effectiveAppetite())->toBe(6)
        ->and($child->effectiveToleranceDescription())->toBe('Gangguan paling lama 24 jam');
});

it('limits the taxonomy to two levels (FR-MD-02)', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $parent = RiskCategory::factory()->create();
    $child = RiskCategory::factory()->childOf($parent)->create();

    $this->actingAs($admin)
        ->post(route('master-data.categories.store'), ['code' => 'X.01.01', 'name' => 'Level tiga', 'parent_id' => (string) $child->id, 'is_active' => true])
        ->assertSessionHasErrors(['parent_id' => __('master-data.categories.parent_not_top_level')]);

    $other = RiskCategory::factory()->create();
    $this->actingAs($admin)
        ->put(route('master-data.categories.update', $parent), categoryPayload($parent, ['parent_id' => (string) $other->id]))
        ->assertSessionHasErrors(['parent_id' => __('master-data.categories.has_children')]);

    expect(fn () => app(CreateRiskCategoryAction::class)->execute(
        new RiskCategoryData('Z', 'Z', null, $child->id, null, null, true),
    ))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(UpdateRiskCategoryAction::class)->execute(
            $parent,
            new RiskCategoryData($parent->code, $parent->name, null, $other->id, null, null, true),
        ))->toThrow(InvalidArgumentException::class);
});

it('refuses to delete a category that has sub-categories', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $parent = RiskCategory::factory()->create();
    RiskCategory::factory()->childOf($parent)->create();

    $this->actingAs($admin)
        ->delete(route('master-data.categories.destroy', $parent))
        ->assertSessionHas('error', __('master-data.categories.in_use', ['name' => $parent->name]));

    expect(RiskCategory::find($parent->id))->not->toBeNull();
});

it('deletes an unused category', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $category = RiskCategory::factory()->create();

    $this->actingAs($admin)->delete(route('master-data.categories.destroy', $category))->assertSessionMissing('error');

    expect(RiskCategory::find($category->id))->toBeNull();
});

it('seeds the 12 BPKP categories with appetite 11 and the nine process areas (Buku Pedoman v8)', function () {
    $this->seed(RiskTaxonomySeeder::class);

    $topLevel = RiskCategory::topLevel()->orderBy('code')->get();

    expect($topLevel)->toHaveCount(12)
        ->and($topLevel->pluck('code')->all())->toEqualCanonicalizing(['STR', 'KBJ', 'KPT', 'HKM', 'FRD', 'REP', 'OPR', 'KEU', 'SDM', 'K3', 'AST', 'KIN'])
        ->and($topLevel->pluck('appetite')->unique()->all())->toBe([11])
        ->and($topLevel->whereNull('tolerance_description'))->toBeEmpty()
        ->and(ProcessArea::count())->toBe(9);
});

it('keeps Risk Admin changes when the taxonomy seeder runs again', function () {
    $this->seed(RiskTaxonomySeeder::class);
    RiskCategory::where('code', 'OPR')->update(['name' => 'Operasional PDAM', 'appetite' => 9]);

    $this->seed(RiskTaxonomySeeder::class);

    expect(RiskCategory::where('code', 'OPR')->first())
        ->name->toBe('Operasional PDAM')
        ->appetite->toBe(9)
        ->and(RiskCategory::count())->toBe(12)
        ->and(ProcessArea::count())->toBe(9);
});

it('deactivates legacy categories instead of deleting them when installing the BPKP taxonomy', function () {
    $legacy = RiskCategory::factory()->create(['code' => 'AB', 'is_active' => true]);

    $result = app(InstallBpkpTaxonomyAction::class)->execute();

    expect($result)->toMatchArray(['categories' => 12, 'process_areas' => 9, 'deactivated' => 1])
        ->and($legacy->fresh()->is_active)->toBeFalse()
        ->and(RiskCategory::where('code', 'OPR')->value('is_active'))->toBeTrue();

    expect(app(InstallBpkpTaxonomyAction::class)->execute())->toMatchArray(['categories' => 0, 'process_areas' => 0, 'deactivated' => 0]);
});

it('filters categories while keeping matching sub-categories under their parent', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $parent = RiskCategory::factory()->create(['name' => 'Aset dan infrastruktur']);
    RiskCategory::factory()->childOf($parent)->create(['name' => 'Kerusakan pompa dan genset']);
    RiskCategory::factory()->childOf($parent)->create(['name' => 'Pipa transmisi']);
    RiskCategory::factory()->create(['name' => 'Keuangan']);

    $this->actingAs($admin)
        ->get(route('master-data.categories', ['search' => 'genset']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('groups', 1)
            ->where('groups.0.parent.name', 'Aset dan infrastruktur')
            ->has('groups.0.children', 1)
            ->where('groups.0.children.0.name', 'Kerusakan pompa dan genset'));
});
