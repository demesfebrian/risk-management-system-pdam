<?php

declare(strict_types=1);

use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Actions\ExportRiskRegisterAction;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->subUnit = OrgUnit::factory()->create(['code' => 'DST-1', 'name' => 'Sub Bagian Jaringan', 'parent_id' => $this->unit->id, 'level' => OrgUnitLevel::SubBagian]);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->parentCategory = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS.01', 'name' => 'Kebocoran', 'parent_id' => $this->parentCategory->id]);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Petugas Distribusi']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Kepala Distribusi']);
});

function exportRisk(object $test, OrgUnit $unit, array $attributes = []): Risk
{
    $risk = Risk::factory()->create([
        'org_unit_id' => $unit->id,
        'risk_category_id' => $test->category->id,
        'owner_id' => $test->owner->id,
        'created_by' => $test->officer->id,
        ...$attributes,
    ]);
    $risk->causes()->create(['description' => 'Pipa berumur', 'position' => 1]);
    $risk->causes()->create(['description' => 'Tekanan tinggi', 'position' => 2]);
    $risk->impacts()->create(['description' => 'Kehilangan air', 'position' => 1]);

    return $risk;
}

function exportSheet(User $user, RiskFilters $filters = new RiskFilters()): Worksheet
{
    return app(ExportRiskRegisterAction::class)->execute($user, $filters)->getActiveSheet();
}

/**
 * @return list<string>
 */
function exportedCodes(Worksheet $sheet): array
{
    $codes = [];
    for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
        $codes[] = (string) $sheet->getCell('B'.$row)->getValue();
    }
    sort($codes);

    return $codes;
}

it('exports the register with one row per risk and readable columns (FR-RR-07)', function () {
    exportRisk($this, $this->unit, [
        'code' => 'DST-2027-001',
        'title' => 'Kebocoran pipa transmisi',
        'objective' => 'NRW turun 2%',
        'identified_at' => '2027-02-10',
    ]);

    $sheet = exportSheet($this->officer);

    expect($sheet->getTitle())->toBe('Register Risiko')
        ->and($sheet->getCell('B1')->getValue())->toBe('Kode')
        ->and($sheet->getCell('A2')->getValue())->toBe(1)
        ->and($sheet->getCell('B2')->getValue())->toBe('DST-2027-001')
        ->and($sheet->getCell('C2')->getValue())->toBe('Kebocoran pipa transmisi')
        ->and($sheet->getCell('E2')->getValue())->toBe('DST · Bagian Distribusi')
        ->and($sheet->getCell('F2')->getValue())->toBe('DS · Distribusi')
        ->and($sheet->getCell('G2')->getValue())->toBe('DS.01 · Kebocoran')
        ->and($sheet->getCell('H2')->getValue())->toBe('NRW turun 2%')
        ->and($sheet->getCell('I2')->getValue())->toBe("Pipa berumur\nTekanan tinggi")
        ->and($sheet->getCell('J2')->getValue())->toBe('Kehilangan air')
        ->and(Date::excelToDateTimeObject((float) $sheet->getCell('K2')->getValue())->format('Y-m-d'))->toBe('2027-02-10')
        ->and($sheet->getCell('K2')->getFormattedValue())->toBe('10/02/2027')
        ->and($sheet->getCell('L2')->getValue())->toBe('Kepala Distribusi')
        ->and($sheet->getCell('M2')->getValue())->toBe('Draft')
        ->and($sheet->getCell('N2')->getValue())->toBe('Petugas Distribusi')
        ->and($sheet->getAutoFilter()->getRange())->toBe('A1:P2');
});

it('only exports risks the user may see (FR-UM-06)', function () {
    exportRisk($this, $this->unit, ['code' => 'DST-2027-001']);
    exportRisk($this, $this->subUnit, ['code' => 'DST-1-2027-001']);
    exportRisk($this, $this->otherUnit, ['code' => 'KEU-2027-001']);

    expect(exportedCodes(exportSheet($this->officer)))->toBe(['DST-1-2027-001', 'DST-2027-001'])
        ->and(exportedCodes(exportSheet(userWithRole(Role::Spi))))->toBe(['DST-1-2027-001', 'DST-2027-001', 'KEU-2027-001']);
});

it('applies the same filters as the register list', function () {
    exportRisk($this, $this->unit, ['code' => 'DST-2027-001', 'title' => 'Kebocoran pipa']);
    exportRisk($this, $this->subUnit, ['code' => 'DST-1-2027-001', 'title' => 'Meter macet', 'status' => RiskStatus::Submitted]);
    exportRisk($this, $this->otherUnit, ['code' => 'KEU-2027-001', 'title' => 'Piutang macet']);
    $admin = userWithRole(Role::RiskAdmin);

    expect(exportedCodes(exportSheet($admin, new RiskFilters(search: 'macet'))))->toBe(['DST-1-2027-001', 'KEU-2027-001'])
        ->and(exportedCodes(exportSheet($admin, new RiskFilters(unitId: $this->unit->id))))->toBe(['DST-1-2027-001', 'DST-2027-001'])
        ->and(exportedCodes(exportSheet($admin, new RiskFilters(categoryId: $this->parentCategory->id))))->toHaveCount(3)
        ->and(exportedCodes(exportSheet($admin, new RiskFilters(status: RiskStatus::Submitted))))->toBe(['DST-1-2027-001']);
});

it('writes user text as plain strings so it is never run as a formula', function () {
    exportRisk($this, $this->unit, ['title' => '=HYPERLINK("http://contoh.test","klik")']);

    $cell = exportSheet($this->officer)->getCell('C2');

    expect($cell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($cell->getValue())->toBe('=HYPERLINK("http://contoh.test","klik")');
});

it('downloads the filtered register from the list page', function () {
    exportRisk($this, $this->unit, ['code' => 'DST-2027-001']);

    $this->actingAs($this->officer)->get(route('risks.export', ['status' => 'draft']))
        ->assertDownload('register-risiko-20270301-090000.xlsx');
});

it('ignores unknown filter values from the query string', function () {
    expect(RiskFilters::fromInput('  ', 'abc', '-1', 'unknown'))
        ->toEqual(new RiskFilters());
});
