<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\ControlData;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Assessments\Models\RiskControl;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $unit = OrgUnit::factory()->create();
    $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027']);
    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($unit);
    $owner = userWithRole(Role::RiskOwner);
    $owner->orgUnits()->attach($unit);

    $this->risk = Risk::factory()->create([
        'org_unit_id' => $unit->id,
        'risk_category_id' => RiskCategory::factory()->create(['appetite' => 25])->id,
        'owner_id' => $owner->id,
        'created_by' => $this->officer->id,
    ]);
});

function designPayload(object $test, array $control): array
{
    return [
        'period_id' => (string) $test->period->id,
        'scores' => [
            'inherent' => ['likelihood' => '4', 'impact' => '4', 'justification' => 'Riwayat tinggi'],
            'residual' => ['likelihood' => '2', 'impact' => '3', 'justification' => 'Patroli berjalan'],
        ],
        'with_target' => false,
        'controls' => [['name' => 'Patroli jaringan', 'type' => ControlType::Detective->value, 'description' => '', ...$control]],
        'residual_increase_reason' => '',
    ];
}

it('requires a design A or T on every control in the form', function () {
    $post = fn (array $control) => $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), designPayload($this, $control));

    $post(['effectiveness' => 'partially_effective'])->assertSessionHasErrors('controls.0.design');
    $post(['design' => 'X', 'effectiveness' => 'partially_effective'])->assertSessionHasErrors('controls.0.design');

    expect(RiskControl::count())->toBe(0);
});

it('rejects design T with an effectiveness other than Tidak Efektif on the server', function (string $effectiveness) {
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), designPayload($this, ['design' => 'T', 'effectiveness' => $effectiveness]))
        ->assertSessionHasErrors(['controls.0.effectiveness' => __('assessments.errors.design_missing_effective')]);

    expect(RiskControl::count())->toBe(0);
})->with(['effective', 'partially_effective']);

it('accepts design T when the control is Tidak Efektif and keeps design A free', function () {
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), designPayload($this, ['design' => 'T', 'effectiveness' => 'ineffective']))
        ->assertSessionHasNoErrors();

    expect(RiskControl::sole())->design->toBe(ControlDesign::Missing)->effectiveness->toBe(ControlEffectiveness::Ineffective);
});

it('refuses design T with an effective control even outside the form (import path)', function () {
    $data = new RiskAssessmentData(
        inherent: new ScoreInput(4, 4, 'a'),
        residual: new ScoreInput(2, 3, 'b'),
        target: null,
        controls: [new ControlData('Fiktif', ControlType::Preventive, ControlEffectiveness::Effective, null, ControlDesign::Missing)],
        residualIncreaseReason: null,
    );

    expect(fn () => app(CreateRiskAssessmentAction::class)->execute($this->risk, $this->period, $data, $this->officer))->toThrow(InvalidArgumentException::class);
    expect(RiskControl::count())->toBe(0);
});

it('leaves legacy controls without a design and flags them as not filled in', function () {
    $assessment = app(CreateRiskAssessmentAction::class)->execute($this->risk, $this->period, new RiskAssessmentData(
        inherent: new ScoreInput(4, 4, 'a'),
        residual: new ScoreInput(2, 3, 'b'),
        target: null,
        controls: [new ControlData('Lama', ControlType::Preventive, ControlEffectiveness::Effective, null)],
        residualIncreaseReason: null,
    ), $this->officer);

    expect(RiskControl::sole()->design)->toBeNull();

    $this->actingAs($this->officer)->get(route('assessments.show', $assessment))
        ->assertInertia(fn (Assert $page) => $page->where('assessment.controls.0.design', null));
    $this->actingAs($this->officer)->get(route('assessments.edit', $assessment))
        ->assertInertia(fn (Assert $page) => $page->where('values.controls.0.design', '')->where('defaults.missingDesign', 'T'));
});
