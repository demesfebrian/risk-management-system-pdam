<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incidents\Actions\AddIncidentActionAction;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Database\Seeders\Pdam\IncidentTypeSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);
    $this->type = IncidentType::factory()->create(['code' => 'PIPA', 'name' => 'Pipa bocor atau pecah']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->admin = userWithRole(Role::RiskAdmin);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function postIncident(object $test, array $overrides = [], ?object $user = null): \Illuminate\Testing\TestResponse
{
    return $test->actingAs($user ?? $test->officer)->post(route('incidents.store'), [
        'title' => 'Pipa transmisi 300 mm pecah',
        'description' => 'Pipa pecah di Jl. Merdeka sehingga pengaliran ke dua kelurahan terhenti.',
        'cause' => 'Tekanan berlebih setelah perbaikan pompa.',
        'org_unit_id' => (string) $test->unit->id,
        'incident_type_id' => (string) $test->type->id,
        'risk_category_id' => (string) $test->category->id,
        'risk_id' => '',
        'occurred_at' => '2027-03-15',
        'discovered_at' => '2027-03-16',
        'potential_loss' => '50.000.000',
        'actual_loss' => '20.000.000',
        'recovery_amount' => '4.500.000,50',
        'verifier_id' => (string) $test->owner->id,
        ...$overrides,
    ]);
}

function reportIncident(object $test): Incident
{
    postIncident($test)->assertSessionHasNoErrors();

    return Incident::query()->latest('id')->firstOrFail();
}

/**
 * @return array<string, mixed>
 */
function incidentPage(object $test, object $user, Incident $incident): array
{
    $props = [];
    $test->actingAs($user)->get(route('incidents.show', $incident))
        ->assertInertia(function (Assert $page) use (&$props) {
            $page->component('incidents/show');
            $props = $page->toArray()['props'];
        });

    return $props;
}

/**
 * @param  array<string, string>  $query
 * @return list<string>
 */
function incidentCodes(object $test, object $user, array $query = []): array
{
    $codes = [];
    $test->actingAs($user)->get(route('incidents.index', $query))
        ->assertInertia(function (Assert $page) use (&$codes) {
            $codes = array_column($page->toArray()['props']['incidents']['data'], 'code');
        });

    return $codes;
}

function verifiedIncident(object $test): Incident
{
    $incident = reportIncident($test);
    app(SubmitForApprovalAction::class)->execute($incident, $test->officer);
    app(ApproveAction::class)->execute($incident, $test->owner);

    return $incident->refresh();
}

it('limits incident pages by role (FR-LE-01)', function () {
    $direksi = userWithRole(Role::Direksi);
    $spi = userWithRole(Role::Spi);
    $superAdmin = userWithRole(Role::SuperAdmin);

    $this->actingAs($this->officer)->get(route('incidents.create'))->assertOk();
    $this->actingAs($this->owner)->get(route('incidents.create'))->assertOk();
    $this->actingAs($direksi)->get(route('incidents.index'))->assertOk();
    $this->actingAs($direksi)->get(route('incidents.create'))->assertForbidden();
    $this->actingAs($spi)->get(route('incidents.index'))->assertOk();
    $this->actingAs($spi)->get(route('incidents.create'))->assertForbidden();
    $this->actingAs($superAdmin)->get(route('incidents.index'))->assertForbidden();
});

it('records an incident with a generated code and net loss (FR-LE-01, FR-LE-02)', function () {
    $incident = reportIncident($this);

    expect($incident->code)->toBe('INS-DST-2027-001')
        ->and($incident->status)->toBe(IncidentStatus::Draft)
        ->and($incident->actual_loss)->toBe('20000000.00')
        ->and($incident->recovery_amount)->toBe('4500000.50')
        ->and($incident->net_loss)->toBe('15499999.50')
        ->and($incident->created_by)->toBe($this->officer->id)
        ->and(reportIncident($this)->code)->toBe('INS-DST-2027-002');

    expect(AuditLog::where('auditable_type', 'incident')->where('auditable_id', $incident->id)->where('event', 'created')->exists())->toBeTrue();
});

it('updates a draft through the edit form', function () {
    $incident = reportIncident($this);

    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))
        ->assertInertia(fn (Assert $page) => $page
            ->component('incidents/form')
            ->where('values.actual_loss', '20000000')
            ->where('values.recovery_amount', '4500000.50')
            ->where('urls.submit', route('incidents.update', $incident)));

    $this->actingAs($this->officer)->put(route('incidents.update', $incident), [
        'title' => 'Pipa transmisi 300 mm pecah (revisi)',
        'description' => $incident->description,
        'cause' => $incident->cause,
        'org_unit_id' => (string) $this->unit->id,
        'incident_type_id' => (string) $this->type->id,
        'risk_category_id' => (string) $this->category->id,
        'occurred_at' => '2027-03-15',
        'discovered_at' => '2027-03-16',
        'actual_loss' => '25.000.000',
        'verifier_id' => (string) $this->owner->id,
    ])->assertRedirect(route('incidents.show', $incident));

    $incident->refresh();
    expect($incident->title)->toBe('Pipa transmisi 300 mm pecah (revisi)')
        ->and($incident->net_loss)->toBe('25000000.00')
        ->and($incident->code)->toBe('INS-DST-2027-001');
});

