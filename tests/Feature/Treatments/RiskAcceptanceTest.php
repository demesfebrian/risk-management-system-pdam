<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Actions\GiveAcceptanceOpinionAction;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RejectAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 10]);
    $this->period = RiskPeriod::factory()->create(['name' => 'Maret 2027', 'start_date' => '2027-03-01', 'end_date' => '2027-03-31']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi, ['name' => 'Dirut']);
    $this->chair = userWithRole(Role::KetuaTimMr, ['name' => 'Ketua Tim']);
    $this->pic = User::factory()->create();
    $this->pic->orgUnits()->attach($this->unit);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
});

// Residual 4 × 4 = 16 di atas appetite 10; 2 × 3 = 6 di bawahnya.
function acceptanceAssessment(object $test, bool $aboveAppetite = true, ?RiskPeriod $period = null): RiskAssessment
{
    $data = new RiskAssessmentData(
        inherent: new ScoreInput(5, 4, 'Riwayat kebocoran tinggi'),
        residual: $aboveAppetite ? new ScoreInput(4, 4, 'Kontrol belum memadai') : new ScoreInput(2, 3, 'Patroli jaringan berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    );

    return app(CreateRiskAssessmentAction::class)->execute($test->risk, $period ?? $test->period, $data, $test->officer);
}

function acceptance(object $test): RiskTreatment
{
    return app(CreateTreatmentAction::class)->execute($test->risk, new TreatmentData(
        response: TreatmentResponse::Accept,
        actionPlan: 'Biaya mitigasi lebih besar dari dampak yang mungkin terjadi.',
        picId: null,
        startDate: null,
        dueDate: null,
        budget: null,
        expectedOutput: null,
        validUntil: RiskTreatment::today()->addMonths(6),
    ), $test->officer);
}

function mitigationPlan(object $test): RiskTreatment
{
    return app(CreateTreatmentAction::class)->execute($test->risk, new TreatmentData(
        response: TreatmentResponse::Reduce,
        actionPlan: 'Penggantian pipa distribusi zona 3',
        picId: $test->pic->id,
        startDate: CarbonImmutable::parse('2027-03-01'),
        dueDate: CarbonImmutable::parse('2027-06-30'),
        budget: null,
        expectedOutput: 'Pipa terganti',
    ), $test->officer);
}

function submitDoc(object $test, RiskTreatment|RiskAssessment $document): void
{
    app(SubmitForApprovalAction::class)->execute($document, $test->officer);
}

function approveDoc(RiskTreatment|RiskAssessment $document, User $actor): void
{
    app(ApproveAction::class)->execute($document, $actor);
}

// FR-RT-08: Direksi baru dapat memutuskan setelah Ketua Tim MR memberi pendapat.
function giveOpinion(object $test, RiskTreatment $treatment): void
{
    app(GiveAcceptanceOpinionAction::class)->execute($treatment, $test->chair, 'Dapat dipertimbangkan.');
}

it('creates a risk acceptance with a justification only (FR-RT-01, FR-RT-07)', function () {
    acceptanceAssessment($this);

    $this->actingAs($this->officer)->get(route('risks.treatments.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->where('needsDireksi', true)
            ->where('acceptValue', 'accept'));

    $this->actingAs($this->officer)->post(route('risks.treatments.store', $this->risk), ['response' => 'accept'])
        ->assertSessionHasErrors(['action_plan'])
        ->assertSessionDoesntHaveErrors(['pic_id', 'due_date', 'expected_output']);

    $this->actingAs($this->officer)->post(route('risks.treatments.store', $this->risk), [
        'response' => 'accept',
        'action_plan' => 'Biaya mitigasi lebih besar dari dampaknya.',
        'valid_until' => RiskTreatment::today()->addMonths(6)->toDateString(),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $treatment = RiskTreatment::sole();

    expect($treatment->response)->toBe(TreatmentResponse::Accept)
        ->and($treatment->pic_id)->toBeNull()
        ->and($treatment->due_date)->toBeNull()
        ->and($treatment->expected_output)->toBeNull()
        ->and($treatment->progressStatus())->toBeNull();
});

it('sends an acceptance above appetite to the Risk Owner and then Direksi (FR-RT-07)', function () {
    acceptanceAssessment($this);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);
    $treatment->refresh();

    expect($treatment->approval_steps)->toBe(2)
        ->and($this->direksi->can('approve', $treatment))->toBeFalse()
        ->and(fn () => approveDoc($treatment, $this->direksi))->toThrow(NotApproverException::class);

    approveDoc($treatment, $this->owner);
    giveOpinion($this, $treatment);
    $treatment->refresh();
    $ownerApproval = $treatment->approvals()->get()->last();

    expect($treatment->status)->toBe(TreatmentStatus::Submitted)
        ->and($treatment->approval_step)->toBe(2)
        ->and($ownerApproval->step)->toBe(1)
        ->and($ownerApproval->to_status)->toBe(WorkflowState::Submitted)
        ->and($this->owner->can('approve', $treatment))->toBeFalse()
        ->and($this->direksi->can('approve', $treatment))->toBeTrue()
        ->and($treatment->isApprovedByDireksi())->toBeFalse();

    approveDoc($treatment, $this->direksi);
    $treatment->refresh();

    expect($treatment->status)->toBe(TreatmentStatus::Approved)
        ->and($treatment->isApprovedByDireksi())->toBeTrue()
        ->and($treatment->approvals()->get()->last()->step)->toBe(2);
});

it('lets only Direksi approve the second step', function () {
    acceptanceAssessment($this);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);
    approveDoc($treatment, $this->owner);
    $treatment->refresh();

    foreach ([Role::DewanPengawas, Role::Spi, Role::RiskAdmin, Role::RiskOwner] as $role) {
        $user = userWithRole($role);
        $user->orgUnits()->attach($this->unit);
        expect($user->can('approve', $treatment))->toBeFalse();
    }

    expect(Role::Direksi->permissions())->toContain(Permission::RisksApproveAcceptance)
        ->and(Role::DewanPengawas->permissions())->not->toContain(Permission::RisksApproveAcceptance);
});

it('needs only the Risk Owner when the residual is within appetite', function () {
    acceptanceAssessment($this, aboveAppetite: false);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);
    approveDoc($treatment, $this->owner);
    $treatment->refresh();

    expect($treatment->status)->toBe(TreatmentStatus::Approved)
        ->and($treatment->approval_steps)->toBe(1)
        ->and($treatment->isApprovedByDireksi())->toBeFalse();
});

it('uses the latest non-rejected assessment to decide the route', function () {
    $older = RiskPeriod::factory()->create(['name' => 'Februari 2027', 'start_date' => '2027-02-01', 'end_date' => '2027-02-28']);
    acceptanceAssessment($this, aboveAppetite: true, period: $older);
    acceptanceAssessment($this, aboveAppetite: false);

    expect(acceptance($this)->requiresDireksiApproval())->toBeFalse();
});

it('returns a Direksi decision to the maker and starts again from the Risk Owner', function () {
    acceptanceAssessment($this);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);
    approveDoc($treatment, $this->owner);
    giveOpinion($this, $treatment);

    app(ReturnToMakerAction::class)->execute($treatment->fresh(), $this->direksi, 'Lengkapi analisis biaya.');
    $treatment->refresh();

    expect($treatment->status)->toBe(TreatmentStatus::Returned)
        ->and($treatment->approval_step)->toBe(1);

    submitDoc($this, $treatment);

    expect($this->owner->can('approve', $treatment->fresh()))->toBeTrue()
        ->and($this->direksi->can('approve', $treatment->fresh()))->toBeFalse();

    approveDoc($treatment->fresh(), $this->owner);
    giveOpinion($this, $treatment);
    app(RejectAction::class)->execute($treatment->fresh(), $this->direksi, 'Risiko harus dimitigasi.');

    expect($treatment->fresh()->status)->toBe(TreatmentStatus::Rejected);
});

it('shows each step in the right inbox', function () {
    acceptanceAssessment($this);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);

    expect(inboxTitles($this, $this->direksi))->toBe([])
        ->and(inboxTitles($this, $this->owner))->toHaveCount(1);

    approveDoc($treatment, $this->owner);
    giveOpinion($this, $treatment);

    expect(inboxTitles($this, $this->owner))->toBe([])
        ->and(inboxTitles($this, $this->direksi)[0])->toStartWith('DST-2027-001 · Biaya mitigasi');
});

