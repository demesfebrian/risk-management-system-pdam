<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Actions\DeleteRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RejectAction;
use App\Domain\Workflow\Actions\RequestRevisionAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\InvalidWorkflowTransitionException;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\SelfApprovalException;
use App\Domain\Workflow\Models\Approval;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 10]);
    $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner);
    $this->owner->orgUnits()->attach($this->unit);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
});

function submitRisk(object $test, ?Risk $risk = null, ?User $actor = null): Approval
{
    return app(SubmitForApprovalAction::class)->execute($risk ?? $test->risk, $actor ?? $test->officer);
}

function approveRisk(object $test, ?User $actor = null): Approval
{
    return app(ApproveAction::class)->execute($test->risk, $actor ?? $test->owner);
}

function workflowAssessment(object $test, ?RiskPeriod $period = null): RiskAssessment
{
    $data = new RiskAssessmentData(
        inherent: new ScoreInput(4, 4, 'Riwayat kebocoran tinggi'),
        residual: new ScoreInput(2, 3, 'Patroli jaringan berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    );

    return app(CreateRiskAssessmentAction::class)->execute($test->risk, $period ?? $test->period, $data, $test->officer);
}

it('submits a draft risk and records the approval history (FR-WF-02, FR-WF-03)', function () {
    $this->actingAs($this->officer);
    $approval = submitRisk($this);

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Submitted)
        ->and($approval->action)->toBe(ApprovalAction::Submit)
        ->and($approval->from_status)->toBe(WorkflowState::Draft)
        ->and($approval->to_status)->toBe(WorkflowState::Submitted)
        ->and($approval->user_id)->toBe($this->officer->id)
        ->and($approval->step)->toBe(1)
        ->and($approval->approvable_type)->toBe('risk');

    $audit = AuditLog::query()->where('auditable_type', 'risk')->where('event', 'updated')->sole();
    expect($audit->old_values)->toBe(['status' => 'draft'])
        ->and($audit->new_values)->toBe(['status' => 'submitted']);
});

it('locks a submitted risk from direct edits and deletion (BR-04)', function () {
    submitRisk($this);
    $this->risk->refresh();

    expect($this->officer->can('update', $this->risk))->toBeFalse()
        ->and($this->officer->can('delete', $this->risk))->toBeFalse();
    $this->actingAs($this->officer)->get(route('risks.edit', $this->risk))->assertForbidden();
});

it('lets the assigned Risk Owner approve a submitted risk', function () {
    submitRisk($this);
    $this->risk->refresh();

    expect($this->owner->can('approve', $this->risk))->toBeTrue();

    approveRisk($this);

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Approved)
        ->and($this->risk->approvals()->pluck('action')->all())->toBe([ApprovalAction::Submit, ApprovalAction::Approve]);
});

it('allows approval only by the Risk Owner recorded on the risk (FR-WF-01)', function () {
    submitRisk($this);
    $this->risk->refresh();

    $otherOwner = userWithRole(Role::RiskOwner);
    $otherOwner->orgUnits()->attach($this->unit);

    foreach ([$otherOwner, $this->officer, userWithRole(Role::RiskAdmin), userWithRole(Role::Spi), userWithRole(Role::Direksi)] as $user) {
        expect($user->can('approve', $this->risk))->toBeFalse()
            ->and($user->can('sendBack', $this->risk))->toBeFalse()
            ->and($user->can('reject', $this->risk))->toBeFalse();
    }

    expect(fn () => approveRisk($this, $otherOwner))->toThrow(NotApproverException::class)
        ->and($this->risk->fresh()->status)->toBe(RiskStatus::Submitted);
});

it('lets only the unit maker submit', function () {
    $this->risk->refresh();

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());

    expect($this->officer->can('submit', $this->risk))->toBeTrue()
        ->and($this->owner->can('submit', $this->risk))->toBeFalse()
        ->and($outsider->can('submit', $this->risk))->toBeFalse();
});