it('rejects a corrective action that belongs to another incident', function () {
    $incident = verifiedIncident($this);
    $other = verifiedIncident($this);
    $action = app(AddIncidentActionAction::class)->execute($other, 'Ganti meter', $this->officer->id, CarbonImmutable::parse('2027-04-01'), $this->officer);

    $this->actingAs($this->officer)->post(route('incidents.actions.complete', [$incident, $action]), ['completion_note' => 'Selesai.'])
        ->assertNotFound();
});

it('validates dates and loss amounts', function () {
    postIncident($this, ['occurred_at' => '2027-03-17'])->assertSessionHasErrors(['discovered_at']);
    postIncident($this, ['occurred_at' => '2027-03-21', 'discovered_at' => '2027-03-21'])->assertSessionHasErrors(['occurred_at', 'discovered_at']);
    postIncident($this, ['recovery_amount' => '25.000.000'])->assertSessionHasErrors(['recovery_amount' => __('incidents.errors.recovery_exceeds_actual')]);
    postIncident($this, ['actual_loss' => 'dua juta'])->assertSessionHasErrors(['actual_loss' => __('incidents.errors.amount')]);

    expect(Incident::count())->toBe(0);
});

it('does not let the reporter verify their own report (BR-06)', function () {
    $this->actingAs($this->owner)->get(route('incidents.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('incidents/form')
            ->where('values.org_unit_id', (string) $this->unit->id)
            ->where('options.verifiers.'.$this->unit->id, []));

    postIncident($this, ['verifier_id' => (string) $this->owner->id], $this->owner)->assertSessionHasErrors(['verifier_id']);
    expect(Incident::count())->toBe(0);
});

it('only links risks from the same unit (FR-LE-04)', function () {
    $otherUnit = OrgUnit::factory()->create(['code' => 'PRD']);
    $foreign = Risk::factory()->create(['org_unit_id' => $otherUnit->id, 'risk_category_id' => $this->category->id]);
    $own = Risk::factory()->create(['org_unit_id' => $this->unit->id, 'risk_category_id' => $this->category->id, 'owner_id' => $this->owner->id]);

    postIncident($this, ['risk_id' => (string) $foreign->id])->assertSessionHasErrors(['risk_id']);
    postIncident($this, ['risk_id' => (string) $own->id])->assertSessionHasNoErrors();

    expect(Incident::sole()->risk_id)->toBe($own->id);
});

it('sends the report to the verifier and locks it once verified (FR-LE-01, BR-04)', function () {
    $incident = reportIncident($this);

    $this->actingAs($this->officer)->post(route('workflow.transition', ['type' => 'incident', 'id' => $incident->id, 'action' => 'submit']))
        ->assertSessionHas('status', __('workflow.flash.submit'));

    expect($incident->refresh()->status)->toBe(IncidentStatus::Submitted)
        ->and($this->owner->notifications()->count())->toBe(1);

    $row = inboxRows($this, $this->owner)[0];
    expect($row['title'])->toContain($incident->code)
        ->and($row['type'])->toBe(__('workflow.inbox.types.incident'));

    $this->actingAs($this->owner)->post(route('workflow.transition', ['type' => 'incident', 'id' => $incident->id, 'action' => 'approve']))
        ->assertSessionHasNoErrors();

    expect($incident->refresh()->status)->toBe(IncidentStatus::Approved);
    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))->assertForbidden();
});

