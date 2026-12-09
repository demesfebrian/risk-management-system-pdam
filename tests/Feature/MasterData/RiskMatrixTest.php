<?php

declare(strict_types=1);

use App\Domain\MasterData\Actions\ActivateRiskMatrixAction;
use App\Domain\MasterData\Actions\CalculateRiskScoreAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\DeleteRiskMatrixAction;
use App\Domain\MasterData\Actions\UpdateRiskMatrixAction;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Exceptions\AppetiteExceedsMatrixException;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Users\Enums\Role;
use Database\Seeders\DefaultRiskMatrixSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function defaultMatrix(): RiskMatrix
{
    test()->seed(DefaultRiskMatrixSeeder::class);

    return RiskMatrix::active() ?? throw new RuntimeException('Matriks default tidak dibuat.');
}

/**
 * @param  list<array<string, string>>|null  $levels
 * @return array<string, mixed>
 */
function matrixPayload(RiskMatrix $matrix, ?array $levels = null): array
{
    $matrix->load(['scales', 'levels']);

    return [
        'name' => $matrix->name,
        'likelihood' => $matrix->scalesFor(MatrixAxis::Likelihood)->map(fn ($scale) => ['label' => $scale->label, 'description' => $scale->description])->values()->all(),
        'impact' => $matrix->scalesFor(MatrixAxis::Impact)->map(fn ($scale) => [
            'label' => $scale->label, 'description' => $scale->description, 'financial_criteria' => $scale->financial_criteria,
        ])->values()->all(),
        'levels' => $levels ?? $matrix->levels->map(fn ($level) => $level->only(['name', 'min_score', 'max_score', 'color']))->values()->all(),
    ];
}

it('restricts access to the matrix page by role', function (Role $role, int $status) {
    defaultMatrix();

    $response = $this->actingAs(userWithRole($role))->get(route('master-data.matrix'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page
            ->component('master-data/matrix')
            ->where('matrix.maxScore', 25)
            ->has('matrix.levels', 5)
            ->has('matrix.heatMap.cells', 25));
    }
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
]);

it('lets only Risk Admin manage matrices', function () {
    $matrix = defaultMatrix();
    $spi = userWithRole(Role::Spi);

    expect($spi->can('create', RiskMatrix::class))->toBeFalse()
        ->and($spi->can('update', $matrix))->toBeFalse();

    $this->actingAs($spi)->put(route('master-data.matrix.update', $matrix), matrixPayload($matrix))->assertForbidden();
    $this->actingAs($spi)->post(route('master-data.matrix.store'), ['name' => 'X', 'likelihood_size' => 5, 'impact_size' => 5])->assertForbidden();
    $this->actingAs($spi)->get(route('master-data.matrix'))
        ->assertInertia(fn (Assert $page) => $page->where('can.create', false)->where('matrix.can.update', false));
});

it('seeds an active default 5x5 matrix with five levels (FR-MD-03, FR-MD-04)', function () {
    $matrix = defaultMatrix();

    expect($matrix->likelihood_size)->toBe(5)
        ->and($matrix->impact_size)->toBe(5)
        ->and($matrix->scalesFor(MatrixAxis::Likelihood))->toHaveCount(5)
        ->and($matrix->scalesFor(MatrixAxis::Impact))->toHaveCount(5)
        ->and($matrix->levels->map(fn ($level) => [$level->min_score, $level->max_score])->all())
        ->toBe([[1, 5], [6, 10], [11, 15], [16, 20], [21, 25]]);

    $this->seed(DefaultRiskMatrixSeeder::class);
    expect(RiskMatrix::count())->toBe(1);
});

it('calculates score as likelihood times impact with the level from the active matrix (BR-01)', function (int $likelihood, int $impact, int $score, string $level) {
    defaultMatrix();

    $result = app(CalculateRiskScoreAction::class)->execute($likelihood, $impact);

    expect($result->score)->toBe($score)
        ->and($result->level->name)->toBe($level);
})->with([
    [1, 1, 1, 'Rendah'],
    [2, 3, 6, 'Rendah-Sedang'],
    [3, 4, 12, 'Sedang'],
    [4, 4, 16, 'Sedang-Tinggi'],
    [5, 5, 25, 'Tinggi'],
]);

it('rejects values outside the matrix scale', function (int $likelihood, int $impact) {
    defaultMatrix();

    app(CalculateRiskScoreAction::class)->execute($likelihood, $impact);
})->with([[0, 3], [6, 1], [3, 6]])->throws(InvalidArgumentException::class);

it('refuses to calculate a score without an active matrix', function () {
    app(CalculateRiskScoreAction::class)->execute(3, 3);
})->throws(NoActiveRiskMatrixException::class);

it('uses the configured level ranges after an update (BR-01)', function () {
    $matrix = defaultMatrix();

    $payload = matrixPayload($matrix, [
        ['name' => 'Rendah', 'min_score' => '1', 'max_score' => '9', 'color' => '#16a34a'],
        ['name' => 'Sedang', 'min_score' => '10', 'max_score' => '14', 'color' => '#EAB308'],
        ['name' => 'Tinggi', 'min_score' => '15', 'max_score' => '25', 'color' => '#DC2626'],
    ]);
    $payload['impact'][0]['financial_criteria'] = '< Rp 10 juta';

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.matrix.update', $matrix), $payload)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('master-data.matrix.flash.updated'));

    $matrix->refresh()->load(['scales', 'levels']);
    expect($matrix->levels)->toHaveCount(3)
        ->and($matrix->levels->first()->color)->toBe('#16A34A')
        ->and($matrix->scalesFor(MatrixAxis::Impact)->first()->financial_criteria)->toBe('< Rp 10 juta')
        ->and(app(CalculateRiskScoreAction::class)->execute(3, 3)->level->name)->toBe('Rendah')
        ->and(app(CalculateRiskScoreAction::class)->execute(3, 5)->level->name)->toBe('Tinggi');
});

