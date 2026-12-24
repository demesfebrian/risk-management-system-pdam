<?php

declare(strict_types=1);

use App\Domain\Attachments\Actions\StoreAttachmentAction;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateExtensionAction;
use App\Domain\Treatments\Actions\CreateProgressUpdateAction;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RejectAction;
use App\Domain\Workflow\Actions\RequestRevisionAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('attachments');
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 10]);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->pic = User::factory()->create(['name' => 'Agus Teknik']);
    $this->pic->orgUnits()->attach($this->unit);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
});

function treatmentData(object $test, array $overrides = []): TreatmentData
{
    return new TreatmentData(
        response: $overrides['response'] ?? TreatmentResponse::Reduce,
        actionPlan: $overrides['actionPlan'] ?? 'Penggantian pipa distribusi zona 3',
        picId: array_key_exists('picId', $overrides) ? $overrides['picId'] : $test->pic->id,
        startDate: CarbonImmutable::parse($overrides['start'] ?? '2027-03-01'),
        dueDate: CarbonImmutable::parse($overrides['due'] ?? '2027-06-30'),
        budget: '150000000.00',
        expectedOutput: 'Pipa zona 3 terganti',
    );
}

function createTreatment(object $test, array $overrides = []): RiskTreatment
{
    return app(CreateTreatmentAction::class)->execute($test->risk, treatmentData($test, $overrides), $test->officer);
}

function approvedTreatment(object $test, array $overrides = []): RiskTreatment
{
    $treatment = createTreatment($test, $overrides);
    app(SubmitForApprovalAction::class)->execute($treatment, $test->officer);
    app(ApproveAction::class)->execute($treatment, $test->owner);

    return $treatment->refresh();
}

function evidencePdf(string $name = 'bukti.pdf'): UploadedFile
{
    $header = "%PDF-1.4\n";

    return UploadedFile::fake()->createWithContent($name, $header.str_repeat('0', 10 * 1024 - strlen($header)));
}

/**
 * @param  array<string, string>  $query
 * @return list<string>
 */
function treatmentPlans(object $test, User $user, array $query = []): array
{
    $plans = [];
    $test->actingAs($user)->get(route('treatments.index', $query))
        ->assertInertia(function (Assert $page) use (&$plans) {
            $plans = array_column($page->toArray()['props']['treatments']['data'], 'actionPlan');
        });

    return $plans;
}

function workflowAction(object $test, User $user, string $type, int $id, string $action): \Illuminate\Testing\TestResponse
{
    return $test->actingAs($user)->post(route('workflow.transition', ['type' => $type, 'id' => $id, 'action' => $action]));
}

function progressWithEvidence(object $test, RiskTreatment $treatment, int $progress): TreatmentProgressUpdate
{
    $update = app(CreateProgressUpdateAction::class)->execute($treatment, $progress, 'Pekerjaan berjalan', $test->officer);
    app(StoreAttachmentAction::class)->execute($update, evidencePdf(), $test->officer);

    return $update;
}

