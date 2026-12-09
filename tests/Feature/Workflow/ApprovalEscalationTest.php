<?php

declare(strict_types=1);

use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Notifications\Actions\EscalateStaleApprovalsAction;
use App\Domain\Notifications\Notifications\WorkflowEscalationNotification;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Actions\UpdateEscalationDaysAction;
use App\Domain\Workflow\Support\EscalationSettings;
use App\Domain\Workflow\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

// 2027-03-15 adalah hari Senin.
beforeEach(function () {
    $this->division = OrgUnit::factory()->create(['code' => 'DIV', 'name' => 'Divisi Teknik']);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi', 'parent_id' => $this->division->id]);
    $category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->parentOwner = userWithRole(Role::RiskOwner, ['name' => 'Sari Kepala Divisi']);
    $this->parentOwner->orgUnits()->attach($this->division);
    $this->admin = userWithRole(Role::RiskAdmin);

    $risk = Risk::factory()->create([
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
    $kri = Kri::factory()->create(['code' => 'NRW', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]);
    $this->riskKri = app(AssignKriAction::class)->execute($risk, $kri, '25', '30', $this->officer);
});

function submitAt(object $test, string $when): void
{
    $test->travelTo(CarbonImmutable::parse($when, 'UTC'));
    app(SubmitForApprovalAction::class)->execute($test->riskKri, $test->officer);
}

function escalateAt(object $test, string $when): int
{
    $test->travelTo(CarbonImmutable::parse($when, 'UTC'));

    return app(EscalateStaleApprovalsAction::class)->execute();
}

it('counts only weekdays after the starting day', function (string $since, string $until, int $expected) {
    expect(WorkingDays::elapsed(CarbonImmutable::parse($since, 'UTC'), CarbonImmutable::parse($until, 'UTC')))->toBe($expected);
})->with([
    'same day' => ['2027-03-15 05:00', '2027-03-15 09:00', 0],
    'Monday to Thursday' => ['2027-03-15 05:00', '2027-03-18 05:00', 3],
    'Friday to Monday skips the weekend' => ['2027-03-19 05:00', '2027-03-22 05:00', 1],
    'Friday to next Friday' => ['2027-03-19 05:00', '2027-03-26 05:00', 5],
    'Saturday to Sunday' => ['2027-03-20 05:00', '2027-03-21 05:00', 0],
    'uses the display timezone, not UTC' => ['2027-03-15 18:00', '2027-03-16 05:00', 0],
]);

it('reads the working day limit from the setting with a config fallback (FR-WF-05)', function () {
    expect(EscalationSettings::days())->toBe(3);

    app(UpdateEscalationDaysAction::class)->execute(5);
    expect(EscalationSettings::days())->toBe(5);

    app(UpdateEscalationDaysAction::class)->execute(0);
    expect(EscalationSettings::days())->toBe(0);
});

it('rejects a limit outside the allowed range', function () {
    app(UpdateEscalationDaysAction::class)->execute(EscalationSettings::MAX_DAYS + 1);
})->throws(InvalidArgumentException::class);

it('does not escalate before the limit', function () {
    Notification::fake();
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-03-17 05:00'))->toBe(0);

    Notification::assertNotSentTo([$this->owner, $this->parentOwner, $this->admin], WorkflowEscalationNotification::class);
});

it('escalates to the approver and the parent unit owner after three working days (FR-WF-05)', function () {
    Notification::fake();
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-03-18 05:00'))->toBe(2);

    Notification::assertSentTo($this->owner, WorkflowEscalationNotification::class, fn (WorkflowEscalationNotification $n) => $n->days === 3 && $n->approverNames === 'Budi Owner' && $n->unitName === 'Bagian Distribusi');
    Notification::assertSentTo($this->parentOwner, WorkflowEscalationNotification::class);
    Notification::assertNotSentTo($this->admin, WorkflowEscalationNotification::class);
    Notification::assertNotSentTo($this->officer, WorkflowEscalationNotification::class);
});

it('escalates a given document only once per submission', function () {
    Notification::fake();
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-03-18 05:00'))->toBe(2)
        ->and(escalateAt($this, '2027-03-19 05:00'))->toBe(0)
        ->and(escalateAt($this, '2027-03-22 05:00'))->toBe(0);

    Notification::assertSentTimes(WorkflowEscalationNotification::class, 2);
});

it('does not count the weekend as waiting time', function () {
    Notification::fake();
    submitAt($this, '2027-03-19 05:00');

    expect(escalateAt($this, '2027-03-23 05:00'))->toBe(0)
        ->and(escalateAt($this, '2027-03-24 05:00'))->toBe(2);
});

it('starts a new escalation when the item is returned and submitted again', function () {
    Notification::fake();
    submitAt($this, '2027-03-15 05:00');
    expect(escalateAt($this, '2027-03-18 05:00'))->toBe(2);

    $this->travelTo(CarbonImmutable::parse('2027-03-19 05:00', 'UTC'));
    app(ReturnToMakerAction::class)->execute($this->riskKri->refresh(), $this->owner, 'Lengkapi data');
    submitAt($this, '2027-03-22 05:00');

    expect(escalateAt($this, '2027-03-23 05:00'))->toBe(0)
        ->and(escalateAt($this, '2027-03-25 05:00'))->toBe(2);
});

it('forwards to Risk Admin when no parent unit has an owner', function () {
    Notification::fake();
    $this->parentOwner->orgUnits()->detach();
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-03-18 05:00'))->toBe(2);

    Notification::assertSentTo($this->admin, WorkflowEscalationNotification::class);
    Notification::assertNotSentTo($this->parentOwner, WorkflowEscalationNotification::class);
});

it('does nothing when escalation is switched off', function () {
    Notification::fake();
    app(UpdateEscalationDaysAction::class)->execute(0);
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-04-30 05:00'))->toBe(0);
});

it('follows the configured limit', function () {
    Notification::fake();
    app(UpdateEscalationDaysAction::class)->execute(1);
    submitAt($this, '2027-03-15 05:00');

    expect(escalateAt($this, '2027-03-16 05:00'))->toBe(2);
});

it('ignores items that are not waiting for a decision', function () {
    Notification::fake();

    expect(escalateAt($this, '2027-04-30 05:00'))->toBe(0);
    expect(RiskKri::query()->count())->toBe(1);
});

it('stores a readable in-app escalation notice', function () {
    submitAt($this, '2027-03-15 05:00');
    escalateAt($this, '2027-03-18 05:00');

    $data = $this->parentOwner->fresh()->notifications->sole()->data;

    expect($data['kind'])->toBe('workflow.escalated')
        ->and($data['title'])->toBe('KRI risiko menunggu lebih dari 3 hari kerja')
        ->and($data['body'])->toContain('Bagian Distribusi')->toContain('Budi Owner')
        ->and($data['url'])->toBe(route('kri.show', $this->riskKri));
});

it('runs from the reminder command', function () {
    Notification::fake();
    submitAt($this, '2027-03-15 05:00');
    $this->travelTo(CarbonImmutable::parse('2027-03-18 05:00', 'UTC'));

    $this->artisan('rms:send-reminders')->expectsOutput('Eskalasi approval terkirim ke 2 penerima.')->assertSuccessful();
});
