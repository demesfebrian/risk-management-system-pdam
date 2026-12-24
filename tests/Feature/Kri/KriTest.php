<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RequestRevisionAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Database\Seeders\Pdam\KriLibrarySeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->admin = userWithRole(Role::RiskAdmin);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);

    $this->nrw = Kri::factory()->create([
        'code' => 'NRW',
        'name' => 'Tingkat kehilangan air (NRW)',
        'unit' => '%',
        'frequency' => KriFrequency::Monthly,
        'direction' => KriDirection::HigherWorse,
    ]);
});

function assignKri(object $test, ?Kri $kri = null, ?string $yellow = '25', ?string $red = '30'): RiskKri
{
    return app(AssignKriAction::class)->execute($test->risk, $kri ?? $test->nrw, $yellow, $red, $test->officer);
}

function approvedKri(object $test, ?Kri $kri = null, ?string $yellow = '25', ?string $red = '30'): RiskKri
{
    $riskKri = assignKri($test, $kri, $yellow, $red);
    app(SubmitForApprovalAction::class)->execute($riskKri, $test->officer);
    app(ApproveAction::class)->execute($riskKri, $test->owner);

    return $riskKri->refresh();
}

function recordKri(object $test, RiskKri $riskKri, string $date, string $value): KriValue
{
    return app(RecordKriValueAction::class)->execute($riskKri, CarbonImmutable::parse($date), $value, null, $test->officer);
}

it('derives the colour from the thresholds and direction (FR-KRI-02)', function (KriDirection $direction, float $value, KriStatus $expected) {
    $thresholds = $direction === KriDirection::HigherWorse ? [25.0, 30.0] : [95.0, 90.0];

    expect(KriStatus::evaluate($value, $thresholds[0], $thresholds[1], $direction))->toBe($expected);
})->with([
    'higher, below yellow' => [KriDirection::HigherWorse, 24.99, KriStatus::Green],
    'higher, at yellow' => [KriDirection::HigherWorse, 25.0, KriStatus::Yellow],
    'higher, at red' => [KriDirection::HigherWorse, 30.0, KriStatus::Red],
    'lower, above yellow' => [KriDirection::LowerWorse, 95.5, KriStatus::Green],
    'lower, at yellow' => [KriDirection::LowerWorse, 95.0, KriStatus::Yellow],
    'lower, at red' => [KriDirection::LowerWorse, 90.0, KriStatus::Red],
]);

it('reports no thresholds instead of green when they are not set', function () {
    expect(KriStatus::evaluate(99.0, null, null, KriDirection::HigherWorse))->toBe(KriStatus::NoThreshold);
});

it('normalises any date to the start of its period', function () {
    $date = CarbonImmutable::parse('2027-08-17');

    expect(KriFrequency::Daily->periodStart($date)->toDateString())->toBe('2027-08-17')
        ->and(KriFrequency::Monthly->periodStart($date)->toDateString())->toBe('2027-08-01')
        ->and(KriFrequency::Quarterly->periodStart($date)->toDateString())->toBe('2027-07-01')
        ->and(KriFrequency::Annual->periodStart($date)->toDateString())->toBe('2027-01-01');
});

it('seeds the nine default PDAM KRIs once (BRD 7.11)', function () {
    $this->seed(KriLibrarySeeder::class);
    $this->seed(KriLibrarySeeder::class);

    expect(Kri::count())->toBe(9)
        ->and(Kri::where('code', 'TEKN')->sole()->frequency)->toBe(KriFrequency::Daily)
        ->and(Kri::where('code', 'KUAL')->sole()->direction)->toBe(KriDirection::LowerWorse);
});