it('creates a treatment plan as Draft from the form (FR-RT-01, FR-RT-02)', function () {
    $this->actingAs($this->officer)->get(route('risks.treatments.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->component('treatments/form')
            ->where('options.pics.0.label', 'Agus Teknik')
            ->where('values.start_date', '2027-03-01'));

    $response = $this->actingAs($this->officer)->post(route('risks.treatments.store', $this->risk), [
        'response' => 'reduce',
        'action_plan' => 'Penggantian pipa distribusi zona 3',
        'pic_id' => (string) $this->pic->id,
        'start_date' => '2027-03-01',
        'due_date' => '2027-06-30',
        'budget' => '150000000',
        'expected_output' => 'Pipa zona 3 terganti',
    ])->assertSessionHasNoErrors();

    $treatment = RiskTreatment::sole();
    $response->assertRedirect(route('treatments.show', $treatment));

    expect($treatment->status)->toBe(TreatmentStatus::Draft)
        ->and($treatment->response)->toBe(TreatmentResponse::Reduce)
        ->and($treatment->pic_id)->toBe($this->pic->id)
        ->and($treatment->due_date->toDateString())->toBe('2027-06-30')
        ->and($treatment->budget)->toBe('150000000.00')
        ->and($treatment->progress)->toBe(0)
        ->and($treatment->created_by)->toBe($this->officer->id);
});

it('requires a PIC with an active account in the risk unit', function () {
    $outsider = User::factory()->create();
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());

    $this->actingAs($this->officer)->post(route('risks.treatments.store', $this->risk), [
        'response' => 'reduce',
        'action_plan' => 'Rencana',
        'pic_id' => (string) $outsider->id,
        'start_date' => '2027-03-01',
        'due_date' => '2027-02-01',
        'expected_output' => 'Output',
    ])->assertSessionHasErrors(['pic_id', 'due_date' => __('treatments.errors.start_before_due')]);

    expect(fn () => createTreatment($this, ['picId' => $outsider->id]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => createTreatment($this, ['picId' => null]))->toThrow(InvalidArgumentException::class)
        ->and(RiskTreatment::count())->toBe(0);
});

it('lets only the unit Risk Officer add a treatment plan', function () {
    $this->actingAs($this->officer)->get(route('risks.treatments.create', $this->risk))->assertOk();

    foreach ([Role::RiskOwner, Role::RiskAdmin, Role::Spi, Role::Direksi] as $role) {
        $user = userWithRole($role);
        $user->orgUnits()->attach($this->unit);
        $this->actingAs($user)->get(route('risks.treatments.create', $this->risk))->assertForbidden();
    }
});

it('does not add treatment plans to a rejected or closed risk', function (RiskStatus $status) {
    $this->risk->forceFill(['status' => $status])->save();

    expect($this->officer->can('create', [RiskTreatment::class, $this->risk]))->toBeFalse()
        ->and(fn () => createTreatment($this))->toThrow(LogicException::class);
})->with([RiskStatus::Rejected, RiskStatus::Closed]);

it('sends the plan through Risk Owner approval and locks it once submitted (BR-04)', function () {
    $treatment = createTreatment($this);
    app(SubmitForApprovalAction::class)->execute($treatment, $this->officer);
    $treatment->refresh();

    expect($this->officer->can('update', $treatment))->toBeFalse()
        ->and($this->officer->can('delete', $treatment))->toBeFalse()
        ->and($this->owner->can('approve', $treatment))->toBeTrue();

    app(ApproveAction::class)->execute($treatment, $this->owner);

    expect($treatment->fresh()->status)->toBe(TreatmentStatus::Approved);
});

it('deletes only plans that were never submitted, also when the risk is deleted', function () {
    $draft = createTreatment($this);
    expect($this->officer->can('delete', $draft))->toBeTrue();

    app(DeleteRiskAction::class)->execute($this->risk);

    expect(RiskTreatment::count())->toBe(0)->and(Risk::count())->toBe(0);
});

it('accepts progress only on an approved and unfinished plan', function () {
    $treatment = createTreatment($this);

    expect($this->officer->can('addProgress', $treatment))->toBeFalse()
        ->and(fn () => app(CreateProgressUpdateAction::class)->execute($treatment, 10, 'Mulai', $this->officer))->toThrow(LogicException::class);
});

it('requires evidence before a progress update is submitted (FR-RT-03)', function () {
    $treatment = approvedTreatment($this);
    $update = app(CreateProgressUpdateAction::class)->execute($treatment, 40, 'Galian selesai', $this->officer);

    expect(fn () => app(SubmitForApprovalAction::class)->execute($update, $this->officer))->toThrow(WorkflowBlockedException::class)
        ->and($update->fresh()->status)->toBe(TreatmentStatus::Draft);

    app(StoreAttachmentAction::class)->execute($update, evidencePdf(), $this->officer);
    app(SubmitForApprovalAction::class)->execute($update, $this->officer);

    expect($update->fresh()->status)->toBe(TreatmentStatus::Submitted)
        ->and($treatment->fresh()->progress)->toBe(0);
});

it('copies verified progress to the plan and completes it at 100% (FR-RT-03)', function () {
    $treatment = approvedTreatment($this);

    $first = progressWithEvidence($this, $treatment, 60);
    app(SubmitForApprovalAction::class)->execute($first, $this->officer);
    app(ApproveAction::class)->execute($first, $this->owner);

    expect($treatment->fresh()->progress)->toBe(60)
        ->and($treatment->fresh()->progressStatus())->toBe(TreatmentProgressStatus::OnTrack);

    $final = progressWithEvidence($this, $treatment->fresh(), 100);
    app(SubmitForApprovalAction::class)->execute($final, $this->officer);
    app(ApproveAction::class)->execute($final, $this->owner);
    $treatment->refresh();

    expect($treatment->progress)->toBe(100)
        ->and($treatment->completed_at?->toDateString())->toBe('2027-03-01')
        ->and($treatment->progressStatus())->toBe(TreatmentProgressStatus::Completed)
        ->and($this->officer->can('addProgress', $treatment))->toBeFalse()
        ->and($this->officer->can('requestExtension', $treatment))->toBeFalse();
});

it('stores realization, constraints and follow-up and records them in the audit trail (Formulir D.5)', function () {
    $treatment = approvedTreatment($this);
    $old = app(CreateProgressUpdateAction::class)->execute($treatment, 10, 'Catatan lama', $this->officer);

    // Update yang dibuat sebelum kolom ini ada tetap terbuka dengan isian kosong.
    $this->actingAs($this->officer)->get(route('treatments.progress.show', $old))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('update.realization', null)->where('update.obstacles', null)->where('update.followUp', null));

    $this->put(route('treatments.progress.update', $old), ['progress' => 20, 'note' => 'Catatan', 'realization' => 'Terpasang 300 m', 'obstacles' => 'Izin galian', 'follow_up' => 'Surat ke dinas'])->assertSessionHasNoErrors();
    $log = AuditLog::query()->where('auditable_type', 'treatment_progress_update')->where('event', 'updated')->latest('id')->firstOrFail();

    expect($old->fresh()->only(['realization', 'obstacles', 'follow_up']))->toBe(['realization' => 'Terpasang 300 m', 'obstacles' => 'Izin galian', 'follow_up' => 'Surat ke dinas'])
        ->and($log->new_values)->toMatchArray(['realization' => 'Terpasang 300 m', 'obstacles' => 'Izin galian', 'follow_up' => 'Surat ke dinas']);

    foreach (['id', 'en'] as $locale) {
        foreach (['realization', 'obstacles', 'follow_up'] as $field) {
            expect(trans('treatments.fields.'.$field, locale: $locale))->not->toBe('treatments.fields.'.$field);
        }
    }
});

