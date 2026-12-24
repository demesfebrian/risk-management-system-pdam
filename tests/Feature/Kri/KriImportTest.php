<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\BuildKriImportTemplateAction;
use App\Domain\Kri\Actions\ImportKriValuesAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Exceptions\KriImportFailedException;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Validation\KriImportValidator;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner);
    $this->owner->orgUnits()->attach($this->unit);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);

    $this->nrw = Kri::factory()->create(['code' => 'NRW', 'name' => 'Tingkat kehilangan air', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]);
    $this->sla = Kri::factory()->create(['code' => 'SLA', 'name' => 'Pengaduan selesai tepat waktu', 'unit' => '%', 'frequency' => KriFrequency::Quarterly, 'direction' => KriDirection::LowerWorse]);

    $this->nrwKri = importableKri($this->risk, $this->nrw, $this->officer, $this->owner, '25', '30');
});

function importableKri(Risk $risk, Kri $kri, User $maker, User $approver, ?string $yellow, ?string $red, bool $approve = true): RiskKri
{
    $riskKri = app(AssignKriAction::class)->execute($risk, $kri, $yellow, $red, $maker);

    if ($approve) {
        app(SubmitForApprovalAction::class)->execute($riskKri, $maker);
        app(ApproveAction::class)->execute($riskKri, $approver);
    }

    return $riskKri->refresh();
}

/**
 * @param  list<list<mixed>>  $rows
 */
function kriImportFile(User $user, array $rows, ?Spreadsheet $spreadsheet = null): UploadedFile
{
    $spreadsheet ??= app(BuildKriImportTemplateAction::class)->execute($user);
    $sheet = $spreadsheet->getSheetByNameOrThrow('Nilai KRI');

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
    $content = (string) file_get_contents($path);
    @unlink($path);

    return UploadedFile::fake()->createWithContent('nilai-kri.xlsx', $content);
}

function runKriImport(object $test, UploadedFile $file): TestResponse
{
    return $test->actingAs($test->officer)
        ->from(route('kri.import'))
        ->post(route('kri.import.store'), ['file' => $file]);
}

/**
 * Hasil impor dikirim lewat flash session ke halaman impor berikutnya.
 *
 * @return array<string, mixed>
 */
function kriImportResult(object $test): array
{
    $props = [];
    $test->get(route('kri.import'))->assertInertia(function (Assert $page) use (&$props) {
        $props = $page->toArray()['props'];
    });

    return $props;
}

it('is available only to makers with a unit (FR-KRI-03)', function (Role $role, int $status) {
    $user = userWithRole($role);
    $user->orgUnits()->attach($this->unit);

    $this->actingAs($user)->get(route('kri.import'))->assertStatus($status);
})->with([
    'Risk Officer' => [Role::RiskOfficer, 200],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Admin' => [Role::RiskAdmin, 403],
    'SPI' => [Role::Spi, 403],
    'Direksi' => [Role::Direksi, 403],
    'Super Admin' => [Role::SuperAdmin, 403],
]);

it('shows the import button on the KRI list only to makers', function () {
    $this->actingAs($this->officer)->get(route('kri.index'))->assertInertia(fn (Assert $page) => $page->where('can.import', true));
    $this->actingAs($this->owner)->get(route('kri.index'))->assertInertia(fn (Assert $page) => $page->where('can.import', false));
});

it('prefills the template with the approved risk KRIs in the officer scope only', function () {
    importableKri($this->risk, $this->sla, $this->officer, $this->owner, null, null, approve: false);

    $otherOwner = userWithRole(Role::RiskOwner);
    $otherOwner->orgUnits()->attach($this->otherUnit);
    $otherOfficer = userWithRole(Role::RiskOfficer);
    $otherOfficer->orgUnits()->attach($this->otherUnit);
    $otherRisk = Risk::factory()->create(['code' => 'KEU-2027-001', 'org_unit_id' => $this->otherUnit->id, 'owner_id' => $otherOwner->id, 'created_by' => $otherOfficer->id]);
    importableKri($otherRisk, $this->nrw, $otherOfficer, $otherOwner, '25', '30');

    $spreadsheet = app(BuildKriImportTemplateAction::class)->execute($this->officer);

    expect($spreadsheet->getSheetNames())->toBe(['Nilai KRI', 'Petunjuk', 'KRI Risiko']);

    $data = $spreadsheet->getSheetByNameOrThrow('Nilai KRI');
    expect($data->getCell('A1')->getValue())->toBe('Kode Risiko')
        ->and($data->getCell('A2')->getValue())->toBe('DST-2027-001')
        ->and($data->getCell('B2')->getValue())->toBe('NRW')
        ->and($data->getCell('A3')->getValue())->toBeNull();

    $reference = $spreadsheet->getSheetByNameOrThrow('KRI Risiko');
    expect($reference->getCell('H2')->getValue())->toBe('25')
        ->and($reference->getCell('I2')->getValue())->toBe('30');
});

