<?php

declare(strict_types=1);

use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\ImportKriValuesAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Validation\KriImportValidator;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Notifications\Actions\SendKriValueRemindersAction;
use App\Domain\Notifications\Actions\SendTreatmentRemindersAction;
use App\Domain\Notifications\Notifications\KriBreachNotification;
use App\Domain\Notifications\Notifications\WorkflowNotification;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\GiveAcceptanceOpinionAction;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 02:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->admin = userWithRole(Role::RiskAdmin);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);

    $this->nrw = Kri::factory()->create(['code' => 'NRW', 'name' => 'Tingkat kehilangan air', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]);
});

function notifiedKri(object $test, bool $approve = true): RiskKri
{
    $riskKri = app(AssignKriAction::class)->execute($test->risk, $test->nrw, '25', '30', $test->officer);

    if ($approve) {
        app(SubmitForApprovalAction::class)->execute($riskKri, $test->officer);
        app(ApproveAction::class)->execute($riskKri, $test->owner);
    }

    return $riskKri->refresh();
}

function recordedKri(object $test, RiskKri $riskKri, string $date, string $value): void
{
    app(RecordKriValueAction::class)->execute($riskKri, CarbonImmutable::parse($date), $value, null, $test->officer);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dueTreatment(object $test, string $dueDate, array $attributes = []): RiskTreatment
{
    return RiskTreatment::factory()->create([
        'risk_id' => $test->risk->id,
        'pic_id' => $test->owner->id,
        'created_by' => $test->officer->id,
        'due_date' => $dueDate,
        'status' => TreatmentStatus::Approved,
        ...$attributes,
    ]);
}

/**
 * @return list<string>
 */
function notificationTitles(User $user): array
{
    return $user->fresh()?->notifications->pluck('data.title')->all() ?? [];
}

it('tells the risk owner a document awaits approval, in-app and by email (FR-NT-01)', function () {
    Notification::fake();

    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);

    Notification::assertSentTo($this->owner, WorkflowNotification::class, function (WorkflowNotification $notification, array $channels) {
        return $notification->outcome === 'awaiting' && $channels === ['database', 'mail'];
    });
    Notification::assertNotSentTo($this->officer, WorkflowNotification::class);
});

it('stores a readable in-app notification for the approver', function () {
    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);

    $notification = $this->owner->fresh()->notifications->sole();

    expect($notification->data['title'])->toBe('KRI risiko menunggu persetujuan Anda')
        ->and($notification->data['body'])->toBe('Rina Officer mengajukan kri risiko "DST-2027-001 · Tingkat kehilangan air" untuk Anda setujui.')
        ->and($notification->data['url'])->toBe(route('kri.show', $riskKri));
});

it('tells the maker about the decision, including the comment', function () {
    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);
    app(ReturnToMakerAction::class)->execute($riskKri, $this->owner, 'Batas Merah terlalu longgar');

    $notification = $this->officer->fresh()->notifications->sole();

    expect($notification->data['title'])->toBe('KRI risiko dikembalikan')
        ->and($notification->data['body'])->toContain('Budi Owner mengembalikan')
        ->and($notification->data['body'])->toContain('Komentar: "Batas Merah terlalu longgar"')
        ->and($this->owner->fresh()->notifications)->toHaveCount(1);
});

it('sends in-app only to users without an email and nothing to inactive users', function () {
    Notification::fake();

    $this->owner->forceFill(['email' => null])->save();
    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);

    Notification::assertSentTo($this->owner, WorkflowNotification::class, fn ($notification, array $channels) => $channels === ['database']);

    $this->owner->forceFill(['status' => UserStatus::Inactive])->save();
    app(ReturnToMakerAction::class)->execute($riskKri, $this->owner, 'Perbaiki');
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);

    Notification::assertSentToTimes($this->owner, WorkflowNotification::class, 1);
});

it('forwards an acceptance above appetite to Direksi after the risk owner approves (FR-RT-07)', function () {
    $direksi = userWithRole(Role::Direksi);
    $chair = userWithRole(Role::KetuaTimMr);
    $treatment = RiskTreatment::factory()->create([
        'risk_id' => $this->risk->id,
        'response' => TreatmentResponse::Accept,
        'action_plan' => 'Risiko diterima',
        'pic_id' => null,
        'due_date' => null,
        'created_by' => $this->officer->id,
        'status' => TreatmentStatus::Submitted,
    ]);
    $treatment->forceFill(['approval_steps' => 2])->save();

    app(ApproveAction::class)->execute($treatment, $this->owner);

    // FR-RT-08: pendapat Ketua Tim MR mendahului giliran Direksi.
    expect(notificationTitles($direksi))->toBe([])
        ->and(notificationTitles($chair))->toBe([__('notifications.acceptance_opinion.title', ['risk' => $this->risk->code])]);
    app(GiveAcceptanceOpinionAction::class)->execute($treatment->refresh(), $chair, 'Dapat dipertimbangkan.');

    expect(notificationTitles($direksi))->toBe(['Rencana mitigasi menunggu persetujuan Anda'])
        ->and(notificationTitles($this->officer))->toBe([]);

    app(ApproveAction::class)->execute($treatment->refresh(), $direksi);

    expect(notificationTitles($this->officer))->toBe(['Rencana mitigasi disetujui']);
});