it('does not change the plan progress when an update is returned or rejected', function () {
    $treatment = approvedTreatment($this);

    $update = progressWithEvidence($this, $treatment, 50);
    app(SubmitForApprovalAction::class)->execute($update, $this->officer);
    app(ReturnToMakerAction::class)->execute($update, $this->owner, 'Bukti kurang jelas.');

    expect($treatment->fresh()->progress)->toBe(0)
        ->and($this->officer->can('update', $update->fresh()))->toBeTrue();

    app(SubmitForApprovalAction::class)->execute($update->fresh(), $this->officer);
    app(RejectAction::class)->execute($update->fresh(), $this->owner, 'Tidak sesuai rencana.');

    expect($treatment->fresh()->progress)->toBe(0);
});

it('processes one progress update at a time', function () {
    $treatment = approvedTreatment($this);
    app(CreateProgressUpdateAction::class)->execute($treatment, 20, 'Persiapan', $this->officer);

    expect($this->officer->can('addProgress', $treatment))->toBeFalse()
        ->and(fn () => app(CreateProgressUpdateAction::class)->execute($treatment, 30, 'Lagi', $this->officer))->toThrow(LogicException::class);
});

it('derives On Track, At Risk and Overdue from the due date (FR-RT-04)', function () {
    $treatment = approvedTreatment($this, ['due' => '2027-03-20']);

    expect($treatment->progressStatus(CarbonImmutable::parse('2027-03-12')))->toBe(TreatmentProgressStatus::OnTrack)
        ->and($treatment->progressStatus(CarbonImmutable::parse('2027-03-13')))->toBe(TreatmentProgressStatus::AtRisk)
        ->and($treatment->progressStatus(CarbonImmutable::parse('2027-03-20')))->toBe(TreatmentProgressStatus::AtRisk)
        ->and($treatment->progressStatus(CarbonImmutable::parse('2027-03-21')))->toBe(TreatmentProgressStatus::Overdue)
        ->and(createTreatment($this)->progressStatus())->toBeNull();
});