it('blocks a maker from approving a risk they created (BR-06)', function () {
    $makerOwner = userWithRole(Role::RiskOwner);
    $makerOwner->assignRole(Role::RiskOfficer->value);
    $makerOwner->orgUnits()->attach($this->unit);
    $this->risk->forceFill(['created_by' => $makerOwner->id, 'owner_id' => $makerOwner->id])->save();

    submitRisk($this, actor: $makerOwner);
    $this->risk->refresh();

    expect($makerOwner->can('approve', $this->risk))->toBeFalse()
        ->and($makerOwner->can('sendBack', $this->risk))->toBeFalse()
        ->and($makerOwner->can('reject', $this->risk))->toBeFalse()
        ->and(fn () => approveRisk($this, $makerOwner))->toThrow(SelfApprovalException::class)
        ->and($this->risk->fresh()->status)->toBe(RiskStatus::Submitted);
});

it('treats the user who submitted as a maker too (BR-06)', function () {
    $ownerOfficer = userWithRole(Role::RiskOwner);
    $ownerOfficer->assignRole(Role::RiskOfficer->value);
    $ownerOfficer->orgUnits()->attach($this->unit);
    $this->risk->forceFill(['owner_id' => $ownerOfficer->id])->save();

    submitRisk($this, actor: $ownerOfficer);
    $this->risk->refresh();

    expect($ownerOfficer->can('approve', $this->risk))->toBeFalse()
        ->and(fn () => approveRisk($this, $ownerOfficer))->toThrow(SelfApprovalException::class);
});

it('requires a comment to return a risk and lets the maker fix and resubmit it (FR-WF-02)', function () {
    submitRisk($this);
    $this->risk->refresh();

    expect(fn () => app(ReturnToMakerAction::class)->execute($this->risk, $this->owner, '   '))->toThrow(InvalidArgumentException::class);

    $approval = app(ReturnToMakerAction::class)->execute($this->risk, $this->owner, 'Lengkapi penyebab risiko.');
    $this->risk->refresh();

    expect($this->risk->status)->toBe(RiskStatus::Returned)
        ->and($approval->comment)->toBe('Lengkapi penyebab risiko.')
        ->and($this->officer->can('update', $this->risk))->toBeTrue()
        ->and($this->officer->can('delete', $this->risk))->toBeFalse()
        ->and($this->officer->can('submit', $this->risk))->toBeTrue();

    submitRisk($this);
    expect($this->risk->fresh()->status)->toBe(RiskStatus::Submitted);
});

it('requires a reason to reject and makes a rejection final', function () {
    submitRisk($this);
    $this->risk->refresh();

    expect(fn () => app(RejectAction::class)->execute($this->risk, $this->owner, ' '))->toThrow(InvalidArgumentException::class)
        ->and($this->risk->fresh()->status)->toBe(RiskStatus::Submitted);

    $this->actingAs($this->owner)->post(route('workflow.transition', ['type' => 'risk', 'id' => $this->risk->id, 'action' => 'reject']), ['comment' => ''])
        ->assertSessionHasErrors('comment');

    app(RejectAction::class)->execute($this->risk, $this->owner, 'Bukan risiko unit ini.');
    $this->risk->refresh();

    expect($this->risk->status)->toBe(RiskStatus::Rejected)
        ->and($this->officer->can('submit', $this->risk))->toBeFalse()
        ->and($this->officer->can('update', $this->risk))->toBeFalse()
        ->and($this->officer->can('delete', $this->risk))->toBeFalse()
        ->and($this->officer->can('create', [RiskAssessment::class, $this->risk]))->toBeFalse()
        ->and(fn () => submitRisk($this))->toThrow(InvalidWorkflowTransitionException::class)
        ->and(fn () => workflowAssessment($this))->toThrow(LogicException::class);
});