it('alerts the risk owner and risk admins when the latest KRI value turns yellow or red (FR-KRI-04)', function () {
    $riskKri = notifiedKri($this);
    $this->owner->notifications()->delete();

    recordedKri($this, $riskKri, '2027-02-10', '24');
    expect(notificationTitles($this->owner))->toBe([]);

    recordedKri($this, $riskKri, '2027-02-10', '31');

    expect(notificationTitles($this->owner))->toBe(['KRI NRW pada DST-2027-001 berstatus Merah'])
        ->and(notificationTitles($this->admin))->toBe(['KRI NRW pada DST-2027-001 berstatus Merah'])
        ->and($this->admin->fresh()->notifications->sole()->data['body'])->toBe('Tingkat kehilangan air pada risiko DST-2027-001 periode Feb 2027 bernilai 31 % (Merah). Batas Kuning 25 %, batas Merah 30 %.')
        ->and(notificationTitles($this->officer))->not->toContain('KRI NRW pada DST-2027-001 berstatus Merah');
});

it('does not repeat a KRI alert for corrections that keep the status or touch older periods', function () {
    Notification::fake();
    $riskKri = notifiedKri($this);

    recordedKri($this, $riskKri, '2027-02-10', '26');
    recordedKri($this, $riskKri, '2027-02-11', '27');
    recordedKri($this, $riskKri, '2027-03-01', '20');
    recordedKri($this, $riskKri, '2027-02-12', '35');

    Notification::assertSentToTimes($this->owner, KriBreachNotification::class, 1);
});

it('sends one KRI alert per KRI for an import', function () {
    Notification::fake();
    $riskKri = notifiedKri($this);

    $result = app(KriImportValidator::class)->validate($this->officer, [
        ['row' => 2, 'values' => ['risk_code' => 'DST-2027-001', 'kri_code' => 'NRW', 'period_date' => '01/01/2027', 'value' => '31', 'note' => '']],
        ['row' => 3, 'values' => ['risk_code' => 'DST-2027-001', 'kri_code' => 'NRW', 'period_date' => '01/02/2027', 'value' => '27', 'note' => '']],
    ]);
    app(ImportKriValuesAction::class)->execute($this->officer, $result);

    Notification::assertSentToTimes($this->owner, KriBreachNotification::class, 1);
    Notification::assertSentTo($this->owner, KriBreachNotification::class, fn (KriBreachNotification $n) => $n->kriValue->period_start->toDateString() === '2027-02-01');
    expect($riskKri->values()->count())->toBe(2);
});

it('reminds the PIC and maker at H-14, H-7, H-1 and when overdue, once per stage (FR-RT-05)', function () {
    $treatment = dueTreatment($this, '2027-04-03');
    $reminders = app(SendTreatmentRemindersAction::class);

    $remind = fn (string $date): int => $reminders->execute(CarbonImmutable::parse($date));

    expect($remind('2027-03-19'))->toBe(0)
        ->and($remind('2027-03-20'))->toBe(2)
        ->and($remind('2027-03-20'))->toBe(0)
        ->and($remind('2027-03-27'))->toBe(2)
        ->and($remind('2027-04-02'))->toBe(2)
        ->and($remind('2027-04-03'))->toBe(0)
        ->and($remind('2027-04-04'))->toBe(2)
        ->and($remind('2027-04-10'))->toBe(0)
        ->and($remind('2027-04-11'))->toBe(2);

    expect(notificationTitles($this->owner))->toEqualCanonicalizing([
        'Rencana mitigasi DST-2027-001 jatuh tempo 14 hari lagi',
        'Rencana mitigasi DST-2027-001 jatuh tempo 7 hari lagi',
        'Rencana mitigasi DST-2027-001 jatuh tempo besok',
        'Rencana mitigasi DST-2027-001 melewati tenggat',
        'Rencana mitigasi DST-2027-001 melewati tenggat',
    ]);

    // Perpanjangan tenggat memulai ulang rangkaian pengingat.
    $treatment->forceFill(['due_date' => '2027-04-20'])->save();
    expect($remind('2027-04-12'))->toBe(2);
});

it('skips completed, unapproved and acceptance treatments when reminding', function () {
    dueTreatment($this, '2027-03-25', ['completed_at' => '2027-03-18', 'progress' => 100]);
    dueTreatment($this, '2027-03-25', ['status' => TreatmentStatus::Submitted]);
    dueTreatment($this, '2027-03-25', ['response' => TreatmentResponse::Accept]);

    expect(app(SendTreatmentRemindersAction::class)->execute(CarbonImmutable::parse('2027-03-20')))->toBe(0);
});