it('returns the report to the reporter with a mandatory comment', function () {
    $incident = reportIncident($this);
    app(SubmitForApprovalAction::class)->execute($incident, $this->officer);

    $return = route('workflow.transition', ['type' => 'incident', 'id' => $incident->id, 'action' => 'return']);
    $this->actingAs($this->owner)->post($return)->assertSessionHasErrors(['comment']);
    $this->actingAs($this->owner)->post($return, ['comment' => 'Lengkapi foto lokasi.'])->assertSessionHasNoErrors();

    expect($incident->refresh()->status)->toBe(IncidentStatus::Returned);
    expect(inboxTitles($this, $this->officer, 'returned')[0])->toContain($incident->code);
    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))->assertOk();
});

it('tracks corrective actions and lets the PIC complete their own (FR-LE-05)', function () {
    $incident = reportIncident($this);

    $this->actingAs($this->officer)->post(route('incidents.actions.store', $incident), [
        'description' => 'Ganti ruas pipa',
        'pic_id' => (string) $this->officer->id,
        'due_date' => '2027-04-01',
    ])->assertForbidden();

    $incident = verifiedIncident($this);
    $pic = userWithRole(Role::RiskOfficer, ['name' => 'Teknisi Lapangan']);
    $pic->orgUnits()->attach($this->unit);
    $outsider = userWithRole(Role::RiskOfficer);

    $this->actingAs($this->officer)->post(route('incidents.actions.store', $incident), [
        'description' => 'Ganti ruas pipa yang pecah',
        'pic_id' => (string) $outsider->id,
        'due_date' => '2027-04-01',
    ])->assertSessionHasErrors(['pic_id']);

    $this->actingAs($this->officer)->post(route('incidents.actions.store', $incident), [
        'description' => 'Ganti ruas pipa yang pecah',
        'pic_id' => (string) $pic->id,
        'due_date' => '2027-04-01',
    ])->assertSessionHasNoErrors()->assertSessionHas('status', __('incidents.flash.action_added'));

    $action = IncidentAction::sole();
    $props = incidentPage($this, $pic, $incident);
    expect($props['actions'][0]['description'])->toBe('Ganti ruas pipa yang pecah')
        ->and($props['actions'][0]['state'])->toBe('open')
        ->and($props['actions'][0]['can']['complete'])->toBeTrue();

    $complete = route('incidents.actions.complete', [$incident, $action]);
    $this->actingAs($pic)->post($complete)->assertSessionHasErrors(['completion_note']);
    $this->actingAs($pic)->post($complete, ['completion_note' => 'Pipa diganti, pengaliran normal.'])
        ->assertSessionHas('status', __('incidents.flash.action_completed'));

    expect($action->refresh()->completed_at?->toDateString())->toBe('2027-03-20')
        ->and($pic->can('update', $action))->toBeFalse();
});

