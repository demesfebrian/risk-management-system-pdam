<?php

declare(strict_types=1);

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\ControlTemplate;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\MasterData\Models\RiskTemplate;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Database\Seeders\Pdam\LibraryTemplateSeeder;
use Database\Seeders\Pdam\RiskTaxonomySeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function riskTemplatePayload(array $overrides = []): array
{
    return ['code' => 'rt-x1', 'title' => 'Risiko contoh', 'description' => '', 'risk_category_id' => '', 'causes' => ['Penyebab satu', ' '], 'impacts' => ['Dampak satu'], 'is_active' => true, ...$overrides];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function controlTemplatePayload(array $overrides = []): array
{
    return ['code' => 'ct-x1', 'name' => 'Kontrol contoh', 'type' => 'detective', 'description' => 'Catatan', 'is_active' => true, ...$overrides];
}

it('restricts the library page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('master-data.library'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('master-data/library')->has('masterDataTabs', 10));
    }
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
]);

it('lets only Risk Admin change the library (FR-MD-06)', function () {
    $spi = userWithRole(Role::Spi);
    $risk = RiskTemplate::factory()->create();
    $control = ControlTemplate::factory()->create();

    $this->actingAs($spi)->post(route('master-data.risk-templates.store'), riskTemplatePayload())->assertForbidden();
    $this->actingAs($spi)->put(route('master-data.risk-templates.update', $risk), riskTemplatePayload())->assertForbidden();
    $this->actingAs($spi)->delete(route('master-data.risk-templates.destroy', $risk))->assertForbidden();
    $this->actingAs($spi)->post(route('master-data.control-templates.store'), controlTemplatePayload())->assertForbidden();
    $this->actingAs($spi)->put(route('master-data.control-templates.update', $control), controlTemplatePayload())->assertForbidden();
    $this->actingAs($spi)->delete(route('master-data.control-templates.destroy', $control))->assertForbidden();

    expect(RiskTemplate::count())->toBe(1)->and(ControlTemplate::count())->toBe(1);
});

it('creates, updates and deletes a risk template', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $category = RiskCategory::factory()->create();

    $this->actingAs($admin)->post(route('master-data.risk-templates.store'), riskTemplatePayload(['risk_category_id' => $category->id]))
        ->assertRedirect()->assertSessionHasNoErrors();

    $template = RiskTemplate::sole();
    expect($template->code)->toBe('RT-X1')
        ->and($template->causes)->toBe(['Penyebab satu'])
        ->and($template->risk_category_id)->toBe($category->id)
        ->and($template->description)->toBeNull();

    $this->actingAs($admin)->put(route('master-data.risk-templates.update', $template), riskTemplatePayload(['title' => 'Judul baru', 'is_active' => false, 'causes' => ['A', 'B']]))->assertSessionHasNoErrors();
    expect($template->refresh()->title)->toBe('Judul baru')->and($template->is_active)->toBeFalse()->and($template->causes)->toBe(['A', 'B']);

    $this->actingAs($admin)->delete(route('master-data.risk-templates.destroy', $template))->assertRedirect();
    expect(RiskTemplate::count())->toBe(0)
        ->and(AuditLog::where('auditable_type', 'risk_template')->count())->toBe(3);
});

it('validates a risk template', function (array $overrides, string $field) {
    RiskTemplate::factory()->create(['code' => 'RT-DUP']);

    $this->actingAs(userWithRole(Role::RiskAdmin))->post(route('master-data.risk-templates.store'), riskTemplatePayload($overrides))->assertSessionHasErrors($field);

    expect(RiskTemplate::count())->toBe(1);
})->with([
    'duplicate code' => [['code' => 'rt-dup'], 'code'],
    'bad code' => [['code' => 'rt x'], 'code'],
    'no title' => [['title' => ''], 'title'],
    'no causes' => [['causes' => [' ']], 'causes'],
    'no impacts' => [['impacts' => []], 'impacts'],
    'too many causes' => [['causes' => array_fill(0, Risk::MAX_FACTORS + 1, 'x')], 'causes'],
    'unknown category' => [['risk_category_id' => 99999], 'risk_category_id'],
]);

