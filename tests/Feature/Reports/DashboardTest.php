<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Data\DashboardData;
use App\Domain\Reports\Data\DashboardFilters;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->matrix = app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 10]);
    $this->otherCategory = RiskCategory::factory()->create(['code' => 'KU', 'name' => 'Keuangan', 'appetite' => 10]);
    $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027', 'start_date' => '2027-01-01', 'end_date' => '2027-03-31']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi);
});

function dashboardRisk(object $test, string $code, ?OrgUnit $unit = null, ?RiskCategory $category = null): Risk
{
    return Risk::factory()->create([
        'code' => $code,
        'org_unit_id' => ($unit ?? $test->unit)->id,
        'risk_category_id' => ($category ?? $test->category)->id,
        'created_by' => $test->officer->id,
    ]);
}

/**
 * @param  array{0: int, 1: int}  $inherent
 * @param  array{0: int, 1: int}  $residual
 */
function dashboardAssessment(object $test, Risk $risk, array $inherent, array $residual, AssessmentStatus $status = AssessmentStatus::Approved, ?RiskPeriod $period = null): RiskAssessment
{
    $data = new RiskAssessmentData(
        inherent: new ScoreInput($inherent[0], $inherent[1], 'Riwayat kejadian'),
        residual: new ScoreInput($residual[0], $residual[1], 'Kontrol berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    );

    $assessment = app(CreateRiskAssessmentAction::class)->execute($risk, $period ?? $test->period, $data, $test->officer);
    $assessment->forceFill(['status' => $status])->save();

    return $assessment;
}

function dashboardFor(object $test, User $user, array $filters = []): DashboardData
{
    return app(BuildDashboardAction::class)->execute($user, DashboardFilters::fromInput(
        (string) ($filters['period'] ?? $test->period->id),
        (string) ($filters['unit'] ?? ''),
        (string) ($filters['category'] ?? ''),
    ));
}

function dashboardKri(object $test, Risk $risk, string $code, ?string $value): RiskKri
{
    $kri = Kri::factory()->create(['code' => $code, 'direction' => KriDirection::HigherWorse]);
    $riskKri = app(AssignKriAction::class)->execute($risk, $kri, '25', '30', $test->officer);
    $riskKri->forceFill(['status' => RiskKriStatus::Approved])->save();

    if ($value !== null) {
        app(RecordKriValueAction::class)->execute($riskKri, CarbonImmutable::parse('2027-03-01'), $value, null, $test->officer);
    }

    return $riskKri->refresh();
}

it('counts only approved assessments (FR-RP-01)', function () {
    dashboardAssessment($this, dashboardRisk($this, 'DST-001'), [4, 4], [3, 4]);
    dashboardAssessment($this, dashboardRisk($this, 'DST-002'), [4, 4], [3, 4], AssessmentStatus::Draft);
    dashboardAssessment($this, dashboardRisk($this, 'DST-003'), [4, 4], [3, 4], AssessmentStatus::Submitted);

    $data = dashboardFor($this, $this->direksi);

    expect($data->assessedCount)->toBe(1)
        ->and($data->aboveAppetiteCount)->toBe(1)
        ->and($data->topRisks->map(fn (RiskAssessment $assessment): string => $assessment->risk->code)->all())->toBe(['DST-001']);
});

it('limits the Risk Officer to their unit while Direksi sees all units', function () {
    dashboardAssessment($this, dashboardRisk($this, 'DST-001'), [3, 3], [2, 2]);
    dashboardAssessment($this, dashboardRisk($this, 'KEU-001', $this->otherUnit), [3, 3], [2, 2]);

    expect(dashboardFor($this, $this->officer)->assessedCount)->toBe(1)
        ->and(dashboardFor($this, $this->direksi)->assessedCount)->toBe(2);

    $this->actingAs($this->officer)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('data.topRisks.0.code', 'DST-001')
            ->has('data.topRisks', 1)
            ->where('options.units', fn ($units): bool => collect($units)->pluck('value')->all() === [(string) $this->unit->id]));
});

it('orders the top risks by residual, then appetite breach, then inherent', function () {
    $lowAppetite = RiskCategory::factory()->create(['code' => 'LA', 'appetite' => 5]);

    dashboardAssessment($this, dashboardRisk($this, 'R-A'), [3, 3], [2, 3]);
    dashboardAssessment($this, dashboardRisk($this, 'R-B', category: $lowAppetite), [3, 3], [2, 3]);
    dashboardAssessment($this, dashboardRisk($this, 'R-C'), [5, 5], [2, 3]);
    dashboardAssessment($this, dashboardRisk($this, 'R-D'), [5, 5], [4, 4]);

    for ($i = 1; $i <= 8; $i++) {
        dashboardAssessment($this, dashboardRisk($this, sprintf('R-Z%02d', $i)), [2, 2], [1, 1]);
    }

    $codes = dashboardFor($this, $this->direksi)->topRisks->map(fn (RiskAssessment $assessment): string => $assessment->risk->code)->all();

    expect($codes)->toHaveCount(BuildDashboardAction::TOP_RISKS)
        ->and(array_slice($codes, 0, 4))->toBe(['R-D', 'R-B', 'R-C', 'R-A']);
});

it('maps assessments onto the active matrix and leaves out other matrices (FR-RP-01)', function () {
    dashboardAssessment($this, dashboardRisk($this, 'DST-001'), [4, 5], [2, 3]);
    dashboardAssessment($this, dashboardRisk($this, 'DST-002'), [4, 5], [2, 4]);
    $other = dashboardAssessment($this, dashboardRisk($this, 'DST-003'), [3, 3], [1, 1]);

    $oldMatrix = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 4, 4);
    $other->forceFill(['risk_matrix_id' => $oldMatrix->id])->save();

    $data = dashboardFor($this, $this->direksi);

    expect($data->inherentCells)->toBe(['4:5' => 2])
        ->and($data->residualCells)->toBe(['2:3' => 1, '2:4' => 1])
        ->and($data->otherMatrixCount)->toBe(1)
        ->and($data->assessedCount)->toBe(3);
});

