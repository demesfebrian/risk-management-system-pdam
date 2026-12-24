<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

it('restricts the process area page by role', function (Role $role, int $status) {
    $this->actingAs(userWithRole($role))->get(route('master-data.process-areas'))->assertStatus($status);
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
]);

it('lets only Risk Admin change process areas', function () {
    $spi = userWithRole(Role::Spi);
    $area = ProcessArea::factory()->create();

    $this->actingAs($spi)->post(route('master-data.process-areas.store'), ['name' => 'Baru', 'is_active' => true])->assertForbidden();
    $this->actingAs($spi)->put(route('master-data.process-areas.update', $area), ['name' => 'Ubah', 'is_active' => true])->assertForbidden();
    $this->actingAs($spi)->delete(route('master-data.process-areas.destroy', $area))->assertForbidden();

    $this->actingAs($spi)->get(route('master-data.process-areas'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/process-areas')->where('can.create', false)->where('areas.0.can.update', false));
});

it('creates, updates and audits a process area', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->post(route('master-data.process-areas.store'), ['name' => 'AMDK', 'scope' => 'Air minum dalam kemasan', 'is_active' => true])
        ->assertSessionHasNoErrors();
    $area = ProcessArea::where('name', 'AMDK')->firstOrFail();

    $this->actingAs($admin)->put(route('master-data.process-areas.update', $area), ['name' => 'AMDK', 'scope' => null, 'is_active' => false])
        ->assertSessionHasNoErrors();

    expect($area->fresh())->scope->toBeNull()->is_active->toBeFalse()
        ->and(AuditLog::where('auditable_type', 'process_area')->count())->toBe(2);
});

it('requires a unique name', function () {
    $admin = userWithRole(Role::RiskAdmin);
    ProcessArea::factory()->create(['name' => 'Distribusi']);

    $this->actingAs($admin)->post(route('master-data.process-areas.store'), ['name' => 'Distribusi', 'is_active' => true])
        ->assertSessionHasErrors('name');
    $this->actingAs($admin)->post(route('master-data.process-areas.store'), ['name' => '', 'is_active' => true])
        ->assertSessionHasErrors('name');
});

it('refuses to delete a process area that risks use and deletes an unused one', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $used = ProcessArea::factory()->create();
    Risk::factory()->create(['process_area_id' => $used->id]);
    $unused = ProcessArea::factory()->create();

    $this->actingAs($admin)->delete(route('master-data.process-areas.destroy', $used))
        ->assertSessionHas('error', __('master-data.process_areas.in_use', ['name' => $used->name]));
    $this->actingAs($admin)->delete(route('master-data.process-areas.destroy', $unused))->assertSessionMissing('error');

    expect(ProcessArea::find($used->id))->not->toBeNull()
        ->and(ProcessArea::find($unused->id))->toBeNull();
});

it('filters process areas by name or scope and reports usage', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $distribution = ProcessArea::factory()->create(['name' => 'Distribusi', 'scope' => 'Jaringan pipa']);
    ProcessArea::factory()->create(['name' => 'Keuangan dan anggaran', 'scope' => 'Kas']);
    Risk::factory()->count(2)->create(['process_area_id' => $distribution->id]);

    $this->actingAs($admin)->get(route('master-data.process-areas', ['search' => 'pipa']))
        ->assertInertia(fn (Assert $page) => $page->has('areas', 1)->where('areas.0.name', 'Distribusi')->where('areas.0.used', 2));
});