it('changes an approved risk only through a revision that is approved again (BR-04)', function () {
    submitRisk($this);
    $this->risk->refresh();
    approveRisk($this);
    $this->risk->refresh();

    expect($this->officer->can('update', $this->risk))->toBeFalse()
        ->and($this->officer->can('revise', $this->risk))->toBeTrue()
        ->and($this->owner->can('revise', $this->risk))->toBeFalse()
        ->and(fn () => app(RequestRevisionAction::class)->execute($this->risk, $this->officer, ''))->toThrow(InvalidArgumentException::class);

    app(RequestRevisionAction::class)->execute($this->risk, $this->officer, 'Dampak bertambah setelah banjir.');
    $this->risk->refresh();

    expect($this->risk->status)->toBe(RiskStatus::Draft)
        ->and($this->officer->can('update', $this->risk))->toBeTrue()
        ->and($this->officer->can('delete', $this->risk))->toBeFalse()
        ->and(fn () => app(DeleteRiskAction::class)->execute($this->risk))->toThrow(LogicException::class);

    submitRisk($this);
    $this->risk->refresh();
    approveRisk($this);

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Approved)
        ->and($this->risk->approvals()->pluck('action')->all())->toBe([
            ApprovalAction::Submit, ApprovalAction::Approve, ApprovalAction::Revise, ApprovalAction::Submit, ApprovalAction::Approve,
        ]);
});

it('does not process the same submission twice', function () {
    submitRisk($this);
    $this->risk->refresh();
    $stale = Risk::findOrFail($this->risk->id);

    approveRisk($this);

    expect(fn () => app(RejectAction::class)->execute($stale, $this->owner, 'Terlambat.'))->toThrow(InvalidWorkflowTransitionException::class)
        ->and($this->risk->fresh()->status)->toBe(RiskStatus::Approved)
        ->and(Approval::query()->count())->toBe(2);
});

it('keeps the approval history append-only (FR-WF-03)', function () {
    $approval = submitRisk($this);

    expect(fn () => $approval->update(['comment' => 'diubah']))->toThrow(LogicException::class)
        ->and(fn () => $approval->delete())->toThrow(LogicException::class);
});

it('runs an assessment through submit and approval by the risk owner', function () {
    $assessment = workflowAssessment($this);

    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);
    $assessment->refresh();

    expect($assessment->status)->toBe(AssessmentStatus::Submitted)
        ->and($this->officer->can('update', $assessment))->toBeFalse()
        ->and($this->owner->can('approve', $assessment))->toBeTrue();

    app(ApproveAction::class)->execute($assessment, $this->owner);

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved)
        ->and($assessment->approvals()->first()?->approvable_type)->toBe('risk_assessment');
});

it('does not process an assessment in a closed period (BR-05)', function () {
    $assessment = workflowAssessment($this);
    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);
    $this->period->forceFill(['status' => PeriodStatus::Closed])->save();
    $assessment = RiskAssessment::with(['risk', 'period'])->findOrFail($assessment->id);

    expect($this->owner->can('approve', $assessment))->toBeFalse()
        ->and(fn () => app(ApproveAction::class)->execute($assessment, $this->owner))->toThrow(PeriodClosedException::class)
        ->and($assessment->fresh()->status)->toBe(AssessmentStatus::Submitted);
});

it('lets a rejected assessment be deleted so the period can be assessed again', function () {
    $assessment = workflowAssessment($this);
    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);
    app(RejectAction::class)->execute($assessment->refresh(), $this->owner, 'Skor tidak berdasar.');
    $assessment->refresh();

    expect($this->officer->can('delete', $assessment))->toBeTrue();

    app(DeleteRiskAssessmentAction::class)->execute($assessment);

    expect(RiskAssessment::query()->count())->toBe(0)
        ->and(Approval::query()->where('approvable_type', 'risk_assessment')->count())->toBe(2)
        ->and(workflowAssessment($this)->status)->toBe(AssessmentStatus::Draft);
});

