<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Actions\CalculateRiskScoreAction;
use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Data\BpkpRiskMatrixTemplate;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\MasterData\Support\ColorContrast;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function bpkpPayload(RiskMatrix $matrix, ?array $cells = null, ?array $levels = null): array
{
    $matrix->load(['scales', 'levels', 'cells']);

    return array_filter([
        'name' => $matrix->name,
        'likelihood' => $matrix->scalesFor(MatrixAxis::Likelihood)->map(fn ($scale) => ['label' => $scale->label, 'description' => $scale->description])->values()->all(),
        'impact' => $matrix->scalesFor(MatrixAxis::Impact)->map(fn ($scale) => [
            'label' => $scale->label, 'description' => $scale->description, 'financial_criteria' => $scale->financial_criteria,
        ])->values()->all(),
        'levels' => $levels ?? $matrix->levels->map(fn ($level) => $level->only(['name', 'min_score', 'max_score', 'color']))->values()->all(),
        'cells' => $cells,
    ], fn ($value) => $value !== null);
}

function contrastRatio(string $foreground, string $background): float
{
    $luminance = function (string $hex): float {
        [$r, $g, $b] = array_map(fn (string $part): float => hexdec($part) / 255, str_split(ltrim($hex, '#'), 2));
        $linear = fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    };
    [$light, $dark] = [max($luminance($foreground), $luminance($background)), min($luminance($foreground), $luminance($background))];

    return ($light + 0.05) / ($dark + 0.05);
}

it('reads all 25 BPKP cells and their levels from the matrix, not from multiplication', function () {
    $matrix = app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);
    $expectedLevel = fn (int $score): string => match (true) {
        $score <= 5 => 'Sangat Rendah',
        $score <= 11 => 'Rendah',
        $score <= 15 => 'Sedang',
        $score <= 19 => 'Tinggi',
        default => 'Sangat Tinggi',
    };

    expect($matrix->cells)->toHaveCount(25)->and($matrix->maxScore())->toBe(25);

    foreach (BpkpRiskMatrixTemplate::CELLS as $likelihood => $row) {
        foreach ($row as $index => $score) {
            $result = app(CalculateRiskScoreAction::class)->execute($likelihood, $index + 1);

            expect($result->score)->toBe($score)->and($result->level->name)->toBe($expectedLevel($score));
        }
    }
});

it('gives the documented sample results', function (int $likelihood, int $impact, int $score, string $level) {
    app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);

    $result = app(CalculateRiskScoreAction::class)->execute($likelihood, $impact);

    expect($result->score)->toBe($score)->and($result->level->name)->toBe($level);
})->with([
    'kemungkinan 4 dampak 3' => [4, 3, 16, 'Tinggi'],
    'kemungkinan 1 dampak 5' => [1, 5, 20, 'Sangat Tinggi'],
    'kemungkinan 5 dampak 1' => [5, 1, 9, 'Rendah'],
]);

it('assigns levels at every range boundary', function (int $score, string $level) {
    $matrix = app(CreateBpkpRiskMatrixAction::class)->execute();

    expect($matrix->levelForScore($score)?->name)->toBe($level);
})->with([
    [5, 'Sangat Rendah'], [6, 'Rendah'], [11, 'Rendah'], [12, 'Sedang'],
    [15, 'Sedang'], [16, 'Tinggi'], [19, 'Tinggi'], [20, 'Sangat Tinggi'], [25, 'Sangat Tinggi'],
]);

