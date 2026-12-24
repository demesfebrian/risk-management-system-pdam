<?php

declare(strict_types=1);

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\BuildRiskImportTemplateAction;
use App\Domain\Risks\Actions\RunRiskImportAction;
use App\Domain\Risks\Enums\RiskImportColumn;
use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Jobs\ProcessRiskImport;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));
    // Template menata gaya tiap baris yang diizinkan; batas kecil menjaga memori dan waktu tes.
    config(['rms.risk_import.max_rows' => 20]);

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->subUnit = OrgUnit::factory()->create(['code' => 'DST-1', 'name' => 'Sub Bagian Jaringan', 'parent_id' => $this->unit->id, 'level' => OrgUnitLevel::SubBagian]);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);
    $this->subCategory = RiskCategory::factory()->create(['code' => 'DS.01', 'name' => 'Kebocoran', 'parent_id' => $this->category->id]);

    $this->area = ProcessArea::factory()->create(['name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['username' => 'kepala.dst', 'name' => 'Kepala Distribusi']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->otherOwner = userWithRole(Role::RiskOwner, ['username' => 'kepala.keu']);
    $this->otherOwner->orgUnits()->attach($this->otherUnit);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return list<mixed>
 */
function importRow(array $overrides = []): array
{
    return array_values(array_merge([
        'unit' => 'DST',
        'category' => 'DS.01',
        'area' => 'Distribusi',
        'title' => 'Kebocoran pipa transmisi',
        'description' => '',
        'objective' => 'NRW turun 2%',
        'causes' => "Pipa berumur\nTekanan berlebih",
        'cause_types' => 'C',
        'impacts' => 'Kehilangan air',
        'owner' => 'kepala.dst',
        'date' => '10/02/2027',
    ], $overrides));
}

/**
 * @param  list<list<mixed>>  $rows
 */
function importFile(object $test, array $rows, ?Spreadsheet $spreadsheet = null): UploadedFile
{
    $spreadsheet ??= app(BuildRiskImportTemplateAction::class)->execute($test->officer);
    $sheet = $spreadsheet->getSheetByNameOrThrow('Register Risiko');

    foreach ($rows as $index => $row) {
        foreach ($row as $column => $value) {
            $coordinate = [$column + 1, $index + 2];
            is_string($value)
                ? $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING)
                : $sheet->setCellValue($coordinate, $value);
        }
    }

    $path = tempnam(sys_get_temp_dir(), 'rms').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);
    // Template berisi ribuan sel bergaya; tanpa dilepas, memori proses test menumpuk di antara kasus.
    $spreadsheet->disconnectWorksheets();
    $content = (string) file_get_contents($path);
    @unlink($path);

    return UploadedFile::fake()->createWithContent('register-awal.xlsx', $content);
}

function runImport(object $test, UploadedFile $file): TestResponse
{
    return $test->actingAs($test->officer)
        ->from(route('risks.import'))
        ->post(route('risks.import.store'), ['file' => $file]);
}

it('is available only to risk officers with a unit (FR-RR-05)', function (Role $role, int $status) {
    $user = userWithRole($role);
    $user->orgUnits()->attach($this->unit);

    $this->actingAs($user)->get(route('risks.import'))->assertStatus($status);
})->with([
    'Risk Officer' => [Role::RiskOfficer, 200],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Admin' => [Role::RiskAdmin, 403],
    'SPI' => [Role::Spi, 403],
    'Direksi' => [Role::Direksi, 403],
    'Super Admin' => [Role::SuperAdmin, 403],
]);

