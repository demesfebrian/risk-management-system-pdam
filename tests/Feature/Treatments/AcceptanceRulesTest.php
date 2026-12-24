<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\InstallBpkpTaxonomyAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST']);
    $this->period = RiskPeriod::factory()->create(['name' => 'Maret 2027', 'start_date' => '2027-03-01', 'end_date' => '2027-03-31']);
    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner);
    $this->owner->orgUnits()->attach($this->unit);
    $this->pic = User::factory()->create();
    $this->pic->orgUnits()->attach($this->unit);
});

function ruleRisk(object $test, array $category = [], array $risk = []): Risk
{
    $category = RiskCategory::factory()->create(['appetite' => 10, ...$category]);

    return Risk::factory()->create([
        'org_unit_id' => $test->unit->id,
        'risk_category_id' => $category->id,
        'owner_id' => $test->owner->id,
        'created_by' => $test->officer->id,
        ...$risk,
    ]);
}

function ruleAssess(object $test, Risk $risk, bool $aboveAppetite = false)
{
    return app(CreateRiskAssessmentAction::class)->execute($risk, $test->period, new RiskAssessmentData(
        inherent: new ScoreInput(5, 4, 'Riwayat tinggi'),
        residual: $aboveAppetite ? new ScoreInput(4, 4, 'Kontrol belum memadai') : new ScoreInput(1, 2, 'Terkendali'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    ), $test->officer);
}

function ruleAcceptance(Risk $risk, ?CarbonImmutable $validUntil, object $test): RiskTreatment
{
    return app(CreateTreatmentAction::class)->execute($risk, new TreatmentData(
        response: TreatmentResponse::Accept,
        actionPlan: 'Biaya mitigasi lebih besar dari dampaknya.',
        picId: null,
        startDate: null,
        dueDate: null,
        budget: null,
        expectedOutput: null,
        validUntil: $validUntil,
    ), $test->officer);
}

function rulePlan(Risk $risk, object $test): RiskTreatment
{
    return app(CreateTreatmentAction::class)->execute($risk, new TreatmentData(
        response: TreatmentResponse::Reduce,
        actionPlan: 'Penggantian pipa',
        picId: $test->pic->id,
        startDate: CarbonImmutable::parse('2027-03-01'),
        dueDate: CarbonImmutable::parse('2027-06-30'),
        budget: null,
        expectedOutput: 'Pipa terganti',
    ), $test->officer);
}

it('rejects Terima for a category that does not allow acceptance, in the form and in the action', function () {
    $risk = ruleRisk($this, ['allows_acceptance' => false]);

    $this->actingAs($this->officer)->post(route('risks.treatments.store', $risk), [
        'response' => 'accept',
        'action_plan' => 'Diterima.',
        'valid_until' => '2027-06-01',
    ])->assertSessionHasErrors(['response' => __('treatments.errors.acceptance_not_allowed')]);

    expect(fn () => ruleAcceptance($risk, CarbonImmutable::parse('2027-06-01'), $this))->toThrow(InvalidArgumentException::class)
        ->and(RiskTreatment::count())->toBe(0);

    $this->actingAs($this->officer)->get(route('risks.treatments.create', $risk))
        ->assertInertia(fn ($page) => $page->where('acceptanceAllowed', false));
});

it('rejects Terima for a public health risk in any category', function () {
    $risk = ruleRisk($this, [], ['public_health' => true]);

    expect($risk->acceptanceAllowed())->toBeFalse()
        ->and(fn () => ruleAcceptance($risk, CarbonImmutable::parse('2027-06-01'), $this))->toThrow(InvalidArgumentException::class);
});

it('lets a sub-category inherit the acceptance ban of its parent', function () {
    $parent = RiskCategory::factory()->create(['allows_acceptance' => false, 'appetite' => 10]);
    $child = RiskCategory::factory()->childOf($parent)->create();
    $risk = Risk::factory()->create(['risk_category_id' => $child->id, 'org_unit_id' => $this->unit->id, 'owner_id' => $this->owner->id, 'created_by' => $this->officer->id]);

    expect($risk->acceptanceAllowed())->toBeFalse();
});

it('allows Terima for other categories but only with a validity of at most one year', function () {
    $risk = ruleRisk($this);

    $post = fn (string $validUntil) => $this->actingAs($this->officer)->post(route('risks.treatments.store', $risk), [
        'response' => 'accept',
        'action_plan' => 'Diterima.',
        'valid_until' => $validUntil,
    ]);

    $post('')->assertSessionHasErrors('valid_until');
    $post('2027-02-28')->assertSessionHasErrors('valid_until');
    $post('2028-03-10')->assertSessionHasErrors('valid_until');
    expect(RiskTreatment::count())->toBe(0);

    $post('2028-02-29')->assertSessionHasNoErrors();
    expect(RiskTreatment::sole()->valid_until?->toDateString())->toBe('2028-02-29');

    expect(fn () => ruleAcceptance($risk, null, $this))->toThrow(InvalidArgumentException::class)
        ->and(fn () => ruleAcceptance($risk, CarbonImmutable::parse('2028-06-01'), $this))->toThrow(InvalidArgumentException::class);
});

it('stops counting an acceptance once it has expired (BR-03)', function () {
    $risk = ruleRisk($this);
    $assessment = ruleAssess($this, $risk, aboveAppetite: true);
    $acceptance = ruleAcceptance($risk, CarbonImmutable::parse('2027-04-01'), $this);
    $acceptance->forceFill(['status' => 'approved', 'approval_steps' => RiskTreatment::DIREKSI_STEP])->save();

    expect(RiskTreatment::coversAppetiteBreach($risk, requireApprovedPlan: true))->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2027-04-02 09:00', 'UTC'));

    expect(RiskTreatment::coversAppetiteBreach($risk, requireApprovedPlan: true))->toBeFalse()
        ->and(fn () => app(SubmitForApprovalAction::class)->execute($assessment, $this->officer))->toThrow(WorkflowBlockedException::class);
});

it('requires a treatment plan for a risk that cannot be accepted even when the residual is within appetite (BR-03)', function () {
    $risk = ruleRisk($this, ['allows_acceptance' => false]);
    $assessment = ruleAssess($this, $risk);

    expect(fn () => app(SubmitForApprovalAction::class)->execute($assessment, $this->officer))->toThrow(WorkflowBlockedException::class);

    $this->actingAs($this->officer)->post(route('workflow.transition', ['type' => 'risk_assessment', 'id' => $assessment->id, 'action' => 'submit']))
        ->assertSessionHas('error', __('assessments.errors.mitigation_required'));

    $plan = rulePlan($risk, $this);
    app(SubmitForApprovalAction::class)->execute($plan, $this->officer);
    app(SubmitForApprovalAction::class)->execute($assessment->fresh(), $this->officer);
    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Submitted);

    expect(fn () => app(ApproveAction::class)->execute($assessment->fresh(), $this->owner))->toThrow(WorkflowBlockedException::class);

    app(ApproveAction::class)->execute($plan->fresh(), $this->owner);
    app(ApproveAction::class)->execute($assessment->fresh(), $this->owner);
    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Approved);
});