it('lets the Risk Admin manage the KRI library (FR-KRI-01)', function () {
    $this->actingAs($this->admin)->post(route('master-data.kri.store'), [
        'code' => 'sla',
        'name' => 'Pengaduan selesai sesuai SLA',
        'unit' => '%',
        'frequency' => 'monthly',
        'direction' => 'lower_worse',
        'is_active' => true,
    ])->assertSessionHasNoErrors()->assertSessionHas('status', __('kri.library.flash.created'));

    expect(Kri::where('code', 'SLA')->sole()->direction)->toBe(KriDirection::LowerWorse);

    $this->actingAs($this->admin)->get(route('master-data.kri'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/kri')->where('kris', fn ($kris) => collect($kris)->contains('name', 'Pengaduan selesai sesuai SLA')));
    $this->actingAs($this->officer)->get(route('master-data.kri'))->assertForbidden();
});

it('protects library KRIs that are already used', function () {
    assignKri($this);

    $this->actingAs($this->admin)
        ->delete(route('master-data.kri.destroy', $this->nrw))
        ->assertSessionHas('error', __('kri.library.in_use', ['name' => $this->nrw->name]));

    $this->actingAs($this->admin)->put(route('master-data.kri.update', $this->nrw), [
        'code' => $this->nrw->code,
        'name' => $this->nrw->name,
        'unit' => $this->nrw->unit,
        'frequency' => $this->nrw->frequency->value,
        'direction' => 'lower_worse',
        'is_active' => true,
    ])->assertSessionHasErrors(['direction' => __('kri.library.direction_locked')]);

    expect($this->nrw->fresh()->direction)->toBe(KriDirection::HigherWorse);
});

it('assigns a KRI with validated thresholds from the form', function () {
    $inactive = Kri::factory()->create(['name' => 'KRI nonaktif', 'is_active' => false]);

    $this->actingAs($this->officer)->get(route('risks.kri.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->component('kri/form')
            ->where('kris', fn ($kris) => collect($kris)->pluck('label')->contains(fn (string $label) => str_contains($label, 'Tingkat kehilangan air (NRW)'))
                && ! collect($kris)->pluck('label')->contains(fn (string $label) => str_contains($label, 'KRI nonaktif'))));

    $store = fn (array $thresholds) => $this->actingAs($this->officer)->post(route('risks.kri.store', $this->risk), ['kri_id' => (string) $this->nrw->id, ...$thresholds]);

    $store(['yellow_threshold' => '30', 'red_threshold' => '25'])->assertSessionHasErrors(['red_threshold' => __('kri.errors.threshold_order.higher_worse')]);
    $store(['yellow_threshold' => '30', 'red_threshold' => ''])->assertSessionHasErrors(['red_threshold' => __('kri.errors.thresholds_pair')]);
    $response = $store(['yellow_threshold' => '25,5', 'red_threshold' => '30'])->assertSessionHasNoErrors();

    $riskKri = RiskKri::sole();
    $response->assertRedirect(route('kri.show', $riskKri));

    expect($riskKri->status)->toBe(RiskKriStatus::Draft)
        ->and($riskKri->yellow_threshold)->toBe('25.5000')
        ->and($riskKri->red_threshold)->toBe('30.0000')
        ->and(fn () => assignKri($this))->toThrow(LogicException::class)
        ->and(fn () => assignKri($this, $inactive))->toThrow(LogicException::class);
});

it('lets only the unit Risk Officer assign KRIs to an open risk', function () {
    $this->actingAs($this->officer)->get(route('risks.kri.create', $this->risk))->assertOk();

    foreach ([Role::RiskOwner, Role::RiskAdmin, Role::Spi, Role::Direksi] as $role) {
        $user = userWithRole($role);
        $user->orgUnits()->attach($this->unit);
        $this->actingAs($user)->get(route('risks.kri.create', $this->risk))->assertForbidden();
    }

    $this->risk->forceFill(['status' => RiskStatus::Rejected])->save();
    expect($this->officer->can('create', [RiskKri::class, $this->risk]))->toBeFalse();
});

it('records values only after the Risk Owner approves the thresholds (FR-KRI-02, FR-KRI-03)', function () {
    $riskKri = assignKri($this);

    expect($this->officer->can('recordValue', $riskKri))->toBeFalse()
        ->and(fn () => recordKri($this, $riskKri, '2027-03-01', '20'))->toThrow(LogicException::class);

    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);
    expect($this->officer->can('update', $riskKri->fresh()))->toBeFalse();

    app(ApproveAction::class)->execute($riskKri, $this->owner);
    $value = recordKri($this, $riskKri->fresh(), '2027-03-15', '27.5');

    expect($value->period_start->toDateString())->toBe('2027-03-01')
        ->and($value->status)->toBe(KriStatus::Yellow)
        ->and($value->value)->toBe('27.5000');
});

it('corrects the value of a period instead of adding a second one', function () {
    $riskKri = approvedKri($this);
    recordKri($this, $riskKri, '2027-02-03', '22');
    $corrected = recordKri($this, $riskKri, '2027-02-27', '31');

    expect(KriValue::count())->toBe(1)
        ->and($corrected->status)->toBe(KriStatus::Red);

    $audit = AuditLog::query()->where('auditable_type', 'kri_value')->where('event', 'updated')->sole();
    expect($audit->old_values['value'])->toBe('22.0000')
        ->and($audit->new_values['value'])->toBe('31.0000');
});

it('rejects values for periods that have not started', function () {
    $riskKri = approvedKri($this);

    expect(fn () => recordKri($this, $riskKri, '2027-04-01', '20'))->toThrow(InvalidArgumentException::class);
    expect(recordKri($this, $riskKri, '2027-03-31', '20')->period_start->toDateString())->toBe('2027-03-01');
});

it('stores no-threshold status when the approved KRI has no thresholds', function () {
    $riskKri = approvedKri($this, yellow: null, red: null);

    expect(recordKri($this, $riskKri, '2027-03-01', '45')->status)->toBe(KriStatus::NoThreshold);
});

it('stops recording while thresholds are under revision (BR-04)', function () {
    $riskKri = approvedKri($this);
    app(RequestRevisionAction::class)->execute($riskKri, $this->officer, 'Target bisnis berubah.');

    expect($riskKri->fresh()->status)->toBe(RiskKriStatus::Draft)
        ->and($this->officer->can('recordValue', $riskKri->fresh()))->toBeFalse()
        ->and($this->officer->can('update', $riskKri->fresh()))->toBeTrue()
        ->and($this->officer->can('delete', $riskKri->fresh()))->toBeFalse();
});

it('records and corrects values from the KRI page and shows the trend', function () {
    $riskKri = approvedKri($this);

    $this->actingAs($this->officer)->get(route('kri.show', $riskKri))
        ->assertInertia(fn (Assert $page) => $page
            ->component('kri/show')
            ->where('chart.points', [])
            ->where('can.recordValue', true));

    $record = fn (array $data) => $this->actingAs($this->officer)->post(route('kri.values.store', $riskKri), $data);
    $period = KriFrequency::Monthly->periodLabel(CarbonImmutable::parse('2027-02-01'));

    $record(['period_date' => '2027-02-10', 'value' => '24,5'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('kri.flash.value_recorded', ['period' => $period, 'status' => __('kri.statuses.green')]));

    $record(['period_date' => '2027-05-01', 'value' => '20'])->assertSessionHasErrors(['period_date' => __('kri.errors.future_period')]);

    $this->actingAs($this->officer)->get(route('kri.show', $riskKri))
        ->assertInertia(fn (Assert $page) => $page
            ->where('chart.points.0.value', 24.5)
            ->where('chart.yellow', 25)
            ->where('values.0.valueInput', '24.5')
            ->where('values.0.periodDate', '2027-02-01'));

    $record(['period_date' => '2027-02-01', 'value' => '32'])
        ->assertSessionHas('status', __('kri.flash.value_corrected', ['period' => $period, 'status' => __('kri.statuses.red')]));

    expect(KriValue::sole()->status)->toBe(KriStatus::Red);

    $this->actingAs($this->owner)->get(route('kri.show', $riskKri))
        ->assertInertia(fn (Assert $page) => $page->where('can.recordValue', false));
    $this->actingAs($this->owner)->post(route('kri.values.store', $riskKri), ['period_date' => '2027-02-01', 'value' => '10'])->assertForbidden();
});

it('shows KRIs on the risk page, the list and the approver inbox', function () {
    $riskKri = assignKri($this);

    $this->actingAs($this->officer)->get(route('risks.show', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kris.0.name', 'Tingkat kehilangan air (NRW)')
            ->where('can.assignKri', true));

    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);

    expect(inboxRows($this, $this->owner))->sequence(fn ($row) => $row->toMatchArray([
        'title' => 'DST-2027-001 · Tingkat kehilangan air (NRW)',
        'type' => __('workflow.inbox.types.risk_kri'),
    ]));
});

it('filters the KRI list by unit scope and latest status', function () {
    $red = approvedKri($this);
    recordKri($this, $red, '2027-02-01', '35');

    $otherKri = Kri::factory()->create(['name' => 'Kontinuitas pengaliran', 'direction' => KriDirection::LowerWorse]);
    $green = approvedKri($this, $otherKri, '20', '16');
    recordKri($this, $green, '2027-02-01', '16');
    recordKri($this, $green, '2027-03-01', '23');

    $otherUnit = OrgUnit::factory()->create();
    $otherRisk = Risk::factory()->create(['org_unit_id' => $otherUnit->id]);
    $hidden = Kri::factory()->create(['name' => 'KRI unit lain']);
    RiskKri::query()->forceCreate(['risk_id' => $otherRisk->id, 'kri_id' => $hidden->id, 'status' => RiskKriStatus::Draft, 'created_by' => $this->admin->id]);

    $this->actingAs($this->officer)->get(route('kri.index'))->assertOk();

    $names = function (User $user, array $query = []): array {
        $names = [];
        $this->actingAs($user)->get(route('kri.index', $query))
            ->assertInertia(function (Assert $page) use (&$names) {
                $names = array_column($page->toArray()['props']['kris']['data'], 'name');
            });

        return $names;
    };

    expect($names($this->officer))->toContain('Tingkat kehilangan air (NRW)', 'Kontinuitas pengaliran')->not->toContain('KRI unit lain')
        ->and($names($this->officer, ['signal' => 'red']))->toBe(['Tingkat kehilangan air (NRW)'])
        ->and($names($this->officer, ['signal' => 'green']))->toBe(['Kontinuitas pengaliran'])
        ->and($names(userWithRole(Role::Spi)))->toContain('KRI unit lain');
});

it('removes draft KRIs when a draft risk is deleted', function () {
    assignKri($this);

    app(DeleteRiskAction::class)->execute($this->risk);

    expect(RiskKri::count())->toBe(0)->and(Risk::count())->toBe(0);
});

it('names the person responsible and falls back to the Risk Owner (Formulir D.6)', function () {
    $collector = userWithRole(Role::RiskOfficer, ['name' => 'Sari Pengumpul']);
    $collector->orgUnits()->attach($this->unit);
    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    $payload = ['yellow_threshold' => '25', 'red_threshold' => '30'];

    $this->actingAs($this->officer)->get(route('risks.kri.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page->where('owner', 'Budi Owner')->where('values.responsible_id', '')->has('responsibles', 3));
    $this->actingAs($this->officer)->post(route('risks.kri.store', $this->risk), [...$payload, 'kri_id' => (string) $this->nrw->id, 'responsible_id' => (string) $outsider->id])
        ->assertSessionHasErrors('responsible_id');
    $this->actingAs($this->officer)->post(route('risks.kri.store', $this->risk), [...$payload, 'kri_id' => (string) $this->nrw->id, 'responsible_id' => ''])->assertSessionHasNoErrors();

    $riskKri = RiskKri::sole();
    $shown = fn (string $name, bool $isOwner) => $this->actingAs($this->officer)->get(route('kri.show', $riskKri))
        ->assertInertia(fn (Assert $page) => $page->where('riskKri.responsible', $name)->where('riskKri.responsibleIsOwner', $isOwner));
    expect($riskKri->responsible_id)->toBeNull();
    $shown('Budi Owner', true);

    $this->actingAs($this->officer)->put(route('kri.update', $riskKri), [...$payload, 'responsible_id' => (string) $collector->id])->assertSessionHasNoErrors();
    $shown('Sari Pengumpul', false);

    $log = AuditLog::where('auditable_type', 'risk_kri')->where('event', 'updated')->sole();
    expect($log->old_values['responsible_id'])->toBeNull()
        ->and($log->new_values['responsible_id'])->toBe($collector->id);
});

it('keeps the person responsible of an approved KRI until it is revised (BR-04)', function () {
    $riskKri = approvedKri($this);

    $this->actingAs($this->officer)->put(route('kri.update', $riskKri), ['yellow_threshold' => '25', 'red_threshold' => '30', 'responsible_id' => (string) $this->officer->id])->assertForbidden();
    expect($riskKri->fresh()->responsible_id)->toBeNull();
});

it('accepts a value on the first local day of the period but not the day before (FR-KRI-03)', function () {
    $riskKri = approvedKri($this);
    $record = fn (string $date) => $this->actingAs($this->officer)->post(route('kri.values.store', $riskKri), ['period_date' => $date, 'value' => '20']);

    // 31 Maret 23:59 WIB, lalu 1 April 00:01 WIB; keduanya masih 31 Maret menurut UTC.
    $this->travelTo(CarbonImmutable::parse('2027-03-31 16:59', 'UTC'));
    $record('2027-04-01')->assertSessionHasErrors(['period_date' => __('kri.errors.future_period')]);

    $this->travelTo(CarbonImmutable::parse('2027-03-31 17:01', 'UTC'));
    $record('2027-04-01')->assertSessionHasNoErrors();
    expect(KriValue::sole()->period_start->toDateString())->toBe('2027-04-01');
});
