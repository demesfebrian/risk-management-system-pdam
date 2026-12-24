<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Actions\DeleteRiskAssessmentAction;
use App\Domain\Assessments\Actions\UpdateRiskAssessmentAction;
use App\Domain\Assessments\Data\ControlData;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Exceptions\AssessmentAlreadyExistsException;
use App\Domain\Assessments\Exceptions\ResidualIncreaseNotJustifiedException;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Models\RiskAssessmentScore;
use App\Domain\Assessments\Models\RiskControl;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\DeleteRiskMatrixAction;
use App\Domain\MasterData\Actions\DeleteRiskPeriodAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Exceptions\MasterDataInUseException;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    $this->matrix = app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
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

function assessmentData(array $inherent = [4, 4], array $residual = [2, 3], ?array $target = null, array $controls = [], ?string $reason = null): RiskAssessmentData
{
    return new RiskAssessmentData(
        inherent: new ScoreInput($inherent[0], $inherent[1], 'Riwayat kebocoran tinggi'),
        residual: new ScoreInput($residual[0], $residual[1], 'Patroli jaringan berjalan'),
        target: $target !== null ? new ScoreInput($target[0], $target[1], 'Setelah penggantian pipa') : null,
        controls: $controls,
        residualIncreaseReason: $reason,
    );
}

function assessRisk(object $test, ?RiskAssessmentData $data = null, ?RiskPeriod $period = null): RiskAssessment
{
    return app(CreateRiskAssessmentAction::class)->execute($test->risk, $period ?? $test->period, $data ?? assessmentData(), $test->officer);
}

function assessmentPayload(object $test, array $inherent = ['4', '4'], array $residual = ['2', '3'], array $extra = []): array
{
    return array_replace_recursive([
        'period_id' => (string) $test->period->id,
        'scores' => [
            'inherent' => ['likelihood' => $inherent[0], 'impact' => $inherent[1], 'justification' => 'Riwayat kebocoran tinggi'],
            'residual' => ['likelihood' => $residual[0], 'impact' => $residual[1], 'justification' => 'Patroli jaringan berjalan'],
        ],
        'with_target' => false,
        'controls' => [],
        'residual_increase_reason' => '',
    ], $extra);
}

it('lets only the unit Risk Officer open the assessment form', function () {
    $this->actingAs($this->officer)->get(route('risks.assessments.create', $this->risk))->assertOk();

    foreach ([Role::RiskOwner, Role::RiskAdmin, Role::Spi, Role::Direksi, Role::DewanPengawas, Role::SuperAdmin] as $role) {
        $user = userWithRole($role);
        $user->orgUnits()->attach($this->unit);
        $this->actingAs($user)->get(route('risks.assessments.create', $this->risk))->assertForbidden();
    }

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    $this->actingAs($outsider)->get(route('risks.assessments.create', $this->risk))->assertForbidden();
});

it('does not assess a closed risk', function () {
    $this->risk->forceFill(['status' => RiskStatus::Closed])->save();

    $this->actingAs($this->officer)->get(route('risks.assessments.create', $this->risk))->assertForbidden();
    expect(fn () => assessRisk($this))->toThrow(LogicException::class);
});

it('stores inherent, residual and target scores computed from the active matrix (BR-01, FR-RA-01..04)', function () {
    $this->actingAs($this->officer)->get(route('risks.assessments.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page->component('assessments/form')->where('values.period_id', (string) $this->period->id));

    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, extra: [
        'with_target' => true,
        'scores' => ['target' => ['likelihood' => '1', 'impact' => '2', 'justification' => 'Setelah penggantian pipa']],
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $assessment = RiskAssessment::with('scores')->sole();
    $inherent = $assessment->score(ScoreType::Inherent);
    $residual = $assessment->score(ScoreType::Residual);
    $target = $assessment->score(ScoreType::Target);

    expect($assessment->status)->toBe(AssessmentStatus::Draft)
        ->and($assessment->risk_matrix_id)->toBe($this->matrix->id)
        ->and($assessment->created_by)->toBe($this->officer->id)
        ->and([$inherent->likelihood, $inherent->impact, $inherent->score, $inherent->level_name])->toBe([4, 4, 16, 'Sedang-Tinggi'])
        ->and([$residual->score, $residual->level_name, $residual->level_color])->toBe([6, 'Rendah-Sedang', '#84CC16'])
        ->and([$target->score, $target->level_name])->toBe([2, 'Rendah'])
        ->and($residual->justification)->toBe('Patroli jaringan berjalan');
});

it('leaves the target out unless it is set', function () {
    $assessment = assessRisk($this);

    expect($assessment->scores()->count())->toBe(2)
        ->and($assessment->score(ScoreType::Target))->toBeNull();
});

it('requires a justification for every score (FR-RA-05)', function () {
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, extra: [
        'with_target' => true,
        'scores' => ['inherent' => ['justification' => '   '], 'residual' => ['justification' => '']],
    ]))->assertSessionHasErrors([
        'scores.inherent.justification',
        'scores.residual.justification',
        'scores.target.likelihood',
        'scores.target.justification',
    ]);

    expect(RiskAssessment::count())->toBe(0);
});

it('rejects values outside the active matrix scale', function () {
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, ['6', '0']))
        ->assertSessionHasErrors(['scores.inherent.likelihood', 'scores.inherent.impact']);
});

