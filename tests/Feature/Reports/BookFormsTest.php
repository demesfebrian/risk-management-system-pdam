<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Actions\BuildReportDocumentAction;
use App\Domain\Reports\Actions\BuildRiskMapReportAction;
use App\Domain\Reports\Actions\RenderPdfReportAction;
use App\Domain\Reports\Actions\RenderXlsxReportAction;
use App\Domain\Reports\Data\DashboardFilters;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-12-20 09:00', 'UTC'));

    $this->matrix = app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['code' => 'OPS', 'name' => 'Operasional', 'appetite' => 11]);
    $this->area = ProcessArea::factory()->create(['name' => 'Distribusi']);
    $this->otherArea = ProcessArea::factory()->create(['name' => 'Pelayanan pelanggan']);
    $this->first = RiskPeriod::factory()->create(['name' => 'Triwulan II 2027', 'start_date' => '2027-04-01', 'end_date' => '2027-06-30']);
    $this->second = RiskPeriod::factory()->create(['name' => 'Triwulan IV 2027', 'start_date' => '2027-10-01', 'end_date' => '2027-12-31']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi);
});

function bookRisk(object $test, string $code, ?ProcessArea $area = null, ?OrgUnit $unit = null): Risk
{
    return Risk::factory()->create([
        'code' => $code,
        'title' => 'Risiko '.$code,
        'org_unit_id' => ($unit ?? $test->unit)->id,
        'risk_category_id' => $test->category->id,
        'process_area_id' => ($area ?? $test->area)->id,
        'created_by' => $test->officer->id,
        'status' => RiskStatus::Approved,
    ]);
}

function bookAssessment(object $test, Risk $risk, RiskPeriod $period, array $inherent, array $residual, ?array $target = null, AssessmentStatus $status = AssessmentStatus::Approved): RiskAssessment
{
    $assessment = app(CreateRiskAssessmentAction::class)->execute($risk, $period, new RiskAssessmentData(
        inherent: new ScoreInput($inherent[0], $inherent[1], 'Riwayat kejadian'),
        residual: new ScoreInput($residual[0], $residual[1], 'Kontrol berjalan'),
        target: $target !== null ? new ScoreInput($target[0], $target[1], 'Setelah mitigasi') : null,
        controls: [],
        residualIncreaseReason: null,
    ), $test->officer);
    $assessment->forceFill(['status' => $status])->save();

    return $assessment;
}

function bookDocument(object $test, ReportType $type, array $filters = [], ?object $user = null): ReportDocument
{
    return app(BuildReportDocumentAction::class)->execute($type, $user ?? $test->direksi, ReportFilters::fromArray($filters));
}

/**
 * @return list<list<mixed>>
 */
function plainRows(ReportSection $section): array
{
    return array_map(fn (array $row): array => array_map(fn (mixed $value): mixed => $value instanceof ReportCell ? $value->value : $value, $row), $section->rows);
}

it('maps inherent, residual and target with the risk code in every cell (Formulir D.10)', function () {
    bookAssessment($this, bookRisk($this, 'DST-001'), $this->second, [5, 5], [4, 3], [2, 2]);
    bookAssessment($this, bookRisk($this, 'DST-002'), $this->second, [5, 5], [4, 3]);
    bookAssessment($this, bookRisk($this, 'KEU-001', unit: $this->otherUnit), $this->second, [5, 5], [1, 5], [1, 1]);
    bookAssessment($this, bookRisk($this, 'DST-003'), $this->second, [5, 5], [3, 3], status: AssessmentStatus::Submitted);

    $document = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id]);
    [$inherent, $residual, $target, $list] = $document->sections;
    $residualRows = plainRows($residual);

    // Baris pertama adalah kemungkinan 5, kolom pertama label kemungkinan.
    expect($residualRows)->toHaveCount(5)
        ->and(plainRows($inherent)[0][5])->toBe("25\nDST-001, DST-002, KEU-001")
        ->and($residualRows[1][3])->toBe("16\nDST-001, DST-002")
        ->and($residualRows[4][5])->toBe("20\nKEU-001")
        ->and($residualRows[0][1])->toBe('9')
        ->and(plainRows($target)[3][2])->toBe($this->matrix->scoreFor(2, 2)."\nDST-001")
        ->and($target->note)->toContain('1 risiko belum memiliki target')
        ->and($residual->note)->toContain($this->matrix->name)
        ->and(array_column($list->rows, 0))->toBe(['DST-001', 'DST-002', 'KEU-001'])
        ->and($list->note)->toContain('1 penilaian belum disetujui')
        ->and($document->signatures)->toBe([]);

    $unit = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id, 'unit_id' => $this->otherUnit->id]);
    expect(array_column($unit->sections[3]->rows, 0))->toBe(['KEU-001']);
});