it('builds a template limited to the units and owners the officer may use', function () {
    $spreadsheet = app(BuildRiskImportTemplateAction::class)->execute($this->officer);

    expect($spreadsheet->getSheetNames())->toBe(['Register Risiko', 'Petunjuk', 'Unit', 'Kategori', 'Area Proses', 'Risk Owner']);

    $data = $spreadsheet->getSheetByNameOrThrow('Register Risiko');
    expect($data->getCell('A1')->getValue())->toBe('Kode Unit')
        ->and($data->getCell('K1')->getValue())->toBe('Tanggal Identifikasi')
        ->and($data->getDataValidation('A2')->getFormula1())->toBe("'Unit'!\$A\$2:\$A\$3");

    $units = $spreadsheet->getSheetByNameOrThrow('Unit')->rangeToArray('A2:A10', null, false, false);
    expect(array_filter(array_column($units, 0)))->toBe(['DST', 'DST-1']);

    $owners = $spreadsheet->getSheetByNameOrThrow('Risk Owner')->rangeToArray('A2:B10', null, false, false);
    expect(array_values(array_filter($owners, fn ($row) => $row[0] !== null)))->toBe([['DST', 'kepala.dst'], ['DST-1', 'kepala.dst']]);
    $spreadsheet->disconnectWorksheets();

    $this->actingAs($this->officer)->get(route('risks.import.template'))
        ->assertDownload('template-impor-risiko.xlsx');
});

it('imports every valid row as a draft risk through the queue', function () {
    $file = importFile($this, [
        importRow(),
        importRow([
            'unit' => 'dst-1',
            'category' => 'DS',
            'title' => 'Tekanan rendah di ujung jaringan',
            'causes' => "- Pompa booster rusak\n2. Pipa tersumbat\n",
            'owner' => 'KEPALA.DST',
            'date' => Date::PHPToExcel(CarbonImmutable::parse('2027-01-05')),
        ]),
    ]);

    $response = runImport($this, $file)->assertSessionHasNoErrors()->assertSessionMissing('import_report');

    $import = RiskImport::sole();
    $response->assertRedirect(route('risks.import', ['import' => $import->id]));
    expect($import->status)->toBe(RiskImportStatus::Completed)
        ->and($import->user_id)->toBe($this->officer->id)
        ->and($import->row_count)->toBe(2)
        ->and($import->created_codes)->toBe(['DST-2027-001', 'DST-1-2027-001'])
        ->and($import->payload)->toBeNull();

    $first = Risk::where('code', 'DST-2027-001')->sole();
    expect($first->status)->toBe(RiskStatus::Draft)
        ->and($first->risk_category_id)->toBe($this->subCategory->id)
        ->and($first->owner_id)->toBe($this->owner->id)
        ->and($first->created_by)->toBe($this->officer->id)
        ->and($first->objective)->toBe('NRW turun 2%')
        ->and($first->description)->toBeNull()
        ->and($first->identified_at->toDateString())->toBe('2027-02-10')
        ->and($first->causes->pluck('description')->all())->toBe(['Pipa berumur', 'Tekanan berlebih']);

    $second = Risk::where('code', 'DST-1-2027-001')->sole();
    expect($second->org_unit_id)->toBe($this->subUnit->id)
        ->and($second->identified_at->toDateString())->toBe('2027-01-05')
        ->and($second->causes->pluck('description')->all())->toBe(['Pompa booster rusak', 'Pipa tersumbat']);
});

it('saves nothing and reports each invalid row when any row is wrong', function (array $overrides, string $column) {
    $file = importFile($this, [importRow(), importRow($overrides)]);

    runImport($this, $file)->assertSessionHasNoErrors()->assertRedirect(route('risks.import'));
    $report = session('import_report');

    expect(Risk::count())->toBe(0)
        ->and(RiskImport::count())->toBe(0)
        ->and($report['checkedRows'])->toBe(2)
        ->and(collect($report['errors'])->contains(fn ($error) => $error['row'] === 3 && $error['column'] === $column))->toBeTrue()
        ->and(collect($report['errors'])->pluck('row')->unique()->all())->toBe([3]);

    $this->get(route('risks.import'))
        ->assertInertia(fn (Assert $page) => $page->where('report.checkedRows', 2));
})->with([
    'unit outside the officer scope' => [['unit' => 'KEU', 'owner' => 'kepala.keu'], 'Kode Unit'],
    'unknown category' => [['category' => 'XX'], 'Kode Kategori'],
    'owner of another unit' => [['owner' => 'kepala.keu'], 'Username Risk Owner'],
    'impossible date' => [['date' => '31/02/2027'], 'Tanggal Identifikasi'],
    'future date' => [['date' => '02/03/2027'], 'Tanggal Identifikasi'],
    'missing title' => [['title' => ''], 'Judul Risiko'],
    'missing impacts' => [['impacts' => ''], 'Dampak'],
    'too many causes' => [['causes' => implode("\n", range(1, 21))], 'Penyebab'],
    'missing process area' => [['area' => ''], 'Area Proses'],
    'unknown process area' => [['area' => 'Antah berantah'], 'Area Proses'],
    'missing cause type' => [['cause_types' => ''], 'Sifat Penyebab (C/UC)'],
    'invalid cause type' => [['cause_types' => 'X'], 'Sifat Penyebab (C/UC)'],
    'cause types not matching the causes' => [['cause_types' => "C\nUC\nC"], 'Sifat Penyebab (C/UC)'],
    'title too long' => [['title' => str_repeat('a', 256)], 'Judul Risiko'],
]);