it('reminds unit makers once when a finished KRI period has no value after 5 days (FR-KRI-06)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-15 02:00', 'UTC'));
    $riskKri = notifiedKri($this);
    $this->travelTo(CarbonImmutable::parse('2027-03-20 02:00', 'UTC'));

    $reminders = app(SendKriValueRemindersAction::class);

    expect($reminders->execute(CarbonImmutable::parse('2027-02-04')))->toBe(0)
        ->and($reminders->execute(CarbonImmutable::parse('2027-02-05')))->toBe(1)
        ->and($reminders->execute(CarbonImmutable::parse('2027-02-06')))->toBe(0)
        ->and(notificationTitles($this->officer))->toContain('Nilai KRI NRW pada DST-2027-001 belum dicatat');

    recordedKri($this, $riskKri, '2027-02-10', '20');
    expect($reminders->execute(CarbonImmutable::parse('2027-03-06')))->toBe(0);
});

it('does not ask for KRI periods that ended before the KRI was assigned, nor for daily KRIs', function () {
    notifiedKri($this);
    $daily = Kri::factory()->create(['code' => 'TEKN', 'frequency' => KriFrequency::Daily, 'direction' => KriDirection::LowerWorse]);
    $dailyKri = app(AssignKriAction::class)->execute($this->risk, $daily, null, null, $this->officer);
    app(SubmitForApprovalAction::class)->execute($dailyKri, $this->officer);
    app(ApproveAction::class)->execute($dailyKri, $this->owner);

    expect(app(SendKriValueRemindersAction::class)->execute(CarbonImmutable::parse('2027-03-25')))->toBe(0);
});

it('runs the daily reminder command and schedules it', function () {
    dueTreatment($this, '2027-03-21');

    $this->artisan('rms:send-reminders')->assertSuccessful();

    expect(notificationTitles($this->owner))->toBe(['Rencana mitigasi DST-2027-001 jatuh tempo besok']);

    $this->artisan('schedule:list')->expectsOutputToContain('rms:send-reminders')->assertSuccessful();
});

it('lists only the user own notifications and opens them as read', function () {
    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);
    $notification = $this->owner->fresh()->notifications->sole();

    $this->actingAs($this->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('notifications.unread', 1));

    $this->actingAs($this->officer)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->component('notifications/index')->has('items.data', 0));
    $this->actingAs($this->officer)->post(route('notifications.open', $notification->id))->assertNotFound();
    $this->actingAs($this->officer)->post(route('notifications.read', $notification->id))->assertNotFound();

    $this->actingAs($this->owner)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.title', 'KRI risiko menunggu persetujuan Anda')
            ->where('items.data.0.unread', true)
            ->has('notifications.recent', 1));

    $this->actingAs($this->owner)->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('kri.show', $riskKri));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('shares the latest notifications for the bell with in-app links and read endpoints', function () {
    $riskKri = notifiedKri($this, approve: false);
    app(SubmitForApprovalAction::class)->execute($riskKri, $this->officer);
    $notification = $this->owner->fresh()->notifications->sole();
    $notification->forceFill(['data' => [...$notification->data, 'url' => 'https://contoh.invalid/phishing']])->save();

    $this->actingAs($this->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications.recent', 1)
            ->where('notifications.recent.0.id', $notification->id)
            ->where('notifications.recent.0.title', 'KRI risiko menunggu persetujuan Anda')
            ->where('notifications.recent.0.readAt', null)
            ->where('notifications.recent.0.href', route('notifications.index'))
            ->where('notifications.recent.0.readUrl', route('notifications.read', $notification->id))
            ->where('notifications.readAllUrl', route('notifications.read-all')));

    $this->actingAs($this->officer)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('notifications.recent', 0));
});

it('does not follow notification links outside the application', function () {
    $notification = $this->owner->notifications()->create([
        'id' => (string) \Illuminate\Support\Str::uuid(),
        'type' => 'test',
        'data' => ['title' => 'Uji', 'body' => 'Uji', 'url' => 'https://contoh.invalid/phishing'],
    ]);

    $this->actingAs($this->owner)->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks every notification as read at once', function () {
    $riskKri = notifiedKri($this);
    recordedKri($this, $riskKri, '2027-02-10', '31');
    expect($this->owner->unreadNotifications()->count())->toBe(2);

    $this->actingAs($this->owner)->post(route('notifications.read-all'))->assertRedirect();

    expect($this->owner->unreadNotifications()->count())->toBe(0);
    $this->actingAs($this->owner)->get(route('notifications.index', ['filter' => 'unread']))
        ->assertInertia(fn (Assert $page) => $page->where('filter', 'unread')->where('unread', 0)->has('items.data', 0));
});
