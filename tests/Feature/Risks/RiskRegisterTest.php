<?php

declare(strict_types=1);

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Actions\CreateRiskAction;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Actions\UpdateRiskAction;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Risks\Models\RiskImpact;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->subUnit = OrgUnit::factory()->create(['code' => 'DST-1', 'name' => 'Sub Bagian Jaringan', 'parent_id' => $this->unit->id, 'level' => OrgUnitLevel::SubBagian]);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);
    $this->area = ProcessArea::factory()->create(['name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Kepala Distribusi']);
    $this->owner->orgUnits()->attach($this->unit);
});

function riskData(int $unitId, int $categoryId, int $ownerId, array $overrides = []): RiskData
{
    return new RiskData(...array_merge([
        'title' => 'Kebocoran pipa transmisi',
        'description' => null,
        'orgUnitId' => $unitId,
        'categoryId' => $categoryId,
        'objective' => null,
        'ownerId' => $ownerId,
        'identifiedAt' => CarbonImmutable::parse('2027-02-10'),
        'processAreaId' => ProcessArea::query()->value('id'),
        'causes' => ['Pipa berumur'],
        'causeTypes' => ['C'],
        'impacts' => ['Kehilangan air'],
    ], $overrides));
}

function createRiskFor(object $test, array $overrides = []): Risk
{
    return app(CreateRiskAction::class)->execute(
        riskData($test->unit->id, $test->category->id, $test->owner->id, $overrides),
        $test->officer,
    );
}

function riskPayload(object $test, array $overrides = []): array
{
    return array_merge([
        'title' => 'Kebocoran pipa transmisi',
        'description' => '',
        'org_unit_id' => (string) $test->unit->id,
        'risk_category_id' => (string) $test->category->id,
        'process_area_id' => (string) $test->area->id,
        'objective' => '',
        'owner_id' => (string) $test->owner->id,
        'identified_at' => '2027-02-10',
        'causes' => ['A'],
        'cause_types' => ['C'],
        'impacts' => ['B'],
    ], $overrides);
}

/**
 * @return list<string>
 */
function registerTitles(object $test, User $user, array $query = []): array
{
    $titles = [];
    $test->actingAs($user)->get(route('risks.index', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$titles) {
            $titles = array_column($page->toArray()['props']['risks']['data'], 'title');
        });

    return $titles;
}

it('opens the register for every role except Super Admin', function (Role $role, int $status) {
    $this->actingAs(userWithRole($role))->get(route('risks.index'))->assertStatus($status);
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'Risk Owner' => [Role::RiskOwner, 200],
    'Risk Officer' => [Role::RiskOfficer, 200],
    'Direksi' => [Role::Direksi, 200],
    'Dewan Pengawas' => [Role::DewanPengawas, 200],
    'SPI' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
]);

it('lets only a Risk Officer with a unit create risks', function () {
    $this->actingAs($this->officer)->get(route('risks.create'))->assertOk();

    foreach ([Role::RiskOwner, Role::RiskAdmin, Role::Spi, Role::Direksi] as $role) {
        $user = userWithRole($role);
        $this->actingAs($user)->get(route('risks.create'))->assertForbidden();
        $this->actingAs($user)->post(route('risks.store'), riskPayload($this))->assertForbidden();
    }

    $this->actingAs(userWithRole(Role::RiskOfficer))->get(route('risks.create'))->assertForbidden();
    expect(Risk::count())->toBe(0);
});