it('shows a count and lists the codes below when a cell holds too many codes', function () {
    $count = BuildRiskMapReportAction::CODES_PER_CELL + 2;
    foreach (range(1, $count) as $i) {
        bookAssessment($this, bookRisk($this, sprintf('DST-%03d', $i)), $this->second, [5, 5], [4, 3]);
    }

    $document = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id]);

    // Peta inheren dan daftar kodenya, lalu peta residual dan daftar kodenya.
    [, , $residual, $codes] = $document->sections;
    expect(plainRows($residual)[1][3])->toBe("16\n".trans_choice('reports.map.total', $count, ['count' => $count]))
        ->and($codes->rows)->toHaveCount(1)
        ->and(array_slice($codes->rows[0], 0, 3))->toBe(['4 / 3', 16, $count])
        ->and(explode(', ', $codes->rows[0][3]))->toHaveCount($count);
});

it('puts every risk code in the cell of its own position for all 25 cells', function () {
    $position = [];
    foreach (range(1, 5) as $likelihood) {
        foreach (range(1, 5) as $impact) {
            $code = "DST-$likelihood$impact";
            $position[$code] = [$likelihood, $impact];
            bookAssessment($this, bookRisk($this, $code), $this->second, [5, 5], [$likelihood, $impact], [$likelihood, $impact]);
        }
    }

    $document = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id]);
    [$residual, $target] = array_values(array_filter($document->sections, fn (ReportSection $section): bool => in_array($section->title, [__('reports.map.residual'), __('reports.map.target')], true)));

    foreach ($position as $code => [$likelihood, $impact]) {
        $expected = $this->matrix->scoreFor($likelihood, $impact)."\n".$code;
        expect(plainRows($residual)[5 - $likelihood][$impact])->toBe($expected)
            ->and(plainRows($target)[5 - $likelihood][$impact])->toBe($expected);
    }
});

it('draws a separate map per matrix and names both', function () {
    bookAssessment($this, bookRisk($this, 'DST-001'), $this->second, [5, 5], [4, 3]);
    $old = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 5, 5);
    bookAssessment($this, bookRisk($this, 'DST-002'), $this->second, [5, 5], [4, 3])->forceFill(['risk_matrix_id' => $old->id])->save();

    $document = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id]);
    $matrix = collect($document->meta)->firstWhere('label', __('reports.fields.matrix'))['value'];

    // Dua set peta inheren, residual, dan target, daftar risiko, lalu catatan persetujuan.
    expect($document->sections)->toHaveCount(8)
        ->and($matrix)->toContain($this->matrix->name, 'Matriks lama', __('reports.mixed_matrices'));
});