it('counts open approved treatments per unit by monitoring status (FR-RP-03)', function () {
    $risk = dashboardRisk($this, 'DST-001');
    $otherRisk = dashboardRisk($this, 'KEU-001', $this->otherUnit);

    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-06-30']);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-03-25']);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-03-10']);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-03-10', 'completed_at' => now()]);
    RiskTreatment::factory()->status(TreatmentStatus::Submitted)->create(['risk_id' => $risk->id, 'due_date' => '2027-03-10']);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $otherRisk->id, 'due_date' => '2027-03-01']);

    $rows = dashboardFor($this, $this->direksi)->mitigationByUnit;
    $byUnit = collect($rows)->mapWithKeys(fn (array $row): array => [$row['unit']->code => [$row['on_track'], $row['at_risk'], $row['overdue']]])->all();

    expect($byUnit)->toBe(['DST' => [1, 1, 1], 'KEU' => [0, 0, 1]])
        ->and(dashboardFor($this, $this->officer)->overdueCount())->toBe(1);
});

it('counts approved KRIs by their latest signal (FR-RP-04)', function () {
    $risk = dashboardRisk($this, 'DST-001');

    dashboardKri($this, $risk, 'K1', '35');
    dashboardKri($this, $risk, 'K2', '27');
    dashboardKri($this, $risk, 'K3', '10');
    dashboardKri($this, $risk, 'K4', null);
    $draft = dashboardKri($this, $risk, 'K5', '40');
    $draft->forceFill(['status' => RiskKriStatus::Draft])->save();

    $data = dashboardFor($this, $this->direksi);

    expect($data->kriCounts)->toBe(['green' => 1, 'yellow' => 1, 'red' => 1, 'no_threshold' => 0, 'no_value' => 1])
        ->and($data->redKris->map(fn (RiskKri $riskKri): string => $riskKri->kri->code)->all())->toBe(['K1']);
});