it('creates a draft risk with causes, impacts and a generated code (FR-RR-01, FR-RR-02)', function () {
    $this->actingAs($this->officer)->get(route('risks.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('risks/form')
            ->where('values.org_unit_id', (string) $this->unit->id)
            ->where('values.owner_id', (string) $this->owner->id));

    $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, [
        'objective' => 'NRW di bawah 25%',
        'causes' => ['Pipa berumur', '  ', 'Tekanan berlebih'],
        'cause_types' => ['C', '', 'UC'],
        'impacts' => ['Kehilangan air'],
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $risk = Risk::with(['causes', 'impacts'])->sole();
    expect($risk->code)->toBe('DST-2027-001')
        ->and($risk->status)->toBe(RiskStatus::Draft)
        ->and($risk->created_by)->toBe($this->officer->id)
        ->and($risk->owner_id)->toBe($this->owner->id)
        ->and($risk->objective)->toBe('NRW di bawah 25%')
        ->and($risk->process_area_id)->toBe($this->area->id)
        ->and($risk->causes->pluck('description')->all())->toBe(['Pipa berumur', 'Tekanan berlebih'])
        ->and($risk->causes->pluck('controllability')->all())->toBe(['C', 'UC'])
        ->and($risk->impacts->pluck('description')->all())->toBe(['Kehilangan air']);
});

it('requires a process area and a C or UC mark on every cause (Buku Pedoman v8)', function () {
    $post = fn (array $overrides) => $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, $overrides));

    $post(['process_area_id' => ''])->assertSessionHasErrors('process_area_id');
    $post(['process_area_id' => '9999'])->assertSessionHasErrors('process_area_id');
    $post(['cause_types' => ['']])->assertSessionHasErrors('cause_types.0');
    $post(['cause_types' => ['X']])->assertSessionHasErrors('cause_types.0');

    $inactive = ProcessArea::factory()->create(['is_active' => false]);
    $post(['process_area_id' => (string) $inactive->id])->assertSessionHasErrors('process_area_id');

    expect(Risk::count())->toBe(0);
});

it('keeps an inactive process area selectable on the risk that already uses it', function () {
    $risk = createRiskFor($this);
    $this->area->update(['is_active' => false]);

    $this->actingAs($this->officer)->put(route('risks.update', $risk), riskPayload($this))->assertSessionHasNoErrors();

    $this->actingAs($this->officer)->get(route('risks.edit', $risk))
        ->assertInertia(fn (Assert $page) => $page->where('values.process_area_id', (string) $this->area->id)->has('options.processAreas', 1)->where('values.cause_types', ['C']));
});

it('numbers codes per unit per identification year', function () {
    $this->officer->orgUnits()->attach($this->otherUnit);
    $financeOwner = userWithRole(Role::RiskOwner);
    $financeOwner->orgUnits()->attach($this->otherUnit);

    $codes = [
        createRiskFor($this)->code,
        createRiskFor($this)->code,
        createRiskFor($this, ['identifiedAt' => CarbonImmutable::parse('2026-11-30')])->code,
        createRiskFor($this, ['orgUnitId' => $this->otherUnit->id, 'ownerId' => $financeOwner->id])->code,
        createRiskFor($this)->code,
    ];

    expect($codes)->toBe(['DST-2027-001', 'DST-2027-002', 'DST-2026-001', 'KEU-2027-001', 'DST-2027-003']);
});

it('requires at least one cause and one impact (FR-RR-02)', function () {
    $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, ['causes' => ['   '], 'impacts' => ['']]))
        ->assertSessionHasErrors(['causes.0', 'impacts.0']);

    expect(Risk::count())->toBe(0);
});

it('rejects a future identification date', function () {
    $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, ['identified_at' => '2027-03-02']))
        ->assertSessionHasErrors('identified_at');
});

it('only accepts units within the maker scope (FR-UM-06)', function () {
    $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, ['org_unit_id' => (string) $this->otherUnit->id]))
        ->assertSessionHasErrors('org_unit_id');
});

it('requires the risk owner to be a Risk Owner of the unit or a parent unit', function () {
    $outsider = userWithRole(Role::RiskOwner);
    $outsider->orgUnits()->attach($this->otherUnit);

    $this->actingAs($this->officer)->post(route('risks.store'), riskPayload($this, ['owner_id' => (string) $outsider->id]))
        ->assertSessionHasErrors('owner_id');

    expect(fn () => createRiskFor($this, ['ownerId' => $outsider->id]))->toThrow(InvalidArgumentException::class);

    // Kepala Bagian di unit induk sah sebagai owner risiko sub-bagian.
    $risk = createRiskFor($this, ['orgUnitId' => $this->subUnit->id]);
    expect($risk->code)->toBe('DST-1-2027-001');
});