it('creates the BPKP matrix once, inactive, with scales, impact criteria per category and readable level colors', function () {
    $old = app(CreateRiskMatrixAction::class)->execute('Matriks Risiko 5×5', 5, 5, activate: true);

    $first = app(CreateBpkpRiskMatrixAction::class)->execute();
    $again = app(CreateBpkpRiskMatrixAction::class)->execute();

    expect($again->id)->toBe($first->id)
        ->and($first->is_active)->toBeFalse()
        ->and($old->refresh()->is_active)->toBeTrue()
        ->and($first->scalesFor(MatrixAxis::Likelihood)->pluck('label')->all())->toBe(['Sangat Jarang', 'Jarang', 'Cukup Sering', 'Sering', 'Sangat Sering'])
        ->and($first->scalesFor(MatrixAxis::Impact)->first()->financial_criteria)->toBe('Di bawah Rp10 juta')
        ->and($first->categoryCriteria)->toHaveCount(60)
        ->and($first->levels->pluck('name')->all())->toBe(['Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi']);

    foreach ($first->levels as $level) {
        expect(contrastRatio(ColorContrast::foregroundFor($level->color), $level->color))->toBeGreaterThanOrEqual(4.5);
    }
});

it('keeps the legacy matrix filled with products so one reading path serves every matrix', function () {
    $matrix = app(CreateRiskMatrixAction::class)->execute('Matriks 4x6', 4, 6);

    expect($matrix->cells)->toHaveCount(24)
        ->and($matrix->scoreFor(3, 5))->toBe(15)
        ->and($matrix->maxScore())->toBe(24);
});

it('edits cell values and requires all cells and level coverage of the new maximum', function () {
    $matrix = app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);
    $admin = userWithRole(Role::RiskAdmin);
    $cells = $matrix->cells->groupBy('likelihood')->map(fn ($row) => $row->pluck('score')->all())->values()->all();

    $changed = $cells;
    $changed[0][0] = 2;
    $this->actingAs($admin)->put(route('master-data.matrix.update', $matrix), bpkpPayload($matrix, $changed))->assertSessionHasNoErrors();
    expect($matrix->refresh()->load('cells')->scoreFor(1, 1))->toBe(2);

    $incomplete = $cells;
    unset($incomplete[4]);
    $this->actingAs($admin)->put(route('master-data.matrix.update', $matrix), bpkpPayload($matrix, $incomplete))->assertSessionHasErrors('cells');

    $tooHigh = $cells;
    $tooHigh[4][4] = 30;
    $this->actingAs($admin)->put(route('master-data.matrix.update', $matrix), bpkpPayload($matrix, $tooHigh))->assertSessionHasErrors('levels');

    $zero = $cells;
    $zero[0][0] = 0;
    $this->actingAs($admin)->put(route('master-data.matrix.update', $matrix), bpkpPayload($matrix, $zero))->assertSessionHasErrors('cells.0.0');
});

it('shows cell values on the matrix page', function () {
    app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);

    $this->actingAs(userWithRole(Role::RiskAdmin))->get(route('master-data.matrix'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('matrix.heatMap.cells.4:3.score', 16)
            ->where('matrix.heatMap.cells.1:5.level', 'Sangat Tinggi')
            ->where('matrix.cells.0.4', 20)
            ->has('matrix.categoryCriteria', 12));
});

it('leaves existing assessments untouched when the BPKP matrix becomes active', function () {
    $legacy = app(CreateRiskMatrixAction::class)->execute('Matriks Risiko 5×5', 5, 5, activate: true);
    $unit = OrgUnit::factory()->create();
    $officer = userWithRole(Role::RiskOfficer);
    $officer->orgUnits()->attach($unit);
    $risk = Risk::factory()->create([
        'org_unit_id' => $unit->id,
        'risk_category_id' => RiskCategory::factory()->create(['appetite' => 10])->id,
        'owner_id' => userWithRole(Role::RiskOwner)->id,
        'created_by' => $officer->id,
    ]);
    $assessment = app(CreateRiskAssessmentAction::class)->execute($risk, RiskPeriod::factory()->create(), new RiskAssessmentData(
        inherent: new ScoreInput(4, 4, 'Riwayat'),
        residual: new ScoreInput(2, 3, 'Pengendalian'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    ), $officer);

    app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);

    $assessment = RiskAssessment::with('scores')->findOrFail($assessment->id);
    $inherent = $assessment->scores->firstWhere('type.value', 'inherent');

    expect($assessment->risk_matrix_id)->toBe($legacy->id)
        ->and($inherent->score)->toBe(16)
        ->and($inherent->level_name)->toBe('Sedang-Tinggi');
});