it('requires a reason when the residual score is above the inherent score (BR-02)', function () {
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, ['2', '2'], ['3', '3']))
        ->assertSessionHasErrors('residual_increase_reason');

    expect(fn () => assessRisk($this, assessmentData([2, 2], [3, 3])))
        ->toThrow(ResidualIncreaseNotJustifiedException::class);
    expect(RiskAssessment::count())->toBe(0);

    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, ['2', '2'], ['3', '3'], [
        'residual_increase_reason' => 'Kontrol katup tidak berfungsi sejak Januari',
    ]))->assertSessionHasNoErrors();

    expect(RiskAssessment::sole()->residual_increase_reason)->toBe('Kontrol katup tidak berfungsi sejak Januari');
});

it('drops the increase reason once the residual is no longer above the inherent score', function () {
    $assessment = assessRisk($this, assessmentData([2, 2], [3, 3], reason: 'Kontrol tidak berjalan'));

    app(UpdateRiskAssessmentAction::class)->execute($assessment, assessmentData([4, 4], [2, 2], reason: 'Kontrol tidak berjalan'));

    expect($assessment->fresh()->residual_increase_reason)->toBeNull();
});

it('warns when the residual score exceeds the category appetite (FR-RA-06)', function () {
    // Peringatan di form dihitung dari appetite dan sel matriks yang dikirim server.
    $this->actingAs($this->officer)->get(route('risks.assessments.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->where('appetite', 10)
            ->where('matrix.cells.4:3.score', 12)
            ->where('matrix.cells.2:3.score', 6));

    expect(assessRisk($this, assessmentData([5, 5], [4, 3]))->exceedsAppetite())->toBeTrue();
});

it('inherits the appetite of the parent category', function () {
    $sub = RiskCategory::factory()->create(['parent_id' => $this->category->id, 'appetite' => null]);
    $this->risk->forceFill(['risk_category_id' => $sub->id])->save();

    $assessment = assessRisk($this, assessmentData([5, 5], [4, 3]));

    expect($assessment->appetite())->toBe(10)->and($assessment->exceedsAppetite())->toBeTrue();
});

it('allows one assessment per risk per period', function () {
    assessRisk($this);

    expect(fn () => assessRisk($this))->toThrow(AssessmentAlreadyExistsException::class);

    // Periode yang sudah dinilai tidak lagi ditawarkan di form.
    $this->actingAs($this->officer)->get(route('risks.assessments.create', $this->risk))
        ->assertInertia(fn (Assert $page) => $page->where('values.period_id', '')->where('options.periods', []));
    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this))
        ->assertSessionHasErrors('period_id');

    $next = RiskPeriod::factory()->create(['name' => 'Triwulan II 2027']);
    expect(assessRisk($this, period: $next)->risk_period_id)->toBe($next->id)
        ->and(RiskAssessment::count())->toBe(2);
});

it('blocks assessments in a closed period (BR-05)', function () {
    $closed = RiskPeriod::factory()->closed()->create();

    expect(fn () => assessRisk($this, period: $closed))->toThrow(PeriodClosedException::class);

    $assessment = assessRisk($this);
    $this->period->forceFill(['status' => PeriodStatus::Closed, 'closed_at' => now()])->save();
    $assessment->refresh();

    expect($this->officer->can('update', $assessment))->toBeFalse()
        ->and($this->officer->can('delete', $assessment))->toBeFalse();
    expect(fn () => app(UpdateRiskAssessmentAction::class)->execute($assessment, assessmentData()))->toThrow(PeriodClosedException::class);
    expect(fn () => app(DeleteRiskAssessmentAction::class)->execute($assessment))->toThrow(PeriodClosedException::class);

    $this->actingAs($this->officer)->get(route('assessments.edit', $assessment))->assertForbidden();
    $this->actingAs($this->officer)->put(route('assessments.update', $assessment), assessmentPayload($this))->assertForbidden();
});