it('monitors plans with the previous and current level (Formulir D.5)', function () {
    $down = bookRisk($this, 'DST-001');
    bookAssessment($this, $down, $this->first, [5, 5], [4, 3]);
    bookAssessment($this, $down, $this->second, [5, 5], [2, 2]);
    $treatment = RiskTreatment::factory()->status(TreatmentStatus::Approved)->create([
        'risk_id' => $down->id, 'action_plan' => 'Ganti pipa', 'expected_output' => 'Pipa baru 500 m',
        'start_date' => '2027-07-01', 'due_date' => '2027-12-31', 'progress' => 60,
    ]);
    $treatment->progressUpdates()->make(['progress' => 60, 'note' => 'Berjalan', 'realization' => 'Terpasang 300 m', 'obstacles' => 'Izin galian terlambat', 'follow_up' => 'Surat ke dinas'])
        ->forceFill(['status' => TreatmentStatus::Approved, 'created_by' => $this->officer->id])->save();

    $up = bookRisk($this, 'DST-002');
    bookAssessment($this, $up, $this->first, [5, 5], [2, 2]);
    bookAssessment($this, $up, $this->second, [5, 5], [4, 3]);

    $same = bookRisk($this, 'DST-003');
    bookAssessment($this, $same, $this->first, [5, 5], [2, 2]);
    bookAssessment($this, $same, $this->second, [5, 5], [2, 2]);

    $document = bookDocument($this, ReportType::RiskMonitoring, ['from' => '2027-07-01', 'to' => '2027-12-31']);
    $rows = plainRows($document->sections[0]);

    expect($document->sections[0]->columns)->toHaveCount(12)
        ->and(array_column($rows, 0))->toBe(['DST-001', 'DST-002', 'DST-003'])
        ->and(array_column($rows, 9))->toBe(['Turun', 'Naik', 'Tetap'])
        ->and($rows[0][1])->toBe('Ganti pipa')
        ->and($rows[0][2])->toBe('Pipa baru 500 m')
        ->and($rows[0][3])->toBe('100% pada 31/12/2027')
        ->and($rows[0][4])->toBe("60%\nTerpasang 300 m")
        ->and($rows[0][5])->toBe('01/07/2027 - 31/12/2027')
        ->and($rows[0][7])->toBe("16 Tinggi\nTriwulan II 2027")
        ->and($rows[0][8])->toEndWith('Triwulan IV 2027')
        ->and($rows[0][10])->toBe('Izin galian terlambat')
        ->and($rows[0][11])->toBe('Surat ke dinas')
        ->and($rows[1][1])->toBe(__('reports.monitoring.no_plan'));
});

it('monitors a single quarter against the last assessment before it (Formulir D.5)', function () {
    $risk = bookRisk($this, 'DST-001');
    bookAssessment($this, $risk, $this->first, [5, 5], [4, 3]);
    bookAssessment($this, $risk, $this->second, [5, 5], [2, 2]);

    $quarter = fn (string $from, string $to): array => plainRows(bookDocument($this, ReportType::RiskMonitoring, ['from' => $from, 'to' => $to])->sections[0])[0];
    $second = $quarter('2027-04-01', '2027-06-30');
    $fourth = $quarter('2027-10-01', '2027-12-31');

    expect($second[7])->toBe('Belum ada')
        ->and($second[8])->toEndWith('Triwulan II 2027')
        ->and($fourth[7])->toEndWith('Triwulan II 2027')
        ->and($fourth[8])->toEndWith('Triwulan IV 2027')
        ->and($fourth[9])->toBe('Turun');

    foreach (['id', 'en'] as $locale) {
        foreach (range(1, 4) as $number) {
            expect(trans()->hasForLocale('reports.presets.quarter_'.$number, $locale))->toBeTrue();
        }
    }
});

it('writes that no previous level exists instead of borrowing another assessment', function () {
    $risk = bookRisk($this, 'DST-001');
    bookAssessment($this, $risk, $this->first, [5, 5], [4, 3]);

    $annual = fn (): array => plainRows(bookDocument($this, ReportType::RiskMonitoring, ['from' => '2027-01-01', 'to' => '2027-12-31'])->sections[0])[0];

    expect([$annual()[7], $annual()[9]])->toBe(['Belum ada', null]);

    bookAssessment($this, $risk, $this->second, [5, 5], [2, 2]);
    expect([$annual()[7], $annual()[9]])->toBe(['Belum ada', null])
        ->and($annual()[8])->toEndWith('Triwulan IV 2027');
});