it('does not delete an assessment that was returned', function () {
    $assessment = workflowAssessment($this);
    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);
    app(ReturnToMakerAction::class)->execute($assessment->refresh(), $this->owner, 'Perbaiki kontrol.');
    $assessment->refresh();

    expect($this->officer->can('update', $assessment))->toBeTrue()
        ->and($this->officer->can('delete', $assessment))->toBeFalse()
        ->and(fn () => app(DeleteRiskAssessmentAction::class)->execute($assessment))->toThrow(LogicException::class);
});

it('runs workflow actions from the risk page', function () {
    $page = route('risks.show', $this->risk);
    $url = fn (string $action): string => route('workflow.transition', ['type' => 'risk', 'id' => $this->risk->id, 'action' => $action]);

    $this->actingAs($this->officer)->get($page)
        ->assertInertia(fn (Assert $page) => $page->where('workflow.actions', ['submit']));

    $this->actingAs($this->officer)->from($page)->post($url('submit'))
        ->assertRedirect($page)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('workflow.flash.submit'));

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Submitted);

    $this->actingAs($this->owner)->post($url('return'), ['comment' => ''])->assertSessionHasErrors('comment');
    $this->actingAs($this->owner)->post($url('return'), ['comment' => 'Lengkapi dampak.'])->assertSessionHasNoErrors();

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Returned);

    $this->actingAs($this->officer)->get($page)
        ->assertInertia(fn (Assert $page) => $page->where('workflow.history.0.comment', 'Lengkapi dampak.'));
});

it('forbids workflow actions the user is not allowed to take on the page', function () {
    $this->actingAs($this->owner)->get(route('risks.show', $this->risk))
        ->assertInertia(fn (Assert $page) => $page->where('workflow.actions', []));

    $this->actingAs($this->owner)->post(route('workflow.transition', ['type' => 'risk', 'id' => $this->risk->id, 'action' => 'submit']))
        ->assertForbidden();

    expect($this->risk->fresh()->status)->toBe(RiskStatus::Draft);

    // Hanya alias morph map dan aksi workflow yang dikenal yang dilayani.
    $this->actingAs($this->officer)->post('/workflow/user/'.$this->officer->id.'/submit')->assertNotFound();
    $this->actingAs($this->officer)->post('/workflow/risk/'.$this->risk->id.'/delete')->assertNotFound();
});

it('runs workflow actions from the assessment page', function () {
    $assessment = workflowAssessment($this);

    $url = fn (string $action): string => route('workflow.transition', ['type' => 'risk_assessment', 'id' => $assessment->id, 'action' => $action]);

    $this->actingAs($this->officer)->post($url('submit'))->assertSessionHas('status', __('workflow.flash.submit'));
    $this->actingAs($this->owner)->post($url('approve'))->assertSessionHas('status', __('workflow.flash.approve'));

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved);
});

it('shows each user the items waiting for their action (FR-WF-04)', function () {
    $assessment = workflowAssessment($this);
    submitRisk($this);
    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);

    expect(inboxTitles($this, $this->owner))->toContain('DST-2027-001 '.$this->risk->title, 'DST-2027-001 · Triwulan I 2027')
        ->and(inboxRows($this, $this->officer))->toBe([])
        ->and(inboxRows($this, $this->officer, 'returned'))->toBe([]);

    app(ReturnToMakerAction::class)->execute($this->risk->fresh(), $this->owner, 'Perbaiki.');

    expect(inboxTitles($this, $this->officer, 'returned'))->toBe(['DST-2027-001 '.$this->risk->title]);

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    expect(inboxRows($this, $outsider, 'returned'))->toBe([]);
});

it('leaves out of the approver inbox the items they created (BR-06)', function () {
    $makerOwner = userWithRole(Role::RiskOwner);
    $makerOwner->assignRole(Role::RiskOfficer->value);
    $makerOwner->orgUnits()->attach($this->unit);
    $this->risk->forceFill(['created_by' => $makerOwner->id, 'owner_id' => $makerOwner->id])->save();
    submitRisk($this, actor: $makerOwner);

    expect(Risk::query()->awaitingApprovalBy($makerOwner)->count())->toBe(0);
});