it('filters plans by monitoring status with the same rules', function () {
    $onTrack = approvedTreatment($this, ['due' => '2027-04-30', 'actionPlan' => 'Rencana aman']);
    $atRisk = approvedTreatment($this, ['due' => '2027-03-05', 'actionPlan' => 'Rencana mepet']);
    $overdue = approvedTreatment($this, ['start' => '2027-01-01', 'due' => '2027-02-15', 'actionPlan' => 'Rencana telat']);

    foreach ([
        [TreatmentProgressStatus::OnTrack, $onTrack],
        [TreatmentProgressStatus::AtRisk, $atRisk],
        [TreatmentProgressStatus::Overdue, $overdue],
    ] as [$status, $expected]) {
        expect(RiskTreatment::query()->withProgressStatus($status)->pluck('id')->all())->toBe([$expected->id])
            ->and($expected->progressStatus())->toBe($status);
    }

    expect(treatmentPlans($this, $this->officer, ['monitoring' => 'overdue']))->toBe(['Rencana telat']);
});

it('extends the due date only after Risk Owner approval (FR-RT-06)', function () {
    $treatment = approvedTreatment($this);

    expect(fn () => app(CreateExtensionAction::class)->execute($treatment, CarbonImmutable::parse('2027-06-30'), 'Sama', $this->officer))
        ->toThrow(InvalidArgumentException::class);

    $extension = app(CreateExtensionAction::class)->execute($treatment, CarbonImmutable::parse('2027-08-31'), 'Material terlambat datang.', $this->officer);

    expect($this->officer->can('requestExtension', $treatment))->toBeFalse()
        ->and($extension->previous_due_date->toDateString())->toBe('2027-06-30');

    app(SubmitForApprovalAction::class)->execute($extension, $this->officer);
    expect($treatment->fresh()->due_date->toDateString())->toBe('2027-06-30');

    app(ApproveAction::class)->execute($extension, $this->owner);

    expect($treatment->fresh()->due_date->toDateString())->toBe('2027-08-31')
        ->and($extension->fresh()->status)->toBe(TreatmentStatus::Approved)
        ->and($this->officer->can('requestExtension', $treatment->fresh()))->toBeTrue();
});

it('keeps the due date when an extension is rejected', function () {
    $treatment = approvedTreatment($this);
    $extension = app(CreateExtensionAction::class)->execute($treatment, CarbonImmutable::parse('2027-08-31'), 'Material terlambat.', $this->officer);
    app(SubmitForApprovalAction::class)->execute($extension, $this->officer);
    app(RejectAction::class)->execute($extension, $this->owner, 'Tenggat tidak bisa mundur.');

    expect($treatment->fresh()->due_date->toDateString())->toBe('2027-06-30');
});

it('blocks a revision while progress or an extension is still being processed (BR-04)', function () {
    $treatment = approvedTreatment($this);
    app(CreateProgressUpdateAction::class)->execute($treatment, 20, 'Persiapan', $this->officer);

    expect($this->officer->can('revise', $treatment))->toBeFalse()
        ->and(fn () => app(RequestRevisionAction::class)->execute($treatment, $this->officer, 'Ubah PIC'))->toThrow(WorkflowBlockedException::class)
        ->and($treatment->fresh()->status)->toBe(TreatmentStatus::Approved);
});

it('revises an approved plan that has nothing pending', function () {
    $treatment = approvedTreatment($this);

    expect($this->officer->can('revise', $treatment))->toBeTrue();
    app(RequestRevisionAction::class)->execute($treatment, $this->officer, 'PIC pindah tugas.');

    expect($treatment->fresh()->status)->toBe(TreatmentStatus::Draft)
        ->and($this->officer->can('update', $treatment->fresh()))->toBeTrue()
        ->and($this->officer->can('delete', $treatment->fresh()))->toBeFalse();
});