it('keeps its own code when a risk template is updated', function () {
    $template = RiskTemplate::factory()->create(['code' => 'RT-SAME']);

    $this->actingAs(userWithRole(Role::RiskAdmin))->put(route('master-data.risk-templates.update', $template), riskTemplatePayload(['code' => 'rt-same']))->assertSessionHasNoErrors();
});

it('creates, updates and deletes a control template', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->post(route('master-data.control-templates.store'), controlTemplatePayload())->assertRedirect()->assertSessionHasNoErrors();

    $template = ControlTemplate::sole();
    expect($template->code)->toBe('CT-X1')->and($template->type)->toBe(ControlType::Detective);

    $this->actingAs($admin)->put(route('master-data.control-templates.update', $template), controlTemplatePayload(['type' => 'corrective', 'description' => '']))->assertSessionHasNoErrors();
    expect($template->refresh()->type)->toBe(ControlType::Corrective)->and($template->description)->toBeNull();

    $this->actingAs($admin)->delete(route('master-data.control-templates.destroy', $template))->assertRedirect();
    expect(ControlTemplate::count())->toBe(0);
});

it('validates a control template', function (array $overrides, string $field) {
    ControlTemplate::factory()->create(['code' => 'CT-DUP']);

    $this->actingAs(userWithRole(Role::RiskAdmin))->post(route('master-data.control-templates.store'), controlTemplatePayload($overrides))->assertSessionHasErrors($field);

    expect(ControlTemplate::count())->toBe(1);
})->with([
    'duplicate code' => [['code' => 'ct-dup'], 'code'],
    'no name' => [['name' => ''], 'name'],
    'unknown type' => [['type' => 'magic'], 'type'],
]);

it('offers only active risk templates on the new risk form, and none when editing', function () {
    $unit = OrgUnit::factory()->create();
    $officer = userWithRole(Role::RiskOfficer);
    $officer->orgUnits()->attach($unit);
    RiskTemplate::factory()->create(['code' => 'RT-ON', 'title' => 'Aktif', 'causes' => ['C1'], 'impacts' => ['I1']]);
    RiskTemplate::factory()->create(['code' => 'RT-OFF', 'is_active' => false]);

    $this->actingAs($officer)->get(route('risks.create'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('library', 1)
        ->where('library.0.title', 'Aktif')
        ->where('library.0.causes', ['C1']));

    $risk = Risk::factory()->create(['org_unit_id' => $unit->id, 'created_by' => $officer->id]);
    $this->actingAs($officer)->get(route('risks.edit', $risk))->assertOk()->assertInertia(fn (Assert $page) => $page->has('library', 0));
});

it('offers only active control templates on the assessment form', function () {
    $this->travelTo(now()->setDate(2027, 3, 1));
    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    RiskPeriod::factory()->create();
    $unit = OrgUnit::factory()->create();
    $officer = userWithRole(Role::RiskOfficer);
    $officer->orgUnits()->attach($unit);
    $risk = Risk::factory()->create(['org_unit_id' => $unit->id, 'created_by' => $officer->id]);
    ControlTemplate::factory()->create(['code' => 'CT-ON', 'name' => 'Aktif', 'type' => ControlType::Corrective]);
    ControlTemplate::factory()->create(['code' => 'CT-OFF', 'is_active' => false]);

    $this->actingAs($officer)->get(route('risks.assessments.create', $risk))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('library', 1)
        ->where('library.0.name', 'Aktif')
        ->where('library.0.type', 'corrective'));
});

it('seeds generic templates once and links them to the taxonomy', function () {
    $this->seed(RiskTaxonomySeeder::class);

    $this->seed(LibraryTemplateSeeder::class);
    $this->seed(LibraryTemplateSeeder::class);

    expect(RiskTemplate::count())->toBe(10)
        ->and(ControlTemplate::count())->toBe(8)
        ->and(RiskTemplate::whereNull('risk_category_id')->count())->toBe(0);
});