it('limits Risk Officers and Risk Owners to their unit and sub-units (FR-UM-06)', function () {
    $own = createRiskFor($this, ['title' => 'Risiko unit sendiri']);
    $sub = createRiskFor($this, ['title' => 'Risiko sub-bagian', 'orgUnitId' => $this->subUnit->id]);
    $other = Risk::factory()->create(['title' => 'Risiko keuangan', 'org_unit_id' => $this->otherUnit->id]);

    foreach ([$this->officer, $this->owner] as $user) {
        expect(registerTitles($this, $user))->toEqualCanonicalizing(['Risiko unit sendiri', 'Risiko sub-bagian']);

        $this->actingAs($user)->get(route('risks.show', $sub))->assertOk();
        $this->actingAs($user)->get(route('risks.show', $other))->assertForbidden();
    }

    expect(registerTitles($this, userWithRole(Role::Spi)))->toContain('Risiko unit sendiri', 'Risiko keuangan');
    $this->actingAs(userWithRole(Role::RiskAdmin))->get(route('risks.show', $other))->assertOk();
    expect($own->exists)->toBeTrue();
});

it('filters the register by search, unit, category and status (FR-RR-07)', function () {
    createRiskFor($this, ['title' => 'Kebocoran pipa']);
    createRiskFor($this, ['title' => 'Tekanan rendah', 'orgUnitId' => $this->subUnit->id]);
    $finance = RiskCategory::factory()->create(['code' => 'KU']);
    Risk::factory()->create(['title' => 'Tunggakan rekening', 'org_unit_id' => $this->otherUnit->id, 'risk_category_id' => $finance->id, 'status' => RiskStatus::Approved]);

    $admin = userWithRole(Role::RiskAdmin);

    expect(registerTitles($this, $admin, ['search' => 'bocor']))->toBe(['Kebocoran pipa'])
        ->and(registerTitles($this, $admin, ['unit' => $this->unit->id]))->toEqualCanonicalizing(['Kebocoran pipa', 'Tekanan rendah'])
        ->and(registerTitles($this, $admin, ['category' => $finance->id]))->toBe(['Tunggakan rekening'])
        ->and(registerTitles($this, $admin, ['status' => RiskStatus::Approved->value]))->toBe(['Tunggakan rekening']);
});