it('does not demand a plan for an acceptable risk within appetite', function () {
    $risk = ruleRisk($this);
    $assessment = ruleAssess($this, $risk);

    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);

    expect($assessment->fresh()->status)->toBe(AssessmentStatus::Submitted);
});

it('stores the public health flag on a risk and the acceptance setting on a category', function () {
    $category = RiskCategory::factory()->create(['appetite' => 10]);
    $area = ProcessArea::factory()->create();

    $this->actingAs($this->officer)->post(route('risks.store'), [
        'title' => 'Sampel melanggar parameter kesehatan',
        'description' => '',
        'org_unit_id' => (string) $this->unit->id,
        'risk_category_id' => (string) $category->id,
        'process_area_id' => (string) $area->id,
        'public_health' => true,
        'objective' => '',
        'owner_id' => (string) $this->owner->id,
        'identified_at' => '2027-02-10',
        'causes' => ['Dosis klor tidak sesuai'],
        'cause_types' => ['C'],
        'impacts' => ['Gangguan kesehatan pelanggan'],
    ])->assertSessionHasNoErrors();

    expect(Risk::query()->latest('id')->firstOrFail()->public_health)->toBeTrue();

    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->post(route('master-data.categories.store'), ['code' => 'XYZ', 'name' => 'Contoh', 'appetite' => '11', 'allows_acceptance' => false, 'is_active' => true])
        ->assertSessionHasNoErrors();
    expect(RiskCategory::where('code', 'XYZ')->value('allows_acceptance'))->toBeFalse();
});

it('marks KPT, HKM, FRD and K3 as not acceptable when installing the BPKP taxonomy', function () {
    app(InstallBpkpTaxonomyAction::class)->execute();

    expect(RiskCategory::where('allows_acceptance', false)->orderBy('code')->pluck('code')->all())->toBe(['FRD', 'HKM', 'K3', 'KPT'])
        ->and(RiskCategory::where('code', 'OPR')->value('allows_acceptance'))->toBeTrue();
});