it('runs the two-step approval from the treatment page', function () {
    acceptanceAssessment($this);
    $treatment = acceptance($this);
    submitDoc($this, $treatment);

    $this->actingAs($this->owner)->get(route('treatments.show', $treatment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('treatment.needsDireksi', true)
            ->where('workflow.actions', ['approve', 'return', 'reject']));

    $approve = route('workflow.transition', ['type' => 'risk_treatment', 'id' => $treatment->id, 'action' => 'approve']);
    $this->actingAs($this->owner)->post($approve)->assertSessionHas('status', __('workflow.flash.forwarded'));

    $this->actingAs($this->direksi)->get(route('treatments.show', $treatment))
        ->assertInertia(fn (Assert $page) => $page->where('workflow.approverName', Role::Direksi->label()));

    giveOpinion($this, $treatment);
    $this->actingAs($this->direksi)->post($approve)->assertSessionHas('status', __('workflow.flash.approve'));

    expect($treatment->fresh()->isApprovedByDireksi())->toBeTrue();
});

it('blocks submitting an assessment above appetite without a treatment (BR-03)', function () {
    $assessment = acceptanceAssessment($this);
    mitigationPlan($this);

    expect(fn () => submitDoc($this, $assessment))->toThrow(WorkflowBlockedException::class)
        ->and($assessment->fresh()->status)->toBe(AssessmentStatus::Draft);

    $this->actingAs($this->officer)->post(route('workflow.transition', ['type' => 'risk_assessment', 'id' => $assessment->id, 'action' => 'submit']))
        ->assertSessionHas('error', __('assessments.errors.treatment_required'));
});

it('accepts a submitted plan at submission but requires it approved before approval (BR-03)', function () {
    $assessment = acceptanceAssessment($this);
    $plan = mitigationPlan($this);
    submitDoc($this, $plan);

    submitDoc($this, $assessment);
    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Submitted);

    expect(fn () => approveDoc($assessment->fresh(), $this->owner))->toThrow(WorkflowBlockedException::class);

    approveDoc($plan, $this->owner);
    approveDoc($assessment->fresh(), $this->owner);

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved);
});