it('updates a draft, syncs causes and impacts, and keeps the code', function () {
    $risk = createRiskFor($this, ['causes' => ['Pipa berumur', 'Tekanan berlebih'], 'impacts' => ['Kehilangan air']]);

    $this->actingAs($this->officer)->get(route('risks.edit', $risk))
        ->assertInertia(fn (Assert $page) => $page->where('values.causes', ['Pipa berumur', 'Tekanan berlebih']));

    $this->actingAs($this->officer)->put(route('risks.update', $risk), riskPayload($this, [
        'title' => 'Kebocoran pipa distribusi',
        'org_unit_id' => (string) $this->subUnit->id,
        'causes' => ['Tekanan berlebih'],
        'impacts' => ['Kehilangan air', 'Pengaduan pelanggan'],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('risks.show', $risk));

    $risk->refresh()->load(['causes', 'impacts']);
    expect($risk->title)->toBe('Kebocoran pipa distribusi')
        ->and($risk->code)->toBe('DST-2027-001')
        ->and($risk->org_unit_id)->toBe($this->subUnit->id)
        ->and($risk->causes->pluck('description')->all())->toBe(['Tekanan berlebih'])
        ->and($risk->impacts->pluck('description')->all())->toBe(['Kehilangan air', 'Pengaduan pelanggan'])
        ->and(RiskCause::count())->toBe(1);
});

it('allows direct changes only while the risk is a draft (BR-04)', function (RiskStatus $status) {
    $risk = createRiskFor($this);
    $risk->forceFill(['status' => $status])->save();

    expect($this->officer->can('update', $risk))->toBeFalse()
        ->and($this->officer->can('delete', $risk))->toBeFalse()
        ->and(fn () => app(UpdateRiskAction::class)->execute($risk, riskData($this->unit->id, $this->category->id, $this->owner->id)))
        ->toThrow(LogicException::class)
        ->and(fn () => app(DeleteRiskAction::class)->execute($risk))->toThrow(LogicException::class);

    $this->actingAs($this->officer)->get(route('risks.edit', $risk))->assertForbidden();
    $this->actingAs($this->officer)->put(route('risks.update', $risk), riskPayload($this))->assertForbidden();
    $this->actingAs($this->officer)->delete(route('risks.destroy', $risk))->assertForbidden();
})->with([RiskStatus::Submitted, RiskStatus::Reviewed, RiskStatus::Approved, RiskStatus::Closed]);

it('does not let a Risk Owner or an officer of another unit edit a draft', function () {
    $risk = createRiskFor($this);
    $foreignOfficer = userWithRole(Role::RiskOfficer);
    $foreignOfficer->orgUnits()->attach($this->otherUnit);

    expect($this->owner->can('update', $risk))->toBeFalse()
        ->and($foreignOfficer->can('update', $risk))->toBeFalse()
        ->and($foreignOfficer->can('view', $risk))->toBeFalse();
});

it('deletes a draft with its causes and impacts and records it in the audit trail', function () {
    $risk = createRiskFor($this);

    $this->actingAs($this->officer)->delete(route('risks.destroy', $risk))
        ->assertRedirect(route('risks.index'));

    expect(Risk::count())->toBe(0)
        ->and(RiskCause::count())->toBe(0)
        ->and(RiskImpact::count())->toBe(0)
        ->and(AuditLog::where('auditable_type', 'risk')->where('event', AuditEvent::Deleted)->value('auditable_label'))
        ->toBe('DST-2027-001 Kebocoran pipa transmisi');
});

it('records creation of the risk and its causes in the audit trail (FR-AT-01)', function () {
    $this->actingAs($this->officer);
    $risk = createRiskFor($this);

    $log = AuditLog::where('auditable_type', 'risk')->where('auditable_id', $risk->id)->sole();
    expect($log->user_id)->toBe($this->officer->id)
        ->and($log->new_values)->toMatchArray(['code' => 'DST-2027-001', 'status' => 'draft'])
        ->and(AuditLog::where('auditable_type', 'risk_cause')->count())->toBe(1)
        ->and(AuditLog::where('auditable_type', 'risk_impact')->count())->toBe(1);
});

it('shows the risk detail with causes and impacts', function () {
    $risk = createRiskFor($this, ['causes' => ['Pipa berumur'], 'impacts' => ['Kehilangan air']]);

    $this->actingAs($this->owner)->get(route('risks.show', $risk))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('risks/show')
            ->where('risk.code', 'DST-2027-001')
            ->where('risk.causes', ['Pipa berumur'])
            ->where('risk.impacts', ['Kehilangan air'])
            ->where('risk.owner', 'Kepala Distribusi'));
});

it('lists only active Risk Owners as candidates', function () {
    $inactive = userWithRole(Role::RiskOwner, ['status' => 'inactive']);
    $inactive->orgUnits()->attach($this->unit);

    expect(Risk::ownerCandidatesFor($this->unit)->pluck('id')->all())->toBe([$this->owner->id])
        ->and(User::find($inactive->id))->not->toBeNull();
});

it('stores the SOP link on create and update and finds risks by SOP code', function () {
    $this->actingAs($this->officer)
        ->post(route('risks.store'), riskPayload($this, ['sop_code' => 'SOP-AMP-02', 'sop_reference' => 'R-02.1']))
        ->assertRedirect();

    $risk = Risk::query()->firstOrFail();
    expect($risk->sop_code)->toBe('SOP-AMP-02')->and($risk->sop_reference)->toBe('R-02.1');

    $this->actingAs($this->officer)
        ->put(route('risks.update', $risk), riskPayload($this, ['sop_code' => 'SOP-AMP-03', 'sop_reference' => '']))
        ->assertRedirect();

    expect($risk->refresh()->sop_code)->toBe('SOP-AMP-03')->and($risk->sop_reference)->toBeNull();

    createRiskFor($this, ['title' => 'Risiko lain']);

    $this->actingAs($this->officer)->get(route('risks.index', ['search' => 'AMP-03']))
        ->assertInertia(fn (Assert $page) => $page->has('risks.data', 1)->where('risks.data.0.sop', 'SOP-AMP-03'));

    $this->actingAs($this->officer)->get(route('risks.show', $risk))
        ->assertInertia(fn (Assert $page) => $page->where('risk.sopCode', 'SOP-AMP-03'));
});

it('rejects an SOP code that is too long', function () {
    $this->actingAs($this->officer)
        ->post(route('risks.store'), riskPayload($this, ['sop_code' => str_repeat('A', 51)]))
        ->assertSessionHasErrors('sop_code');
});
