<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\ActivateRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\InstallBpkpTaxonomyAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\ExportRiskRegisterAction;
use App\Domain\Risks\Data\LegacyCategoryMap;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskMigrationBatch;
use App\Domain\Risks\Models\RiskMigrationItem;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST']);
    $this->officer = userWithRole(Role::RiskOfficer);
    $this->owner = userWithRole(Role::RiskOwner, ['username' => 'pemilik.risiko']);
    $this->admin = userWithRole(Role::RiskAdmin, ['username' => 'admin.risiko']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner->orgUnits()->attach($this->unit);

    $legacy = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 11]);
    $this->leak = RiskCategory::factory()->create(['code' => 'DS.01', 'name' => 'Kebocoran', 'parent_id' => $legacy->id, 'appetite' => null]);
    $this->legal = RiskCategory::factory()->create(['code' => 'KH', 'name' => 'Kepatuhan dan hukum', 'appetite' => 11]);

    $this->oldMatrix = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 5, 5);
    app(ActivateRiskMatrixAction::class)->execute($this->oldMatrix);
    $this->period = RiskPeriod::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-03-31']);

    $this->system = migrationRisk($this, 'DST-001', $this->leak);
    $this->person = migrationRisk($this, 'DST-002', $this->legal);
    $this->closed = migrationRisk($this, 'DST-003', $this->leak, RiskStatus::Closed);
    $this->assessment = migrationAssessment($this, $this->system, $this->period);

    app(InstallBpkpTaxonomyAction::class)->execute();
    $this->newMatrix = app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);

    $this->sheet = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rms-periksa-'.uniqid().'.xlsx';
});

afterEach(function () {
    if (is_file($this->sheet)) {
        unlink($this->sheet);
    }
});

function migrationRisk(object $test, string $code, RiskCategory $category, RiskStatus $status = RiskStatus::Approved): Risk
{
    return Risk::factory()->create([
        'code' => $code,
        'org_unit_id' => $test->unit->id,
        'risk_category_id' => $category->id,
        'process_area_id' => null,
        'owner_id' => $test->owner->id,
        'created_by' => $test->officer->id,
        'status' => $status,
    ]);
}

