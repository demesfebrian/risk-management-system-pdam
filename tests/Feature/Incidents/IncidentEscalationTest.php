<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incidents\Actions\UpdateEscalationThresholdAction;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\Incidents\Support\EscalationThreshold;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->admin = userWithRole(Role::RiskAdmin, ['name' => 'Ani Admin']);
    $this->direksi = userWithRole(Role::Direksi, ['name' => 'Dirut']);
    $this->dewas = userWithRole(Role::DewanPengawas);
});

function escalationIncident(object $test, string $actualLoss, string $recovery = '0.00'): Incident
{
    $cents = fn (string $amount): int => (int) round(((float) $amount) * 100);

    return Incident::factory()->create([
        'org_unit_id' => $test->unit->id,
        'incident_type_id' => IncidentType::factory(),
        'risk_category_id' => RiskCategory::factory(),
        'actual_loss' => $actualLoss,
        'recovery_amount' => $recovery,
        'net_loss' => number_format(($cents($actualLoss) - $cents($recovery)) / 100, 2, '.', ''),
        'verifier_id' => $test->owner->id,
        'created_by' => $test->officer->id,
    ]);
}

function escalationTitles(object $user): array
{
    return $user->notifications()->pluck('data')->map(fn (array $data): string => $data['title'])->all();
}

it('escalates a submitted incident whose actual loss reaches the threshold (FR-LE-06)', function () {
    app(UpdateEscalationThresholdAction::class)->execute('100000000.00');
    $incident = escalationIncident($this, '100000000.00', '90000000.00');

    app(SubmitForApprovalAction::class)->execute($incident, $this->officer);

    $title = __('notifications.incident_escalated.title', ['code' => $incident->code, 'loss' => 'Rp 100.000.000']);
    expect($incident->refresh()->escalated_at)->not->toBeNull()
        ->and(escalationTitles($this->direksi))->toBe([$title])
        ->and(escalationTitles($this->admin))->toBe([$title])
        ->and(escalationTitles($this->dewas))->toBe([])
        ->and(escalationTitles($this->officer))->toBe([]);
});

it('does not escalate below the threshold, drafts, or when disabled', function () {
    $draft = escalationIncident($this, '500000000.00');
    app(SubmitForApprovalAction::class)->execute($draft, $this->officer);
    expect($draft->refresh()->escalated_at)->toBeNull();

    app(UpdateEscalationThresholdAction::class)->execute('100000000.00');
    $small = escalationIncident($this, '99999999.99');
    app(SubmitForApprovalAction::class)->execute($small, $this->officer);

    $unsubmitted = escalationIncident($this, '200000000.00');

    expect($small->refresh()->escalated_at)->toBeNull()
        ->and($unsubmitted->refresh()->escalated_at)->toBeNull()
        ->and($this->direksi->notifications()->count())->toBe(0);
});

it('escalates on resubmission when the loss is raised, and only once', function () {
    app(UpdateEscalationThresholdAction::class)->execute('100000000.00');
    $incident = escalationIncident($this, '10000000.00');

    app(SubmitForApprovalAction::class)->execute($incident, $this->officer);
    app(ReturnToMakerAction::class)->execute($incident, $this->owner, 'Kerugian belum termasuk biaya perbaikan.');
    $incident->refresh()->forceFill(['actual_loss' => '150000000.00', 'net_loss' => '150000000.00'])->save();
    app(SubmitForApprovalAction::class)->execute($incident->refresh(), $this->officer);

    expect($incident->refresh()->escalated_at)->not->toBeNull()
        ->and($this->direksi->notifications()->count())->toBe(1);

    app(ReturnToMakerAction::class)->execute($incident, $this->owner, 'Lengkapi foto.');
    app(SubmitForApprovalAction::class)->execute($incident->refresh(), $this->officer);

    expect($this->direksi->notifications()->count())->toBe(1);
});

it('skips inactive recipients', function () {
    $this->direksi->forceFill(['status' => UserStatus::Inactive])->save();
    app(UpdateEscalationThresholdAction::class)->execute('1000000.00');
    $incident = escalationIncident($this, '5000000.00');

    app(SubmitForApprovalAction::class)->execute($incident, $this->officer);

    expect($this->direksi->notifications()->count())->toBe(0)
        ->and($this->admin->notifications()->count())->toBe(1);
});

it('lets only the Risk Admin configure the threshold, with an audit trail (FR-LE-06)', function () {
    $url = route('master-data.incident-escalation.update');
    $this->actingAs($this->admin)->put($url, ['threshold' => '0'])->assertSessionHasErrors('threshold');
    $this->actingAs($this->admin)->put($url, ['threshold' => 'seratus juta'])->assertSessionHasErrors('threshold');
    $this->actingAs($this->admin)->put($url, ['threshold' => '100.000.000'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('incidents.escalation.flash.saved'));

    expect(EscalationThreshold::current())->toBe('100000000.00')
        ->and(AuditLog::where('auditable_type', 'app_setting')->count())->toBe(1);

    $this->actingAs($this->admin)->get(route('master-data.incident-escalation'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/incident-escalation')->where('threshold', '100000000'));
    $this->actingAs($this->admin)->put($url, ['threshold' => ''])
        ->assertSessionHas('status', __('incidents.escalation.flash.disabled'));

    expect(EscalationThreshold::current())->toBeNull();

    $this->actingAs($this->admin)->get(route('master-data.incident-escalation'))->assertOk();
    $this->actingAs($this->officer)->get(route('master-data.incident-escalation'))->assertForbidden();
    $this->actingAs(userWithRole(Role::Spi))->put($url, ['threshold' => '1000'])->assertForbidden();
});

it('marks and filters escalated incidents', function () {
    app(UpdateEscalationThresholdAction::class)->execute('100000000.00');
    $big = escalationIncident($this, '200000000.00');
    $small = escalationIncident($this, '1000000.00');
    app(SubmitForApprovalAction::class)->execute($big, $this->officer);
    app(SubmitForApprovalAction::class)->execute($small, $this->officer);

    $this->actingAs($this->direksi)->get(route('incidents.show', $big))
        ->assertInertia(fn (Assert $page) => $page->where('incident.escalatedOn', '20/03/2027'));

    $this->actingAs($this->direksi)->get(route('incidents.index', ['escalated' => '1']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.code', $big->code)
            ->where('incidents.data.0.escalated', true));

    expect($big->refresh()->status)->toBe(IncidentStatus::Submitted);
});