it('runs the progress flow from the pages', function () {
    $treatment = approvedTreatment($this);

    $this->actingAs($this->officer)->post(route('treatments.progress.store', $treatment), ['progress' => '150'])
        ->assertSessionHasErrors(['progress', 'note']);

    $this->actingAs($this->officer)->post(route('treatments.progress.store', $treatment), ['progress' => '45', 'note' => 'Galian selesai'])
        ->assertSessionHasNoErrors();

    $update = TreatmentProgressUpdate::sole();
    expect($update->progress)->toBe(45);

    $this->actingAs($this->officer)->post(route('treatments.progress.store', $treatment), ['progress' => '50', 'note' => 'Lagi'])->assertForbidden();

    $this->actingAs($this->officer)->put(route('treatments.progress.update', $update), ['progress' => '45', 'note' => 'Galian dan urug selesai'])
        ->assertSessionHas('status', __('treatments.progress.saved'));
    expect($update->fresh()->note)->toBe('Galian dan urug selesai');

    workflowAction($this, $this->officer, 'treatment_progress_update', $update->id, 'submit')
        ->assertSessionHas('error', __('treatments.errors.evidence_required'));

    $this->actingAs($this->officer)->post(route('attachments.store', ['type' => 'treatment_progress_update', 'id' => $update->id]), ['file' => evidencePdf()])
        ->assertSessionHasNoErrors();

    workflowAction($this, $this->officer, 'treatment_progress_update', $update->id, 'submit')
        ->assertSessionHas('status', __('workflow.flash.submit'));

    $this->actingAs($this->owner)->get(route('treatments.progress.show', $update))
        ->assertInertia(fn (Assert $page) => $page
            ->component('treatments/progress-show')
            ->where('workflow.actions', ['approve', 'return', 'reject'])
            ->where('attachments.items.0.name', 'bukti.pdf')
            ->where('can.update', false));

    workflowAction($this, $this->owner, 'treatment_progress_update', $update->id, 'approve')
        ->assertSessionHas('status', __('workflow.flash.approve'));

    expect($treatment->fresh()->progress)->toBe(45);

    $attachment = $update->attachments()->sole();
    $this->actingAs($this->owner)->get(route('attachments.download', $attachment))->assertOk();

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    $this->actingAs($outsider)->get(route('attachments.download', $attachment))->assertForbidden();
    $this->actingAs($outsider)->get(route('treatments.progress.show', $update))->assertForbidden();
});

it('runs the extension flow from the pages', function () {
    $treatment = approvedTreatment($this);

    $this->actingAs($this->officer)->post(route('treatments.extensions.store', $treatment), ['requested_due_date' => '2027-05-01', 'reason' => 'Lebih cepat'])
        ->assertSessionHasErrors(['requested_due_date' => __('treatments.errors.extension_not_later', ['date' => '30/06/2027'])]);

    $this->actingAs($this->officer)->post(route('treatments.extensions.store', $treatment), ['requested_due_date' => '2027-08-31', 'reason' => 'Lebih cepat'])
        ->assertSessionHasNoErrors();

    $extension = TreatmentExtension::sole();

    $this->actingAs($this->officer)->get(route('treatments.extensions.show', $extension))
        ->assertInertia(fn (Assert $page) => $page
            ->component('treatments/extension-show')
            ->where('values.requested_due_date', '2027-08-31')
            ->where('can.update', true));

    workflowAction($this, $this->officer, 'treatment_extension', $extension->id, 'submit')
        ->assertSessionHas('status', __('workflow.flash.submit'));

    workflowAction($this, $this->owner, 'treatment_extension', $extension->id, 'approve');

    expect($treatment->fresh()->due_date->toDateString())->toBe('2027-08-31');
});

it('shows treatment plans on the risk page and in the approver inbox', function () {
    $treatment = createTreatment($this);

    $this->actingAs($this->officer)->get(route('risks.show', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->where('treatments.0.actionPlan', 'Penggantian pipa distribusi zona 3')
            ->where('can.createTreatment', true));

    app(SubmitForApprovalAction::class)->execute($treatment, $this->officer);

    expect(inboxRows($this, $this->owner))->sequence(fn ($row) => $row->toMatchArray([
        'title' => 'DST-2027-001 · Penggantian pipa distribusi zona 3',
        'type' => __('workflow.inbox.types.risk_treatment'),
    ]));
});

it('limits the treatment list to the user units', function () {
    createTreatment($this, ['actionPlan' => 'Rencana unit sendiri']);

    $otherUnit = OrgUnit::factory()->create();
    $otherRisk = Risk::factory()->create(['org_unit_id' => $otherUnit->id]);
    RiskTreatment::factory()->create(['risk_id' => $otherRisk->id, 'action_plan' => 'Rencana unit lain']);

    $this->actingAs($this->officer)->get(route('treatments.index'))->assertOk();

    expect(treatmentPlans($this, $this->officer))->toBe(['Rencana unit sendiri'])
        ->and(treatmentPlans($this, userWithRole(Role::Spi)))->toContain('Rencana unit sendiri', 'Rencana unit lain');
});
