<?php

declare(strict_types=1);

use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Notifications\Notifications\ReportReadyNotification;
use App\Domain\Notifications\Notifications\ScheduledReportNotification;
use App\Domain\Reports\Actions\GenerateReportAction;
use App\Domain\Reports\Actions\SendScheduledReportsAction;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Enums\ScheduleFrequency;
use App\Domain\Reports\Jobs\GenerateReport;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// 2027-03-22 02:00 UTC adalah Senin 22 Maret pukul 09:00 WIB.
beforeEach(function () {
    Storage::fake('reports');
    $this->travelTo(CarbonImmutable::parse('2027-03-22 02:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create();
    $this->period = RiskPeriod::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-03-31']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function reportSchedule(User $user, array $attributes = []): ReportSchedule
{
    return ReportSchedule::create([
        'user_id' => $user->id,
        'type' => ReportType::RiskRegister,
        'format' => ReportFormat::Xlsx,
        'frequency' => ScheduleFrequency::Weekly,
        'day' => 1,
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function schedulePayload(array $overrides = []): array
{
    return ['type' => 'risk_register', 'format' => 'pdf', 'frequency' => 'weekly', 'day' => 3, 'unit' => '', 'category' => '', 'is_active' => true, ...$overrides];
}

it('requests weekly schedules on their weekday and monthly ones on their date (FR-RP-07)', function () {
    Queue::fake();
    $weekly = reportSchedule($this->officer);
    reportSchedule($this->officer, ['day' => 2]);
    $monthly = reportSchedule($this->officer, ['frequency' => ScheduleFrequency::Monthly, 'day' => 22]);
    reportSchedule($this->officer, ['frequency' => ScheduleFrequency::Monthly, 'day' => 1]);

    expect(app(SendScheduledReportsAction::class)->execute())->toBe(2);

    Queue::assertPushed(GenerateReport::class, 2);
    expect(GeneratedReport::query()->pluck('schedule_id')->sort()->values()->all())->toBe([$weekly->id, $monthly->id]);
});

it('requests a schedule only once per day', function () {
    Queue::fake();
    $schedule = reportSchedule($this->officer);

    expect(app(SendScheduledReportsAction::class)->execute())->toBe(1)
        ->and(app(SendScheduledReportsAction::class)->execute())->toBe(0)
        ->and($schedule->refresh()->last_run_on?->toDateString())->toBe('2027-03-22');

    $this->travelTo(CarbonImmutable::parse('2027-03-29 02:00', 'UTC'));
    expect(app(SendScheduledReportsAction::class)->execute())->toBe(1);
});

it('skips paused schedules, inactive accounts and accounts without email', function () {
    Queue::fake();
    reportSchedule($this->officer, ['is_active' => false]);
    $inactive = userWithRole(Role::RiskOfficer, ['status' => UserStatus::Inactive]);
    reportSchedule($inactive);
    $noEmail = userWithRole(Role::RiskOfficer, ['email' => null]);
    reportSchedule($noEmail);

    expect(app(SendScheduledReportsAction::class)->execute())->toBe(0);

    Queue::assertNothingPushed();
});

it('resolves the period and the date range when the report is requested', function () {
    Queue::fake();
    reportSchedule($this->officer, ['type' => ReportType::RiskProfile, 'unit_id' => $this->unit->id]);
    reportSchedule($this->officer, ['type' => ReportType::LossEvents, 'category_id' => $this->category->id]);

    app(SendScheduledReportsAction::class)->execute();

    $profile = GeneratedReport::query()->where('type', ReportType::RiskProfile)->sole();
    $loss = GeneratedReport::query()->where('type', ReportType::LossEvents)->sole();

    expect($profile->filters['period_id'])->toBe($this->period->id)
        ->and($profile->filters['unit_id'])->toBe($this->unit->id)
        ->and($loss->filters['from'])->toBe('2027-01-01')
        ->and($loss->filters['to'])->toBe('2027-03-22')
        ->and($loss->filters['category_id'])->toBe($this->category->id);
});

it('emails a scheduled report with the file attached instead of the plain ready notice', function () {
    Notification::fake();
    $schedule = reportSchedule($this->officer);
    Queue::fake();
    app(SendScheduledReportsAction::class)->execute();
    $report = GeneratedReport::sole();

    app(GenerateReportAction::class)->execute($report);

    Notification::assertSentTo($this->officer, ScheduledReportNotification::class);
    Notification::assertNotSentTo($this->officer, ReportReadyNotification::class);
    expect($report->refresh()->schedule_id)->toBe($schedule->id);

    $mail = (new ScheduledReportNotification($report))->toMail($this->officer);
    expect($mail->rawAttachments)->toHaveCount(1)
        ->and($mail->rawAttachments[0]['name'])->toBe($report->file_name)
        ->and($mail->rawAttachments[0]['data'])->toBe(Storage::disk('reports')->get((string) $report->path));
});

it('leaves the attachment out when the file is too large', function () {
    Queue::fake();
    reportSchedule($this->officer);
    app(SendScheduledReportsAction::class)->execute();
    $report = GeneratedReport::sole();
    app(GenerateReportAction::class)->execute($report);
    config(['rms.reports.max_mail_attachment_bytes' => 1]);

    $mail = (new ScheduledReportNotification($report->refresh()))->toMail($this->officer);

    expect($mail->rawAttachments)->toBe([]);
});

it('still sends the plain ready notice for manual requests', function () {
    Notification::fake();
    $report = GeneratedReport::create(['user_id' => $this->officer->id, 'type' => ReportType::RiskRegister, 'format' => ReportFormat::Xlsx, 'filters' => ['period_id' => $this->period->id], 'status' => 'pending']);

    app(GenerateReportAction::class)->execute($report);

    Notification::assertSentTo($this->officer, ReportReadyNotification::class);
    Notification::assertNotSentTo($this->officer, ScheduledReportNotification::class);
});

it('runs from the console command', function () {
    Queue::fake();
    reportSchedule($this->officer);

    $this->artisan('rms:send-scheduled-reports')->expectsOutput('Laporan terjadwal diminta untuk 1 jadwal.')->assertSuccessful();
});

it('creates, pauses and deletes a schedule for the signed-in user', function () {
    $this->actingAs($this->officer)->post(route('reports.schedules.store'), schedulePayload(['unit' => (string) $this->unit->id]))
        ->assertRedirect()->assertSessionHasNoErrors();

    $schedule = ReportSchedule::sole();
    expect($schedule->user_id)->toBe($this->officer->id)
        ->and($schedule->day)->toBe(3)
        ->and($schedule->unit_id)->toBe($this->unit->id);

    $this->actingAs($this->officer)->put(route('reports.schedules.update', $schedule), schedulePayload(['is_active' => false, 'unit' => (string) $this->unit->id]))->assertSessionHasNoErrors();
    expect($schedule->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->officer)->delete(route('reports.schedules.destroy', $schedule))->assertRedirect();
    expect(ReportSchedule::count())->toBe(0);
});

it('validates the schedule', function (array $overrides, string $field) {
    $this->actingAs($this->officer)->post(route('reports.schedules.store'), schedulePayload($overrides))->assertSessionHasErrors($field);

    expect(ReportSchedule::count())->toBe(0);
})->with([
    'weekday above 7' => [['day' => 8], 'day'],
    'date above 28' => [['frequency' => 'monthly', 'day' => 29], 'day'],
    'day zero' => [['day' => 0], 'day'],
    'unknown type' => [['type' => 'nope'], 'type'],
    'unknown frequency' => [['frequency' => 'daily'], 'frequency'],
    'unit outside scope' => [['unit' => '99999'], 'unit'],
]);

it('refuses a unit outside the user scope', function () {
    $this->actingAs($this->officer)->post(route('reports.schedules.store'), schedulePayload(['unit' => (string) $this->otherUnit->id]))->assertSessionHasErrors('unit');
});

it('limits the number of schedules per user', function () {
    config(['rms.reports.max_schedules' => 2]);
    reportSchedule($this->officer);
    reportSchedule($this->officer);

    $this->actingAs($this->officer)->post(route('reports.schedules.store'), schedulePayload())->assertSessionHasErrors('type');
});

it('keeps schedules private to their owner', function () {
    $schedule = reportSchedule($this->officer);
    $other = userWithRole(Role::RiskOwner);

    $this->actingAs($other)->put(route('reports.schedules.update', $schedule), schedulePayload())->assertForbidden();
    $this->actingAs($other)->delete(route('reports.schedules.destroy', $schedule))->assertForbidden();
    $this->actingAs(userWithRole(Role::SuperAdmin))->post(route('reports.schedules.store'), schedulePayload())->assertForbidden();

    expect($schedule->refresh()->is_active)->toBeTrue();
});

it('lists only the own schedules on the reports page and warns about a missing email', function () {
    reportSchedule($this->officer);
    reportSchedule(userWithRole(Role::RiskOwner));

    $this->actingAs($this->officer)->get(route('reports.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('schedules', 1)
        ->where('schedules.0.typeLabel', ReportType::RiskRegister->label())
        ->where('hasEmail', true));

    $noEmail = userWithRole(Role::RiskOfficer, ['email' => null]);
    $this->actingAs($noEmail)->get(route('reports.index'))->assertInertia(fn (Assert $page) => $page->where('hasEmail', false)->has('schedules', 0));
});