it('never derives a direction from two different matrices', function () {
    $risk = bookRisk($this, 'DST-001');
    $old = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 5, 5);
    bookAssessment($this, $risk, $this->first, [5, 5], [4, 3])->forceFill(['risk_matrix_id' => $old->id])->save();
    bookAssessment($this, $risk, $this->second, [5, 5], [2, 2]);

    $document = bookDocument($this, ReportType::RiskMonitoring, ['from' => '2027-07-01', 'to' => '2027-12-31']);

    expect(plainRows($document->sections[0])[0][9])->toBe(__('reports.monitoring.directions.different_matrix'))
        ->and(collect($document->meta)->firstWhere('label', __('reports.fields.matrix'))['value'])->toContain('Matriks lama');
});

it('limits both forms to the units of the user', function () {
    bookAssessment($this, bookRisk($this, 'DST-001'), $this->second, [5, 5], [4, 3]);
    bookAssessment($this, bookRisk($this, 'KEU-001', unit: $this->otherUnit), $this->second, [5, 5], [4, 3]);

    $map = bookDocument($this, ReportType::RiskMap, ['period_id' => $this->second->id], $this->officer);
    $monitoring = bookDocument($this, ReportType::RiskMonitoring, ['from' => '2027-07-01', 'to' => '2027-12-31'], $this->officer);

    expect(array_column($map->sections[3]->rows, 0))->toBe(['DST-001'])
        ->and(array_column($monitoring->sections[0]->rows, 0))->toBe(['DST-001']);
});