it('counts only an acceptance approved by Direksi (BR-03)', function () {
    $ownerOnly = acceptance($this);
    submitDoc($this, $ownerOnly);
    approveDoc($ownerOnly, $this->owner);
    expect($ownerOnly->fresh()->status)->toBe(TreatmentStatus::Approved);

    $assessment = acceptanceAssessment($this);
    expect(fn () => submitDoc($this, $assessment))->toThrow(WorkflowBlockedException::class);

    $byDireksi = acceptance($this);
    submitDoc($this, $byDireksi);
    approveDoc($byDireksi, $this->owner);
    giveOpinion($this, $byDireksi);
    approveDoc($byDireksi->fresh(), $this->direksi);

    submitDoc($this, $assessment->fresh());
    approveDoc($assessment->fresh(), $this->owner);

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved);
});

it('does not count a completed plan (BR-03)', function () {
    $plan = mitigationPlan($this);
    submitDoc($this, $plan);
    approveDoc($plan, $this->owner);
    $plan->refresh()->forceFill(['progress' => 100, 'completed_at' => '2027-03-01'])->save();

    expect(fn () => submitDoc($this, acceptanceAssessment($this)))->toThrow(WorkflowBlockedException::class);
});

it('leaves assessments within appetite unaffected', function () {
    $assessment = acceptanceAssessment($this, aboveAppetite: false);
    submitDoc($this, $assessment);
    approveDoc($assessment->fresh(), $this->owner);

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved);
});