it('rejects files that do not follow the template', function (Closure $makeFile, array $messages) {
    runImport($this, $makeFile($this))->assertSessionHasErrors(['file']);

    expect(session('errors')->first('file'))->toBeIn(array_map(fn (string $key) => __('risks.import.errors.'.$key), $messages))
        ->and(Risk::count())->toBe(0);
    expect(RiskImport::count())->toBe(0);
})->with([
    'changed header' => [function (object $test) {
        $spreadsheet = app(BuildRiskImportTemplateAction::class)->execute($test->officer);
        $spreadsheet->getSheetByNameOrThrow('Register Risiko')->setCellValue('D1', 'Nama Risiko');

        return importFile($test, [importRow()], $spreadsheet);
    }, ['wrong_template']],
    'template before the book revision' => [function () {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle('Register Risiko')->fromArray([
            array_map(fn (RiskImportColumn $column) => $column->label(), RiskImportColumn::legacyLayout()),
            ['DST', 'DS.01', 'Kebocoran pipa', '', '', 'Pipa berumur', 'Kehilangan air', 'kepala.dst', '10/02/2027'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'rms').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $content = (string) file_get_contents($path);
        @unlink($path);

        return UploadedFile::fake()->createWithContent('lama.xlsx', $content);
    }, ['old_template']],
    'no data rows' => [fn (object $test) => importFile($test, []), ['empty']],
    'not an Excel file' => [fn () => UploadedFile::fake()->createWithContent('data.xlsx', "%PDF-1.4\n"), ['file_type', 'unreadable']],
]);

it('rejects files with more rows than allowed', function () {
    config(['rms.risk_import.max_rows' => 2]);

    runImport($this, importFile($this, [importRow(), importRow(), importRow()]))
        ->assertSessionHasErrors(['file']);

    expect(session('errors')->first('file'))->toBe(__('risks.import.errors.too_many_rows', ['max' => 2]))
        ->and(Risk::count())->toBe(0);
});

it('re-checks the rows in the queue and saves nothing if one became invalid', function () {
    Queue::fake();
    runImport($this, importFile($this, [importRow(), importRow(['title' => 'Risiko kedua'])]));
    Queue::assertPushed(ProcessRiskImport::class);
    $import = RiskImport::sole();
    expect($import->status)->toBe(RiskImportStatus::Pending);

    $this->owner->forceFill(['status' => UserStatus::Inactive])->save();
    app(RunRiskImportAction::class)->execute($import);

    $import->refresh();
    expect($import->status)->toBe(RiskImportStatus::Failed)
        ->and($import->error)->toStartWith('Baris 2:')
        ->and($import->payload)->toBeNull()
        ->and(Risk::count())->toBe(0);
});

it('records the importing officer in the audit trail even without a session', function () {
    Queue::fake();
    runImport($this, importFile($this, [importRow()]));
    $import = RiskImport::sole();
    $import->forceFill(['ip_address' => '10.20.30.40'])->save();

    auth()->logout();
    app(RunRiskImportAction::class)->execute($import);
    app(RunRiskImportAction::class)->execute($import->fresh());

    $risk = Risk::sole();
    $log = AuditLog::where('auditable_type', 'risk')->where('auditable_id', $risk->id)->where('event', AuditEvent::Created)->sole();
    expect($log->user_id)->toBe($this->officer->id)
        ->and($log->ip_address)->toBe('10.20.30.40');
});

it('shows an import only to the officer who uploaded it', function () {
    Queue::fake();
    runImport($this, importFile($this, [importRow()]));
    $import = RiskImport::sole();

    $colleague = userWithRole(Role::RiskOfficer);
    $colleague->orgUnits()->attach($this->unit);

    expect($this->officer->can('view', $import))->toBeTrue()
        ->and($colleague->can('view', $import))->toBeFalse();
});


// Kolom di belakang tanggal: kesehatan masyarakat, kode SOP, rujukan, K/D inheren, K/D residual, pengendalian, desain, efektivitas.
function sopRow(array $overrides = []): array
{
    return [...importRow(), ...array_values(array_merge([
        'public_health' => '',
        'sop_code' => 'SOP-AMP-02',
        'sop_reference' => 'R-02.1',
        'inherent_l' => '3',
        'inherent_i' => '4',
        'residual_l' => '',
        'residual_i' => '',
        'controls' => "Survei wajib sebelum kredit\nPlafon bertahap",
        'designs' => 'A',
        'effectiveness' => '',
    ], $overrides))];
}

function runImportInPeriod(object $test, UploadedFile $file, ?int $periodId): TestResponse
{
    return $test->actingAs($test->officer)
        ->from(route('risks.import'))
        ->post(route('risks.import.store'), ['file' => $file, 'risk_period_id' => $periodId]);
}

describe('SOP link and initial assessment', function () {
    beforeEach(function () {
        app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
        $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027']);
    });

    it('stores the SOP link and creates a draft assessment with the inherent score and controls', function () {
        runImportInPeriod($this, importFile($this, [sopRow()]), $this->period->id)->assertSessionHasNoErrors();

        $risk = Risk::sole();
        $assessment = RiskAssessment::sole();
        $inherent = $assessment->score(ScoreType::Inherent);
        $residual = $assessment->score(ScoreType::Residual);

        expect($risk->sop_code)->toBe('SOP-AMP-02')
            ->and($risk->sop_reference)->toBe('R-02.1')
            ->and($assessment->risk_id)->toBe($risk->id)
            ->and($assessment->risk_period_id)->toBe($this->period->id)
            ->and($assessment->status)->toBe(AssessmentStatus::Draft)
            ->and($inherent->score)->toBe(12)
            ->and($residual->score)->toBe(12)
            ->and($residual->justification)->toBe(__('risks.import.residual_justification'))
            ->and($assessment->controls->pluck('name')->all())->toBe(['Survei wajib sebelum kredit', 'Plafon bertahap']);
    });

    it('uses the residual score from the file when given', function () {
        runImportInPeriod($this, importFile($this, [sopRow(['residual_l' => '2', 'residual_i' => '3'])]), $this->period->id);

        $assessment = RiskAssessment::sole();

        expect($assessment->score(ScoreType::Residual)->score)->toBe(6)
            ->and($assessment->score(ScoreType::Residual)->justification)->toBe(__('risks.import.assessment_justification'));
    });

    it('imports the SOP link without any assessment when no scores are given', function () {
        runImport($this, importFile($this, [sopRow(['inherent_l' => '', 'inherent_i' => '', 'controls' => '', 'designs' => ''])]))->assertSessionHasNoErrors();

        expect(Risk::sole()->sop_code)->toBe('SOP-AMP-02')->and(RiskAssessment::count())->toBe(0);
    });

    it('reports invalid scores and saves nothing', function (array $overrides, int $period, string $column) {
        runImportInPeriod($this, importFile($this, [sopRow(), sopRow($overrides)]), $period === -1 ? null : $this->period->id);
        $report = session('import_report');

        expect(Risk::count())->toBe(0)
            ->and(RiskAssessment::count())->toBe(0)
            ->and(collect($report['errors'])->contains(fn ($error) => $error['row'] === 3 && $error['column'] === $column))->toBeTrue();
    })->with([
        'score above the matrix' => [['inherent_l' => '6'], 0, 'Kemungkinan Inheren (K)'],
        'score not a number' => [['inherent_i' => 'tinggi'], 0, 'Dampak Inheren (D)'],
        'only one inherent value' => [['inherent_i' => ''], 0, 'Dampak Inheren (D)'],
        'residual without inherent' => [['inherent_l' => '', 'inherent_i' => '', 'residual_l' => '2', 'residual_i' => '2'], 0, 'Kemungkinan Inheren (K)'],
        'residual higher than inherent' => [['residual_l' => '4', 'residual_i' => '4'], 0, 'Kemungkinan Residual (K)'],
        'controls without scores' => [['inherent_l' => '', 'inherent_i' => ''], 0, 'Kemungkinan Inheren (K)'],
        'controls without design' => [['designs' => ''], 0, 'Desain Pengendalian (A/T)'],
        'design T marked effective' => [['designs' => "A\nT", 'effectiveness' => 'E'], 0, 'Efektivitas Pengendalian (E/KE/TE)'],
        'design T marked partially effective' => [['designs' => 'T', 'effectiveness' => 'KE'], 0, 'Efektivitas Pengendalian (E/KE/TE)'],
        'invalid public health answer' => [['public_health' => 'mungkin'], 0, 'Menyangkut Kesehatan Masyarakat'],
        'no period chosen' => [[], -1, 'Kemungkinan Inheren (K)'],
        'control line too long' => [['controls' => str_repeat('a', 256)], 0, 'Pengendalian'],
        'SOP code too long' => [['sop_code' => str_repeat('A', 51)], 0, 'Kode SOP'],
    ]);

    it('stores process area, cause types, public health and control design from the file', function () {
        runImportInPeriod($this, importFile($this, [sopRow(['public_health' => 'Ya', 'designs' => "A\nT", 'effectiveness' => "E\nTE"])]), $this->period->id)->assertSessionHasNoErrors();

        $risk = Risk::sole();
        expect($risk->process_area_id)->toBe($this->area->id)
            ->and($risk->public_health)->toBeTrue()
            ->and($risk->causes->pluck('controllability')->all())->toBe(['C', 'C'])
            ->and(RiskAssessment::sole()->controls->map(fn ($control) => [$control->design, $control->effectiveness])->all())
            ->toBe([[ControlDesign::Exists, ControlEffectiveness::Effective], [ControlDesign::Missing, ControlEffectiveness::Ineffective]]);
    });

    it('compares residual and inherent by matrix score, not by multiplication', function () {
        app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);

        // K1 x D5 bernilai 20 pada matriks buku, jadi lebih tinggi dari K4 x D3 (16) walau hasil kalinya 5 dan 12.
        runImportInPeriod($this, importFile($this, [sopRow(['inherent_l' => '4', 'inherent_i' => '3', 'residual_l' => '1', 'residual_i' => '5'])]), $this->period->id);

        expect(Risk::count())->toBe(0)
            ->and(session('import_report')['errors'][0]['message'])->toBe(__('risks.import.errors.residual_above_inherent'));
    });

    it('rejects a closed period', function () {
        $closed = RiskPeriod::factory()->closed()->create();

        runImportInPeriod($this, importFile($this, [sopRow()]), $closed->id)->assertSessionHasErrors(['risk_period_id']);

        expect(Risk::count())->toBe(0);
    });

    it('lists only open periods on the import page', function () {
        RiskPeriod::factory()->closed()->create(['name' => 'Periode lama']);

        $this->actingAs($this->officer)->get(route('risks.import'))
            ->assertInertia(fn (Assert $page) => $page->has('periods', 1)->where('periods.0.label', 'Triwulan I 2027'));
    });
});