it('builds a twelve month loss trend from verified incidents only (FR-RP-04)', function () {
    $base = ['org_unit_id' => $this->unit->id, 'risk_category_id' => $this->category->id];

    Incident::factory()->status(IncidentStatus::Approved)->create([...$base, 'occurred_at' => '2027-03-05', 'net_loss' => '1500000.50']);
    Incident::factory()->status(IncidentStatus::Closed)->create([...$base, 'occurred_at' => '2027-03-15', 'net_loss' => '500000.00']);
    Incident::factory()->status(IncidentStatus::Approved)->create([...$base, 'occurred_at' => '2026-04-30', 'net_loss' => '100.00']);
    Incident::factory()->status(IncidentStatus::Submitted)->create([...$base, 'occurred_at' => '2027-03-10']);
    Incident::factory()->status(IncidentStatus::Approved)->create([...$base, 'occurred_at' => '2026-03-31']);
    Incident::factory()->status(IncidentStatus::Approved)->create(['org_unit_id' => $this->otherUnit->id, 'occurred_at' => '2027-02-10']);

    $trend = dashboardFor($this, $this->officer)->lossTrend;

    expect($trend)->toHaveCount(BuildDashboardAction::TREND_MONTHS)
        ->and($trend[0]['month']->format('Y-m'))->toBe('2026-04')
        ->and([$trend[0]['count'], $trend[0]['net_loss']])->toBe([1, '100.00'])
        ->and($trend[11]['month']->format('Y-m'))->toBe('2027-03')
        ->and([$trend[11]['count'], $trend[11]['net_loss']])->toBe([2, '2000000.50'])
        ->and(array_sum(array_column($trend, 'count')))->toBe(3)
        ->and(array_sum(array_column(dashboardFor($this, $this->direksi)->lossTrend, 'count')))->toBe(4);
});

it('filters by unit and by top-level category including sub-categories', function () {
    $sub = RiskCategory::factory()->create(['code' => 'DS-01', 'parent_id' => $this->category->id]);

    dashboardAssessment($this, dashboardRisk($this, 'DST-001'), [3, 3], [2, 2]);
    dashboardAssessment($this, dashboardRisk($this, 'DST-002', category: $sub), [3, 3], [2, 2]);
    dashboardAssessment($this, dashboardRisk($this, 'KEU-001', $this->otherUnit, $this->otherCategory), [3, 3], [2, 2]);

    expect(dashboardFor($this, $this->direksi, ['unit' => $this->otherUnit->id])->assessedCount)->toBe(1)
        ->and(dashboardFor($this, $this->direksi, ['category' => $this->category->id])->assessedCount)->toBe(2)
        ->and(collect(dashboardFor($this, $this->direksi)->categories)->mapWithKeys(fn (array $row): array => [$row['category']->code => $row['count']])->all())
        ->toBe(['DS' => 2, 'KU' => 1]);
});

it('defaults to the latest period with approved assessments', function () {
    $later = RiskPeriod::factory()->create(['start_date' => '2027-04-01', 'end_date' => '2027-06-30']);
    $risk = dashboardRisk($this, 'DST-001');
    dashboardAssessment($this, $risk, [3, 3], [2, 2]);
    dashboardAssessment($this, $risk, [3, 3], [2, 2], AssessmentStatus::Draft, $later);

    expect(BuildDashboardAction::defaultPeriodId($this->officer))->toBe($this->period->id);

    $this->actingAs($this->officer)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.period', (string) $this->period->id)
            ->where('data.assessedCount', 1));

    $this->actingAs($this->officer)->get(route('dashboard', ['period' => $later->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.period', (string) $later->id)
            ->where('data.assessedCount', 0));
});

it('shows Super Admin an account summary without risk data', function () {
    dashboardAssessment($this, dashboardRisk($this, 'DST-001'), [3, 3], [2, 2]);
    $admin = userWithRole(Role::SuperAdmin);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('data', null)
            ->has('accounts.counts')
            ->missing('filters'));

    $this->actingAs($this->direksi)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('accounts', null)
            ->where('data.topRisks.0.code', 'DST-001'));
});