it('shows the same score in the detail page, dashboard, PDF and Excel', function (array $position, int $score, string $level) {
    $assessment = bookAssessment($this, bookRisk($this, 'DST-001'), $this->second, [5, 5], $position, $position);
    $filters = ['period_id' => $this->second->id];

    $this->actingAs($this->direksi)->get(route('assessments.show', $assessment))
        ->assertInertia(fn (Assert $page) => $page->where('assessment.matrix', $this->matrix->name));
    $this->get(route('risks.show', $assessment->risk_id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assessments.0.scores.residual.score', $score)
            ->where('assessments.0.scores.residual.level', $level));
    $this->get(route('dashboard', ['period' => $this->second->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('data.topRisks.0.residual.score', $score)
            ->where('data.topRisks.0.residual.level', $level)
            ->where('data.matrix.cells.'.$position[0].':'.$position[1].'.score', $score)
            ->where('data.targetCells.'.$position[0].':'.$position[1], 1));

    $register = bookDocument($this, ReportType::RiskRegister, $filters);
    $map = bookDocument($this, ReportType::RiskMap, $filters);
    expect([$register->sections[0]->rows[0][10], $register->sections[0]->rows[0][15]])->toBe([$score, $this->matrix->name])
        ->and($map->sections[3]->rows[0][7])->toBe($score);

    // PDF dirender dari dokumen yang sama; isi teksnya diperiksa pada HTML sebelum dipadatkan DomPDF.
    $html = view('reports.pdf', ['document' => $map, 'organization' => 'Uji'])->render();
    expect($html)->toContain($score."\nDST-001")
        ->and(str_starts_with(app(RenderPdfReportAction::class)->execute($map), '%PDF'))->toBeTrue();

    $file = tempnam(sys_get_temp_dir(), 'rms-test-');
    file_put_contents($file, app(RenderXlsxReportAction::class)->execute($register));
    $sheet = IOFactory::load($file)->getSheet(1);
    @unlink($file);
    expect((int) $sheet->getCell('K2')->getValue())->toBe($score);
})->with([
    'K4 x D3' => [[4, 3], 16, 'Tinggi'],
    'K1 x D5' => [[1, 5], 20, 'Sangat Tinggi'],
    'K5 x D1' => [[5, 1], 9, 'Rendah'],
]);

it('filters the dashboard, register, export and reports by process area', function () {
    bookAssessment($this, bookRisk($this, 'DST-001'), $this->second, [5, 5], [4, 3]);
    bookAssessment($this, bookRisk($this, 'DST-002', $this->otherArea), $this->second, [5, 5], [2, 2]);

    $all = app(BuildDashboardAction::class)->execute($this->direksi, new DashboardFilters($this->second->id));
    $filtered = app(BuildDashboardAction::class)->execute($this->direksi, DashboardFilters::fromInput((string) $this->second->id, '', '', (string) $this->area->id));

    expect(array_map(fn (array $row): array => [$row['area']->name, $row['count'], $row['above']], $all->processAreas))
        ->toBe([['Distribusi', 1, 1], ['Pelayanan pelanggan', 1, 0]])
        ->and($filtered->assessedCount)->toBe(1)
        ->and(Risk::query()->filtered(new RiskFilters(processAreaId: $this->otherArea->id))->pluck('code')->all())->toBe(['DST-002'])
        ->and(array_column(bookDocument($this, ReportType::RiskRegister, ['period_id' => $this->second->id, 'process_area_id' => $this->area->id])->sections[0]->rows, 1))->toBe(['DST-001']);

    $this->actingAs($this->direksi)->get(route('risks.index', ['process_area' => $this->area->id]))
        ->assertInertia(fn (Assert $page) => $page->has('risks.data', 1)->where('risks.data.0.processArea', 'Distribusi')->has('options.processAreas', 2));
});

it('shows the matrix a past period was assessed with instead of the active one', function () {
    $old = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 5, 5);
    bookAssessment($this, bookRisk($this, 'DST-001'), $this->first, [5, 5], [4, 3])->forceFill(['risk_matrix_id' => $old->id])->save();

    $data = app(BuildDashboardAction::class)->execute($this->direksi, new DashboardFilters($this->first->id));

    expect($data->matrix->name)->toBe('Matriks lama')
        ->and($data->otherMatrixCount)->toBe(0);

    $this->actingAs($this->direksi)->get(route('dashboard', ['period' => $this->first->id]))
        ->assertInertia(fn (Assert $page) => $page->where('data.previousMatrix', true)->where('data.matrix.name', 'Matriks lama'));
});

it('counts KRIs per signal for the last twelve months', function () {
    $risk = bookRisk($this, 'DST-001');
    $assign = function (string $code, KriFrequency $frequency) use ($risk) {
        $riskKri = app(AssignKriAction::class)->execute($risk, Kri::factory()->create(['code' => $code, 'frequency' => $frequency, 'direction' => KriDirection::HigherWorse]), '25', '30', $this->officer);
        $riskKri->forceFill(['status' => RiskKriStatus::Approved])->save();

        return $riskKri;
    };
    $monthly = $assign('K1', KriFrequency::Monthly);
    $quarterly = $assign('K2', KriFrequency::Quarterly);
    app(RecordKriValueAction::class)->execute($monthly, CarbonImmutable::parse('2027-11-01'), '35', null, $this->officer);
    app(RecordKriValueAction::class)->execute($monthly, CarbonImmutable::parse('2027-12-01'), '10', null, $this->officer);
    app(RecordKriValueAction::class)->execute($quarterly, CarbonImmutable::parse('2027-10-01'), '27', null, $this->officer);

    $trend = app(BuildDashboardAction::class)->execute($this->direksi, new DashboardFilters())->kriTrend;
    $signals = fn (int $index): array => [$trend[$index]['green'], $trend[$index]['yellow'], $trend[$index]['red']];

    expect($trend)->toHaveCount(BuildDashboardAction::TREND_MONTHS)
        ->and($trend[0]['month']->format('Y-m'))->toBe('2027-01')
        ->and($signals(8))->toBe([0, 0, 0])
        ->and($signals(9))->toBe([0, 1, 0])
        ->and($signals(10))->toBe([0, 1, 1])
        ->and($signals(11))->toBe([1, 1, 0]);
});