it('rejects level ranges with gaps, overlaps or missing coverage (FR-MD-04)', function (array $ranges) {
    $matrix = defaultMatrix();

    $levels = array_map(fn (array $range, int $i) => [
        'name' => 'Level '.$i, 'min_score' => (string) $range[0], 'max_score' => (string) $range[1], 'color' => '#737373',
    ], $ranges, array_keys($ranges));

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.matrix.update', $matrix), matrixPayload($matrix, $levels))
        ->assertSessionHasErrors('levels');
})->with([
    'gap' => [[[1, 5], [7, 25]]],
    'overlap' => [[[1, 10], [10, 25]]],
    'not starting at 1' => [[[2, 25]]],
    'not reaching max' => [[[1, 10], [11, 20]]],
]);

it('also guards level coverage in the action', function () {
    $matrix = defaultMatrix();
    $scale = fn (int $size) => collect(range(1, $size))->mapWithKeys(fn ($v) => [$v => ['label' => "L$v", 'description' => null, 'financial_criteria' => null]])->all();

    app(UpdateRiskMatrixAction::class)->execute($matrix, $matrix->name, $scale(5), $scale(5), [
        ['name' => 'Semua', 'min_score' => 1, 'max_score' => 24, 'color' => '#737373'],
    ]);
})->throws(InvalidArgumentException::class);

it('creates a matrix of a custom size with covering default levels', function () {
    defaultMatrix();

    $response = $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.matrix.store'), ['name' => 'Matriks 4x6', 'likelihood_size' => '4', 'impact_size' => '6'])
        ->assertSessionHasNoErrors();

    $matrix = RiskMatrix::with(['scales', 'levels'])->where('name', 'Matriks 4x6')->firstOrFail();
    $response->assertRedirect(route('master-data.matrix', ['matrix' => $matrix->id]));
    expect($matrix->is_active)->toBeFalse()
        ->and($matrix->scalesFor(MatrixAxis::Likelihood))->toHaveCount(4)
        ->and($matrix->scalesFor(MatrixAxis::Impact))->toHaveCount(6)
        ->and(RiskMatrix::rangesCoverScores($matrix->levels->map->only(['min_score', 'max_score']), 24))->toBeTrue();
});

it('rejects matrix sizes outside the allowed bounds', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.matrix.store'), ['name' => 'Terlalu kecil', 'likelihood_size' => '2', 'impact_size' => '11'])
        ->assertSessionHasErrors(['likelihood_size', 'impact_size']);

    expect(RiskMatrix::where('name', 'Terlalu kecil')->exists())->toBeFalse();
});

it('keeps exactly one matrix active', function () {
    $default = defaultMatrix();
    $other = app(CreateRiskMatrixAction::class)->execute('Matriks 4x4', 4, 4);

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.matrix.activate', $other))
        ->assertSessionHas('status', __('master-data.matrix.flash.activated', ['name' => 'Matriks 4x4']));

    expect($other->refresh()->is_active)->toBeTrue()
        ->and($default->refresh()->is_active)->toBeFalse()
        ->and(RiskMatrix::where('is_active', true)->count())->toBe(1);
});

it('blocks activating a matrix whose max score is below a category appetite', function () {
    defaultMatrix();
    RiskCategory::factory()->create(['name' => 'Keuangan', 'appetite' => 12, 'tolerance' => 20]);
    $small = app(CreateRiskMatrixAction::class)->execute('Matriks 3x3', 3, 3);

    expect(fn () => app(ActivateRiskMatrixAction::class)->execute($small))
        ->toThrow(AppetiteExceedsMatrixException::class);

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.matrix.activate', $small))
        ->assertSessionHas('error', __('master-data.matrix.appetite_conflict', ['max' => 9, 'categories' => 'Keuangan']));

    expect($small->refresh()->is_active)->toBeFalse();
});

it('does not delete the active matrix', function () {
    $matrix = defaultMatrix();

    $admin = userWithRole(Role::RiskAdmin);

    expect($admin->can('delete', $matrix))->toBeFalse()
        ->and(fn () => app(DeleteRiskMatrixAction::class)->execute($matrix))->toThrow(LogicException::class);

    $this->actingAs($admin)->delete(route('master-data.matrix.destroy', $matrix))->assertForbidden();
});

it('deletes an inactive matrix', function () {
    defaultMatrix();
    $other = app(CreateRiskMatrixAction::class)->execute('Matriks 4x4', 4, 4);

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->delete(route('master-data.matrix.destroy', $other))
        ->assertRedirect(route('master-data.matrix'));

    expect(RiskMatrix::find($other->id))->toBeNull();
});

it('limits category appetite to the active matrix max score', function () {
    defaultMatrix();

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.categories.store'), ['code' => 'OPS', 'name' => 'Operasional', 'appetite' => '26', 'tolerance' => '30', 'is_active' => true])
        ->assertSessionHasErrors(['appetite', 'tolerance']);
});