it('closes an incident only by the verifier after every action is complete (FR-LE-05)', function () {
    $incident = verifiedIncident($this);

    $this->actingAs($this->owner)->post(route('incidents.actions.store', $incident), [
        'description' => 'Evaluasi pengaturan tekanan',
        'pic_id' => (string) $this->officer->id,
        'due_date' => '2027-03-25',
    ])->assertSessionHasNoErrors();

    $close = route('incidents.close', $incident);
    $this->actingAs($this->owner)->post($close)->assertSessionHas('error', __('incidents.errors.open_actions'));
    $this->actingAs($this->officer)->post($close)->assertForbidden();

    $action = IncidentAction::sole();
    $this->actingAs($this->officer)->post(route('incidents.actions.complete', [$incident, $action]), ['completion_note' => 'Setelan PRV diperbarui.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->post($close, ['closing_note' => 'Penanganan tuntas.'])
        ->assertSessionHas('status', __('incidents.flash.closed'));

    $incident->refresh();
    expect($incident->status)->toBe(IncidentStatus::Closed)
        ->and($incident->closed_by)->toBe($this->owner->id)
        ->and($incident->closing_note)->toBe('Penanganan tuntas.')
        ->and($this->owner->can('revise', $incident))->toBeFalse()
        ->and($this->officer->can('manageActions', $incident))->toBeFalse();
});

it('scopes incidents to the user units (FR-UM-06)', function () {
    $incident = reportIncident($this);
    $otherUnit = OrgUnit::factory()->create(['code' => 'PRD']);
    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach($otherUnit);
    $direksi = userWithRole(Role::Direksi);

    $this->actingAs($outsider)->get(route('incidents.show', $incident))->assertForbidden();
    expect(incidentCodes($this, $outsider))->toBe([])
        ->and(incidentCodes($this, $direksi))->toBe([$incident->code]);
    $this->actingAs($outsider)->post(route('incidents.close', $incident))->assertForbidden();
    $this->actingAs($direksi)->get(route('incidents.show', $incident))->assertOk();
});

it('deletes only drafts without workflow history', function () {
    $incident = reportIncident($this);
    app(SubmitForApprovalAction::class)->execute($incident, $this->officer);
    expect($this->officer->can('delete', $incident->refresh()))->toBeFalse();

    $draft = reportIncident($this);
    $this->actingAs($this->officer)->delete(route('incidents.destroy', $incident))->assertForbidden();
    $this->actingAs($this->officer)->delete(route('incidents.destroy', $draft))->assertRedirect(route('incidents.index'));

    expect(Incident::find($draft->id))->toBeNull();
});

it('lets the Risk Admin manage incident types and protects used ones (FR-LE-03)', function () {
    $this->actingAs($this->admin)
        ->post(route('master-data.incident-types.store'), ['code' => 'meter', 'name' => 'Meter air rusak massal', 'is_active' => true])
        ->assertSessionHasNoErrors();

    expect(IncidentType::where('code', 'METER')->exists())->toBeTrue();

    reportIncident($this);
    $this->actingAs($this->admin)
        ->delete(route('master-data.incident-types.destroy', $this->type))
        ->assertSessionHas('error', __('incidents.types.in_use', ['name' => $this->type->name]));

    $this->actingAs($this->admin)->get(route('master-data.incident-types'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/incident-types')->where('types', fn ($types) => collect($types)->contains('name', 'Meter air rusak massal')));
    $this->actingAs($this->officer)->get(route('master-data.incident-types'))->assertForbidden();
});

it('seeds the default PDAM incident types once', function () {
    $this->seed(IncidentTypeSeeder::class);
    $count = IncidentType::count();
    $this->seed(IncidentTypeSeeder::class);

    expect(IncidentType::count())->toBe($count)
        ->and(IncidentType::where('code', 'FRAUD')->exists())->toBeTrue();
});

it('proposes a new risk from an incident and links it (FR-LE-04)', function () {
    $incident = verifiedIncident($this);

    expect(incidentPage($this, $this->officer, $incident)['can']['proposeRisk'])->toBeTrue();

    $values = [];
    $this->actingAs($this->officer)->get(route('risks.create', ['incident' => $incident->id]))
        ->assertInertia(function (Assert $page) use (&$values, $incident) {
            $page->where('fromIncident', true)
                ->where('values.title', $incident->title)
                ->where('values.org_unit_id', (string) $this->unit->id)
                ->where('values.causes', [$incident->cause])
                ->where('values.identified_at', '2027-03-16')
                ->where('values.incident', $incident->id);
            $values = $page->toArray()['props']['values'];
        });

    $this->actingAs($this->officer)->post(route('risks.store'), [...$values, 'process_area_id' => (string) ProcessArea::factory()->create()->id, 'cause_types' => ['UC'], 'impacts' => ['Pengaliran terhenti']])
        ->assertSessionHasNoErrors();

    $risk = Risk::query()->latest('id')->firstOrFail();
    expect($incident->refresh()->risk_id)->toBe($risk->id);

    $this->actingAs($this->officer)->get(route('risks.show', $risk))
        ->assertInertia(fn (Assert $page) => $page->where('incidents.0.code', $incident->code));
});

it('ignores incidents the user cannot see when proposing a risk', function () {
    $otherUnit = OrgUnit::factory()->create(['code' => 'PRD']);
    $incident = Incident::factory()->create(['org_unit_id' => $otherUnit->id, 'title' => 'Kejadian unit lain']);

    $this->actingAs($this->officer)->get(route('risks.create', ['incident' => $incident->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('fromIncident', false)
            ->where('values.title', '')
            ->where('values.incident', null));
});

it('records service impact, location, and immediate action with an audit trail (FR-LE-07)', function () {
    postIncident($this, [
        'location' => 'Jl. Merdeka, Desa Contoh',
        'immediate_action' => 'Menutup katup dan mengirim tangki air.',
        'disruption_hours' => '6,5',
        'affected_customers' => '1.250',
    ])->assertSessionHasNoErrors();
    $incident = Incident::sole();

    expect($incident->location)->toBe('Jl. Merdeka, Desa Contoh')
        ->and($incident->disruption_hours)->toBe('6.50')
        ->and((int) $incident->affected_customers)->toBe(1250);

    $log = AuditLog::where('auditable_type', 'incident')->where('event', 'created')->sole();
    expect($log->new_values)->toHaveKeys(['location', 'immediate_action', 'disruption_hours', 'affected_customers']);

    $page = incidentPage($this, $this->officer, $incident)['incident'];
    expect($page['disruptionHours'])->toBe('6,5')->and($page['affectedCustomers'])->toBe('1.250');

    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))
        ->assertInertia(fn (Assert $page) => $page->where('values.disruption_hours', '6,5')->where('values.affected_customers', '1250'));

    postIncident($this, ['disruption_hours' => '-1', 'affected_customers' => 'banyak'])->assertSessionHasErrors(['disruption_hours', 'affected_customers']);

    foreach (['id', 'en'] as $locale) {
        foreach (['location', 'immediate_action', 'disruption_hours', 'affected_customers'] as $field) {
            expect(trans()->hasForLocale('incidents.fields.'.$field, $locale))->toBeTrue();
        }
    }
});

it('still opens older incidents without the new columns (FR-LE-07)', function () {
    $incident = reportIncident($this);
    expect($incident->disruption_hours)->toBeNull()->and($incident->location)->toBeNull();

    $page = incidentPage($this, $this->officer, $incident)['incident'];
    expect($page['disruptionHours'])->toBeNull()->and($page['affectedCustomers'])->toBeNull();
    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))->assertOk();
});

it('records an optional time of occurrence that is not in the future (FR-LE-07)', function () {
    $this->travelTo(Incident::today()->setTime(10, 30));
    $today = Incident::today()->toDateString();
    $yesterday = Incident::today()->subDay()->toDateString();

    postIncident($this, ['occurred_at' => $today, 'discovered_at' => $today, 'occurred_time' => '10:31'])->assertSessionHasErrors(['occurred_time']);
    postIncident($this, ['occurred_time' => '25:00'])->assertSessionHasErrors(['occurred_time']);
    expect(Incident::count())->toBe(0);

    postIncident($this, ['occurred_at' => $yesterday, 'discovered_at' => $today, 'occurred_time' => '23:45'])->assertSessionHasNoErrors();
    $incident = Incident::sole();

    expect($incident->occurred_time)->toBe('23:45')
        ->and(incidentPage($this, $this->officer, $incident)['incident']['occurredTime'])->toBe('23:45')
        ->and(AuditLog::where('auditable_type', 'incident')->where('event', 'created')->sole()->new_values)->toHaveKey('occurred_time', '23:45')
        ->and(trans()->hasForLocale('incidents.fields.occurred_time', 'id'))->toBeTrue()
        ->and(trans()->hasForLocale('incidents.fields.occurred_time', 'en'))->toBeTrue();

    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))
        ->assertInertia(fn (Assert $page) => $page->where('values.occurred_time', '23:45'));
});

it('opens an incident without a time of occurrence (FR-LE-07)', function () {
    $incident = reportIncident($this);

    expect($incident->occurred_time)->toBeNull()
        ->and(incidentPage($this, $this->officer, $incident)['incident']['occurredTime'])->toBeNull();
    $this->actingAs($this->officer)->get(route('incidents.edit', $incident))
        ->assertInertia(fn (Assert $page) => $page->where('values.occurred_time', ''));
});