function migrationAssessment(object $test, Risk $risk, RiskPeriod $period, AssessmentStatus $status = AssessmentStatus::Approved): RiskAssessment
{
    $assessment = app(CreateRiskAssessmentAction::class)->execute($risk, $period, new RiskAssessmentData(
        inherent: new ScoreInput(3, 3, 'Riwayat kejadian'),
        residual: new ScoreInput(2, 2, 'Kontrol berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    ), $test->officer);
    $assessment->forceFill(['status' => $status])->save();

    return $assessment;
}

/**
 * @param  array<string, array<string, string>>  $cells  kolom => nilai per kode risiko
 */
function fillMigrationSheet(string $path, array $cells): void
{
    $spreadsheet = IOFactory::load($path);
    $sheet = $spreadsheet->getSheet(0);
    foreach (range(2, $sheet->getHighestDataRow()) as $row) {
        foreach ($cells[(string) $sheet->getCell('A'.$row)->getValue()] ?? [] as $column => $value) {
            $sheet->setCellValue($column.$row, $value);
        }
    }
    (new Xlsx($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();
}

it('proposes the mapping from the book by category name', function (string $old, array $codes, ?string $area) {
    expect(LegacyCategoryMap::for($old))->toBe(['categories' => $codes, 'area' => $area]);
})->with([
    ['Air baku dan produksi', ['OPR'], 'Air baku dan produksi'],
    ['Distribusi', ['OPR'], 'Distribusi'],
    ['Pelayanan pelanggan', ['OPR'], 'Pelayanan pelanggan'],
    ['Teknologi informasi', ['OPR'], 'Teknologi informasi'],
    ['Keuangan', ['KEU'], null],
    ['SDM', ['SDM'], null],
    ['Aset', ['AST'], null],
    ['Kecurangan', ['FRD'], null],
    ['Kepatuhan & Hukum', ['KPT', 'HKM'], null],
    ['Strategis dan reputasi', ['STR', 'REP'], null],
    ['Lingkungan dan bencana', ['OPR', 'K3'], null],
    ['Kategori buatan sendiri', [], null],
]);

it('only reports in test mode', function () {
    $audits = AuditLog::count();

    $this->artisan('rms:migrate-risk-taxonomy', ['--sheet' => $this->sheet])
        ->expectsOutputToContain('MODE UJI')
        ->expectsOutputToContain('Kategori lama: 2 risiko (1 usulan sistem, 1 dipilih orang).')
        ->expectsOutputToContain('Perlu dinilai ulang: 1 risiko.')
        ->assertSuccessful();

    $spreadsheet = IOFactory::load($this->sheet);
    $rows = $spreadsheet->getSheet(0)->toArray();
    $spreadsheet->disconnectWorksheets();

    expect($rows)->toHaveCount(3)
        ->and($rows[1][0])->toBe('DST-001')
        ->and($rows[1][9])->toBe('OPR')
        ->and($rows[1][10])->toBe('Distribusi')
        ->and($rows[2][9])->toBeEmpty()
        ->and($rows[2][8])->toContain('Kepatuhan')->toContain('Legal/Hukum')
        ->and($this->system->fresh()->risk_category_id)->toBe($this->leak->id)
        ->and($this->system->fresh()->needs_reassessment)->toBeFalse()
        ->and(RiskMigrationBatch::count())->toBe(0)
        ->and(AuditLog::count())->toBe($audits);

    $this->artisan('rms:migrate-risk-taxonomy', ['--sheet' => $this->sheet])->expectsOutputToContain('sudah ada')->assertFailed();
});

it('applies reviewed rows only, keeps old scores, and can be undone', function () {
    $this->artisan('rms:migrate-risk-taxonomy', ['--sheet' => $this->sheet])->assertSuccessful();
    fillMigrationSheet($this->sheet, ['DST-001' => ['L' => 'pemilik.risiko']]);

    $this->artisan('rms:migrate-risk-taxonomy', ['--decisions' => $this->sheet])->assertSuccessful();
    expect($this->system->fresh()->risk_category_id)->toBe($this->leak->id);

    $this->artisan('rms:migrate-risk-taxonomy', ['--decisions' => $this->sheet, '--by' => 'admin.risiko', '--execute' => true])->assertSuccessful();

    $operational = RiskCategory::firstWhere('code', 'OPR');
    $area = ProcessArea::firstWhere('name', 'Distribusi');
    $risk = $this->system->fresh();
    $assessment = $this->assessment->fresh();
    $item = RiskMigrationItem::firstWhere('risk_id', $risk->id);
    $audit = AuditLog::query()->where('auditable_type', 'risk')->where('auditable_id', $risk->id)->latest('id')->first();

    expect($risk->risk_category_id)->toBe($operational->id)
        ->and($risk->process_area_id)->toBe($area->id)
        ->and($risk->needs_reassessment)->toBeTrue()
        ->and($risk->status)->toBe(RiskStatus::Approved)
        ->and($assessment->risk_matrix_id)->toBe($this->oldMatrix->id)
        ->and($assessment->score(ScoreType::Inherent)->score)->toBe(9)
        ->and($item->reviewed_by)->toBe($this->owner->id)
        ->and($audit->username)->toBe('admin.risiko')
        ->and($audit->old_values['risk_category_id'])->toBe($this->leak->id)
        ->and($audit->new_values['risk_category_id'])->toBe($operational->id)
        ->and($this->person->fresh()->risk_category_id)->toBe($this->legal->id)
        ->and($this->closed->fresh()->risk_category_id)->toBe($this->leak->id);

    $batch = RiskMigrationBatch::sole();
    $this->artisan('rms:migrate-risk-taxonomy', ['--undo' => $batch->id])->expectsOutputToContain('Akan dikembalikan: 1')->assertSuccessful();
    expect($this->system->fresh()->risk_category_id)->toBe($operational->id);

    $this->artisan('rms:migrate-risk-taxonomy', ['--undo' => $batch->id, '--by' => 'admin.risiko', '--execute' => true])->assertSuccessful();
    $risk = $this->system->fresh();
    expect($risk->risk_category_id)->toBe($this->leak->id)
        ->and($risk->process_area_id)->toBeNull()
        ->and($risk->needs_reassessment)->toBeFalse()
        ->and($batch->fresh()->undone_by)->toBe($this->admin->id);

    $this->artisan('rms:migrate-risk-taxonomy', ['--undo' => $batch->id, '--by' => 'admin.risiko', '--execute' => true])->expectsOutputToContain('sudah pernah dibatalkan')->assertFailed();
});

it('refuses the whole sheet when a row is wrong', function (array $cells, string $message) {
    $this->artisan('rms:migrate-risk-taxonomy', ['--sheet' => $this->sheet])->assertSuccessful();
    fillMigrationSheet($this->sheet, ['DST-001' => ['L' => 'pemilik.risiko'], 'DST-002' => $cells]);

    $this->artisan('rms:migrate-risk-taxonomy', ['--decisions' => $this->sheet, '--by' => 'admin.risiko', '--execute' => true])
        ->expectsOutputToContain($message)
        ->assertFailed();

    expect($this->system->fresh()->risk_category_id)->toBe($this->leak->id)
        ->and(RiskMigrationBatch::count())->toBe(0);
})->with([
    'reviewer is not the owner' => [['J' => 'KPT', 'K' => 'Distribusi', 'L' => 'admin.risiko'], 'bukan Risk Owner'],
    'old category code' => [['J' => 'KH', 'K' => 'Distribusi', 'L' => 'pemilik.risiko'], 'tidak dikenal atau tidak aktif'],
    'area left empty' => [['J' => 'KPT', 'L' => 'pemilik.risiko'], 'area proses'],
]);

it('requires an authorised actor to execute', function (?string $by) {
    $this->artisan('rms:migrate-risk-taxonomy', array_filter(['--by' => $by, '--execute' => true]))->expectsOutputToContain('--by')->assertFailed();
    expect(RiskMigrationBatch::count())->toBe(0);
})->with([null, 'pemilik.risiko', 'tidak.ada']);

it('does not overwrite a category changed after the migration when undoing', function () {
    $this->artisan('rms:migrate-risk-taxonomy', ['--sheet' => $this->sheet])->assertSuccessful();
    fillMigrationSheet($this->sheet, ['DST-001' => ['L' => 'pemilik.risiko']]);
    $this->artisan('rms:migrate-risk-taxonomy', ['--decisions' => $this->sheet, '--by' => 'admin.risiko', '--execute' => true])->assertSuccessful();

    $asset = RiskCategory::firstWhere('code', 'AST');
    $this->system->fresh()->forceFill(['risk_category_id' => $asset->id])->save();

    $this->artisan('rms:migrate-risk-taxonomy', ['--undo' => RiskMigrationBatch::sole()->id, '--by' => 'admin.risiko', '--execute' => true])
        ->expectsOutputToContain('DST-001')
        ->assertSuccessful();
    expect($this->system->fresh()->risk_category_id)->toBe($asset->id);
});

it('filters the register and its export by the reassessment mark (FR-RR-07)', function () {
    $this->system->forceFill(['needs_reassessment' => true])->save();
    expect(Risk::count())->toBeGreaterThan(1);

    $this->actingAs($this->officer)->get(route('risks.index', ['reassessment' => '1']))
        ->assertInertia(fn (Assert $page) => $page->has('risks.data', 1)->where('risks.data.0.code', 'DST-001')->where('filters.reassessment', '1'));
    $this->actingAs($this->officer)->get(route('risks.index', ['reassessment' => 'x']))
        ->assertInertia(fn (Assert $page) => $page->where('risks.meta.total', Risk::query()->visibleTo($this->officer)->count()));

    $sheet = app(ExportRiskRegisterAction::class)->execute($this->officer, RiskFilters::fromInput('', '', '', '', '', '1'))->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(2)->and($sheet->getCell('B2')->getValue())->toBe('DST-001');
});

it('clears the mark only when an assessment with the active matrix is approved', function () {
    $this->artisan('rms:migrate-risk-taxonomy', ['--by' => 'admin.risiko', '--execute' => true])->assertSuccessful();
    expect($this->system->fresh()->needs_reassessment)->toBeTrue();

    $this->actingAs($this->officer)->get(route('risks.show', $this->system))
        ->assertInertia(fn (Assert $page) => $page->where('risk.needsReassessment', true)->where('assessments.0.matrix', 'Matriks lama'));
    $this->actingAs($this->officer)->get(route('risks.index', ['search' => 'DST-001']))
        ->assertInertia(fn (Assert $page) => $page->where('risks.data.0.needsReassessment', true));

    $next = RiskPeriod::factory()->create(['start_date' => '2027-04-01', 'end_date' => '2027-06-30']);
    $new = migrationAssessment($this, $this->system->fresh(), $next, AssessmentStatus::Draft);
    app(SubmitForApprovalAction::class)->execute($new, $this->officer);
    expect($this->system->fresh()->needs_reassessment)->toBeTrue();

    app(ApproveAction::class)->execute($new->fresh(), $this->owner);
    expect($this->system->fresh()->needs_reassessment)->toBeFalse();
});