it('saves every row, correcting existing periods, in one go (FR-KRI-03)', function () {
    app(RecordKriValueAction::class)->execute($this->nrwKri, CarbonImmutable::parse('2027-01-10'), '20', null, $this->officer);
    $slaKri = importableKri($this->risk, $this->sla, $this->officer, $this->owner, '95', '90');

    $file = kriImportFile($this->officer, [
        ['DST-2027-001', 'NRW', '15/01/2027', '26,5', 'Koreksi data meter induk'],
        ['DST-2027-001', 'NRW', Date::PHPToExcel(CarbonImmutable::parse('2027-02-01')), 31.25, ''],
        ['dst-2027-001', 'sla', '2027-01-31', '97', ''],
    ]);

    runKriImport($this, $file)->assertSessionHasNoErrors()->assertRedirect(route('kri.import'));
    $summary = kriImportResult($this)['summary'];

    expect($summary['created'])->toBe(2)
        ->and($summary['corrected'])->toBe(1)
        ->and(collect($summary['statuses'])->firstWhere('value', 'red')['count'])->toBe(1)
        ->and(__('kri.import.result.completed', ['count' => 3, 'created' => 2, 'corrected' => 1]))->toContain('3 nilai disimpan');

    $january = KriValue::query()->where('risk_kri_id', $this->nrwKri->id)->whereDate('period_start', '2027-01-01')->sole();
    expect($january->value)->toBe('26.5000')
        ->and($january->status)->toBe(KriStatus::Yellow)
        ->and($january->note)->toBe('Koreksi data meter induk');

    $february = KriValue::query()->where('risk_kri_id', $this->nrwKri->id)->whereDate('period_start', '2027-02-01')->sole();
    expect($february->status)->toBe(KriStatus::Red);

    expect(KriValue::query()->where('risk_kri_id', $slaKri->id)->sole()->status)->toBe(KriStatus::Green)
        ->and(AuditLog::query()->where('auditable_type', 'kri_value')->count())->toBe(4);
});

it('skips template rows that report nothing', function () {
    $file = kriImportFile($this->officer, [
        ['DST-2027-001', 'NRW', '', '', ''],
        ['DST-2027-001', 'NRW', '01/02/2027', '22', ''],
    ]);

    runKriImport($this, $file)->assertSessionHasNoErrors();
    $result = kriImportResult($this);

    expect($result['summary']['created'])->toBe(1)->and($result['report'])->toBeNull();
});

it('reports every invalid row and saves nothing', function () {
    $file = kriImportFile($this->officer, [
        ['DST-2027-001', 'NRW', '01/01/2027', '22', ''],
        ['DST-2027-001', 'NRW', '20/01/2027', '23', ''],
        ['DST-2027-001', 'NRW', '01/04/2027', '23', ''],
        ['DST-2027-001', 'NRW', '31/02/2027', '1.234,5', ''],
        ['DST-2027-001', 'SLA', '01/01/2027', '90', ''],
        ['DST-2027-001', 'NRW', '', '', 'Belum ada data'],
    ]);

    runKriImport($this, $file)->assertSessionHasNoErrors();
    $result = kriImportResult($this);

    expect($result['summary'])->toBeNull()
        ->and($result['report']['total'])->toBe(7);

    $messages = collect($result['report']['errors'])->map(fn (array $error): string => $error['row'].'|'.$error['column'].'|'.$error['message'])->all();

    expect($messages)->toContain('3|Tanggal Periode|Periode Jan 2027 sudah diisi di baris 2.')
        ->toContain('4|Tanggal Periode|Periode tersebut belum dimulai.')
        ->toContain('5|Tanggal Periode|Tanggal tidak valid. Gunakan format tanggal Excel atau DD/MM/YYYY.')
        ->toContain('5|Nilai|Nilai harus berupa angka, tanpa pemisah ribuan.')
        ->toContain('6|Kode KRI|KRI SLA tidak terpasang pada risiko DST-2027-001, belum disetujui, atau di luar unit Anda.')
        ->toContain('7|Tanggal Periode|Wajib diisi.')
        ->toContain('7|Nilai|Wajib diisi.');

    expect(KriValue::query()->count())->toBe(0);
});

it('rejects a file that does not follow the template', function () {
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->setTitle('Nilai KRI')->fromArray(['Risiko', 'KRI', 'Tanggal', 'Nilai', 'Catatan']);

    runKriImport($this, kriImportFile($this->officer, [['DST-2027-001', 'NRW', '01/01/2027', '22', '']], $spreadsheet))
        ->assertSessionHasErrors(['file']);
    expect(session('errors')->first('file'))->toContain('Judul kolom tidak sesuai template');

    expect(KriValue::query()->count())->toBe(0);
});

it('rolls back everything when a KRI is reopened for revision before saving', function () {
    $validated = app(KriImportValidator::class)->validate($this->officer, [
        ['row' => 2, 'values' => ['risk_code' => 'DST-2027-001', 'kri_code' => 'NRW', 'period_date' => '01/01/2027', 'value' => '22', 'note' => '']],
    ]);
    $this->nrwKri->forceFill(['status' => RiskKriStatus::Draft])->save();

    expect(fn () => app(ImportKriValuesAction::class)->execute($this->officer, $validated))
        ->toThrow(KriImportFailedException::class, 'Baris 2');

    expect(KriValue::query()->count())->toBe(0);
});

it('imports a value on the first local day of the period (FR-KRI-03)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-04-01 03:00', 'UTC'));

    runKriImport($this, kriImportFile($this->officer, [['DST-2027-001', 'NRW', '01/04/2027', '22', '']]))->assertSessionHasNoErrors();

    expect(kriImportResult($this)['report'])->toBeNull()
        ->and(KriValue::sole()->period_start->toDateString())->toBe('2027-04-01');
});