it('only changes an assessment directly while it is a Draft (BR-04)', function (AssessmentStatus $status) {
    $assessment = assessRisk($this);
    $assessment->forceFill(['status' => $status])->save();

    expect($this->officer->can('update', $assessment))->toBeFalse();
    expect(fn () => app(UpdateRiskAssessmentAction::class)->execute($assessment, assessmentData()))->toThrow(LogicException::class);
    expect(fn () => app(DeleteRiskAssessmentAction::class)->execute($assessment))->toThrow(LogicException::class);

    $this->actingAs($this->officer)->get(route('assessments.edit', $assessment))->assertForbidden();
})->with([
    'Submitted' => [AssessmentStatus::Submitted],
    'Reviewed' => [AssessmentStatus::Reviewed],
    'Approved' => [AssessmentStatus::Approved],
]);

it('still assesses an approved risk each period', function () {
    $this->risk->forceFill(['status' => RiskStatus::Approved])->save();

    expect($this->officer->can('create', [RiskAssessment::class, $this->risk]))->toBeTrue()
        ->and(assessRisk($this)->exists)->toBeTrue();
});

it('edits a draft and recomputes it with the active matrix', function () {
    $assessment = assessRisk($this);
    $newMatrix = app(CreateRiskMatrixAction::class)->execute('Matriks 4x4', 4, 4, activate: true);

    $this->actingAs($this->officer)->get(route('assessments.edit', $assessment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('values.scores.inherent.likelihood', '4')
            ->where('values.scores.residual.impact', '3'));

    $this->actingAs($this->officer)->put(route('assessments.update', $assessment), assessmentPayload($this, ['4', '4'], ['1', '2']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('assessments.show', $assessment));

    $assessment->refresh()->load('scores');
    expect($assessment->risk_matrix_id)->toBe($newMatrix->id)
        ->and($assessment->score(ScoreType::Inherent)->score)->toBe(16)
        ->and($assessment->score(ScoreType::Inherent)->level_name)->toBe('Tinggi')
        ->and($assessment->score(ScoreType::Residual)->score)->toBe(2);
});

it('keeps the score snapshot when the matrix levels change later', function () {
    $assessment = assessRisk($this);
    $this->matrix->levels()->update(['name' => 'Diubah']);

    expect($assessment->fresh()->load('scores')->score(ScoreType::Inherent)->level_name)->toBe('Sedang-Tinggi');
});

it('syncs controls in order and removes the ones left out', function () {
    $assessment = assessRisk($this, assessmentData(controls: [
        new ControlData('Patroli jaringan', ControlType::Detective, ControlEffectiveness::Effective, 'Mingguan'),
        new ControlData('Penggantian pipa', ControlType::Preventive, ControlEffectiveness::PartiallyEffective, null),
        new ControlData('Perbaikan cepat', ControlType::Corrective, ControlEffectiveness::Ineffective, '  '),
    ]));

    expect($assessment->controls()->pluck('name')->all())->toBe(['Patroli jaringan', 'Penggantian pipa', 'Perbaikan cepat'])
        ->and(RiskControl::where('name', 'Perbaikan cepat')->sole()->description)->toBeNull();

    app(UpdateRiskAssessmentAction::class)->execute($assessment, assessmentData(controls: [
        new ControlData('Pemasangan PRV', ControlType::Preventive, ControlEffectiveness::Effective, null),
    ]));

    $controls = $assessment->controls()->get();
    expect($controls)->toHaveCount(1)
        ->and($controls->first()->name)->toBe('Pemasangan PRV')
        ->and($controls->first()->position)->toBe(1)
        ->and(RiskControl::count())->toBe(1);
});

it('validates and stores controls from the form', function () {
    $control = ['name' => '', 'type' => ControlType::Preventive->value, 'design' => 'A', 'effectiveness' => ControlEffectiveness::PartiallyEffective->value, 'description' => ''];

    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, extra: ['controls' => [$control]]))
        ->assertSessionHasErrors('controls.0.name');

    $this->actingAs($this->officer)->post(route('risks.assessments.store', $this->risk), assessmentPayload($this, extra: [
        'controls' => [[...$control, 'name' => 'Patroli jaringan']],
    ]))->assertSessionHasNoErrors();

    expect(RiskControl::sole()->effectiveness)->toBe(ControlEffectiveness::PartiallyEffective);
});

it('records the assessment, its scores and controls in the audit trail', function () {
    $this->actingAs($this->officer);

    assessRisk($this, assessmentData(controls: [
        new ControlData('Patroli jaringan', ControlType::Detective, ControlEffectiveness::Effective, null),
    ]));

    expect(AuditLog::where('auditable_type', 'risk_assessment')->value('auditable_label'))->toBe('DST-2027-001 · Triwulan I 2027')
        ->and(AuditLog::where('auditable_type', 'risk_assessment_score')->count())->toBe(2)
        ->and(AuditLog::where('auditable_type', 'risk_control')->count())->toBe(1)
        ->and(AuditLog::where('auditable_type', 'risk_assessment')->value('user_id'))->toBe($this->officer->id);
});

it('scopes the assessment page to users who can see the risk', function () {
    $assessment = assessRisk($this);

    foreach ([$this->officer, $this->owner, userWithRole(Role::RiskAdmin), userWithRole(Role::Spi), userWithRole(Role::Direksi)] as $user) {
        $this->actingAs($user)->get(route('assessments.show', $assessment))->assertOk();
    }

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    $this->actingAs($outsider)->get(route('assessments.show', $assessment))->assertForbidden();
    $this->actingAs($outsider)->get(route('assessments.edit', $assessment))->assertForbidden();
});

it('lets only the maker unit change or delete a draft assessment', function () {
    $assessment = assessRisk($this);

    expect($this->officer->can('update', $assessment))->toBeTrue()
        ->and($this->owner->can('update', $assessment))->toBeFalse()
        ->and(userWithRole(Role::RiskAdmin)->can('delete', $assessment))->toBeFalse();

    $this->actingAs($this->owner)->delete(route('assessments.destroy', $assessment))->assertForbidden();
    $this->actingAs($this->owner)->put(route('assessments.update', $assessment), assessmentPayload($this))->assertForbidden();

    $this->actingAs($this->officer)->delete(route('assessments.destroy', $assessment))
        ->assertRedirect(route('risks.show', $this->risk));

    expect(RiskAssessment::count())->toBe(0)
        ->and(RiskAssessmentScore::count())->toBe(0);
});

it('shows the assessment history on the risk page (FR-RR-08)', function () {
    assessRisk($this, assessmentData([5, 5], [4, 3]));
    $later = RiskPeriod::factory()->create(['name' => 'Triwulan II 2027', 'start_date' => '2099-01-01', 'end_date' => '2099-03-31']);
    assessRisk($this, period: $later);

    $this->actingAs($this->owner)->get(route('risks.show', $this->risk))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assessments.0.period', 'Triwulan II 2027')
            ->where('assessments.1.period', 'Triwulan I 2027')
            ->where('assessments.1.scores.inherent.score', 25)
            ->where('assessments.1.scores.inherent.level', 'Tinggi')
            ->where('assessments.1.exceedsAppetite', true)
            ->where('can.assess', false));

    $this->actingAs($this->officer)->get(route('risks.show', $this->risk))
        ->assertInertia(fn (Assert $page) => $page->where('can.assess', true));
});

it('deletes draft assessments together with the risk', function () {
    assessRisk($this, assessmentData(controls: [
        new ControlData('Patroli jaringan', ControlType::Detective, ControlEffectiveness::Effective, null),
    ]));

    app(DeleteRiskAction::class)->execute($this->risk);

    expect(Risk::count())->toBe(0)
        ->and(RiskAssessment::count())->toBe(0)
        ->and(RiskAssessmentScore::count())->toBe(0)
        ->and(RiskControl::count())->toBe(0);
});

it('keeps a risk whose assessment period is closed', function () {
    assessRisk($this);
    $this->period->forceFill(['status' => PeriodStatus::Closed, 'closed_at' => now()])->save();

    $this->actingAs($this->officer)->from(route('risks.show', $this->risk))->delete(route('risks.destroy', $this->risk))
        ->assertRedirect(route('risks.show', $this->risk))
        ->assertSessionHas('error', __('risks.delete_blocked'));

    expect(Risk::count())->toBe(1)->and(RiskAssessment::count())->toBe(1);
});

it('blocks deleting a matrix or period that assessments use', function () {
    assessRisk($this);
    app(CreateRiskMatrixAction::class)->execute('Matriks baru', 5, 5, activate: true);

    expect(fn () => app(DeleteRiskMatrixAction::class)->execute($this->matrix->fresh()))->toThrow(MasterDataInUseException::class)
        ->and(fn () => app(DeleteRiskPeriodAction::class)->execute($this->period))->toThrow(MasterDataInUseException::class)
        ->and(RiskMatrix::find($this->matrix->id))->not->toBeNull()
        ->and(RiskPeriod::find($this->period->id))->not->toBeNull();
});
