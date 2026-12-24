<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Notifications\Notifications\ReportReadyNotification;
use App\Domain\Reports\Actions\BuildReportDocumentAction;
use App\Domain\Reports\Actions\GenerateReportAction;
use App\Domain\Reports\Actions\RenderXlsxReportAction;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Jobs\GenerateReport;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RequestRevisionAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Http\Presenters\Navigation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    Storage::fake('reports');
    $this->travelTo(CarbonImmutable::parse('2027-03-20 09:00', 'UTC'));

    $this->matrix = app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['code' => 'DS', 'name' => 'Distribusi', 'appetite' => 10]);
    $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027', 'start_date' => '2027-01-01', 'end_date' => '2027-03-31']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi);
    $this->owner = userWithRole(Role::RiskOwner);
    $this->owner->orgUnits()->attach($this->unit);
});

function reportRisk(object $test, string $code, ?OrgUnit $unit = null, RiskStatus $status = RiskStatus::Approved): Risk
{
    return Risk::factory()->create([
        'code' => $code,
        'title' => 'Risiko '.$code,
        'org_unit_id' => ($unit ?? $test->unit)->id,
        'risk_category_id' => $test->category->id,
        'created_by' => $test->officer->id,
        'status' => $status,
    ]);
}

function reportAssessment(object $test, Risk $risk, array $inherent, array $residual, AssessmentStatus $status = AssessmentStatus::Approved): void
{
    $data = new RiskAssessmentData(
        inherent: new ScoreInput($inherent[0], $inherent[1], 'Riwayat kejadian'),
        residual: new ScoreInput($residual[0], $residual[1], 'Kontrol berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    );

    app(CreateRiskAssessmentAction::class)->execute($risk, $test->period, $data, $test->officer)
        ->forceFill(['status' => $status])->save();
}

function reportDocument(object $test, ReportType $type, User $user, array $filters = []): ReportDocument
{
    return app(BuildReportDocumentAction::class)->execute($type, $user, ReportFilters::fromArray([
        'period_id' => $test->period->id,
        ...$filters,
    ]));
}

function sectionValues(ReportSection $section, int $column): array
{
    return array_map(function (array $row) use ($column): mixed {
        $value = $row[$column];

        return $value instanceof ReportCell ? $value->value : $value;
    }, $section->rows);
}

it('lets every role that can view risks open the reports page, but not Super Admin (FR-RP-05)', function () {
    foreach ([Role::RiskOfficer, Role::RiskOwner, Role::RiskAdmin, Role::Direksi, Role::DewanPengawas, Role::Spi] as $role) {
        $this->actingAs(userWithRole($role))->get(route('reports.index'))->assertOk();
    }

    $this->actingAs(userWithRole(Role::SuperAdmin))->get(route('reports.index'))->assertForbidden();

    $routes = fn (User $user): array => collect(Navigation::visibleSections($user))->flatMap(fn (array $section) => array_column($section['items'], 'route'))->all();

    expect($routes($this->officer))->toContain('reports.index')
        ->and($routes(userWithRole(Role::SuperAdmin)))->not->toContain('reports.index');
});

/**
 * @param  array<string, string>  $data
 */
function requestReport(object $test, array $data, ?object $user = null): \Illuminate\Testing\TestResponse
{
    return $test->actingAs($user ?? $test->officer)->post(route('reports.store'), [
        'type' => 'risk_profile',
        'format' => 'pdf',
        'period' => '',
        'unit' => '',
        'category' => '',
        'from' => '2027-01-01',
        'to' => '2027-03-20',
        ...$data,
    ]);
}

it('shows the report form with defaults and the user history', function () {
    Queue::fake();
    requestReport($this, ['type' => 'kri']);

    $this->actingAs($this->officer)->get(route('reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/index')
            ->where('values.type', 'risk_profile')
            ->where('values.from', '2027-01-01')
            ->where('reports.0.type', ReportType::Kri->label())
            ->where('reports.0.downloadUrl', null)
            ->where('polling', true));

    $this->actingAs($this->direksi)->get(route('reports.index'))
        ->assertInertia(fn (Assert $page) => $page->has('reports', 0)->where('polling', false));
});

it('queues the report instead of building it during the request (NFR-01)', function () {
    Queue::fake();

    requestReport($this, ['type' => 'risk_register', 'format' => 'xlsx', 'period' => (string) $this->period->id])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('reports.queued'));

    $report = GeneratedReport::sole();

    expect($report->status)->toBe(ReportStatus::Pending)
        ->and($report->format)->toBe(ReportFormat::Xlsx)
        ->and($report->filters)->toMatchArray(['period_id' => $this->period->id, 'unit_id' => null]);

    Queue::assertPushed(GenerateReport::class, fn (GenerateReport $job): bool => $job->reportId === $report->id);
});

it('limits the number of reports a user can have in the queue', function () {
    Queue::fake();
    foreach (range(1, (int) config('rms.reports.max_pending')) as $i) {
        requestReport($this, ['type' => 'kri'])->assertSessionHasNoErrors();
    }

    requestReport($this, ['type' => 'kri'])->assertSessionHasErrors('type');

    expect(GeneratedReport::count())->toBe((int) config('rms.reports.max_pending'));
});

it('validates the filters each report type needs', function () {
    Queue::fake();
    requestReport($this, ['type' => 'risk_register'])->assertSessionHasErrors(['period']);
    requestReport($this, ['type' => 'loss_events', 'from' => '2027-03-01', 'to' => '2027-02-01'])->assertSessionHasErrors(['to']);
    requestReport($this, ['type' => 'kri', 'unit' => (string) $this->otherUnit->id])->assertSessionHasErrors(['unit']);
    requestReport($this, ['type' => 'nope'])->assertSessionHasErrors(['type']);
    requestReport($this, ['type' => 'kri'], userWithRole(Role::SuperAdmin))->assertForbidden();

    expect(GeneratedReport::count())->toBe(0);
});

it('builds the risk register from approved risks with the period scores, within the unit scope', function () {
    reportAssessment($this, reportRisk($this, 'DST-001'), [4, 4], [3, 4]);
    reportAssessment($this, reportRisk($this, 'DST-002'), [3, 3], [2, 2], AssessmentStatus::Draft);
    reportRisk($this, 'DST-003', status: RiskStatus::Draft);
    reportAssessment($this, reportRisk($this, 'KEU-001', $this->otherUnit), [2, 2], [1, 1]);

    $section = reportDocument($this, ReportType::RiskRegister, $this->officer)->sections[0];

    expect(sectionValues($section, 1))->toBe(['DST-001', 'DST-002'])
        ->and(sectionValues($section, 8))->toBe([16, null])
        ->and(sectionValues($section, 10))->toBe([12, null])
        ->and(sectionValues($section, 13))->toBe([__('reports.yes'), null])
        ->and(sectionValues(reportDocument($this, ReportType::RiskRegister, $this->direksi)->sections[0], 1))->toBe(['DST-001', 'DST-002', 'KEU-001']);
});

it('builds the risk profile from the same figures as the dashboard', function () {
    reportAssessment($this, reportRisk($this, 'DST-001'), [4, 5], [3, 4]);
    reportAssessment($this, reportRisk($this, 'DST-002'), [2, 2], [1, 1]);

    $document = reportDocument($this, ReportType::RiskProfile, $this->direksi);
    $titles = array_map(fn (ReportSection $section): string => $section->title, $document->sections);
    $inherent = $document->sections[1];

    expect($document->sections[0]->rows[0])->toBe([__('dashboard.tiles.assessed'), '2'])
        ->and($document->sections[0]->rows[1])->toBe([__('dashboard.tiles.above_appetite'), '1'])
        ->and($titles)->toContain(__('dashboard.top.title'))
        // Baris pertama heat map adalah kemungkinan 5; kemungkinan 4 x dampak 5 ada di baris kedua, kolom keenam.
        ->and($inherent->rows[1][5]->value)->toBe(1)
        ->and($inherent->rows[0][5]->value)->toBeNull();
});

it('reports approved action plans with their monitoring status and a unit summary', function () {
    $risk = reportRisk($this, 'DST-001');
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-06-30', 'progress' => 40]);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'due_date' => '2027-03-10']);
    RiskTreatment::factory()->status(TreatmentStatus::Submitted)->create(['risk_id' => $risk->id]);

    [$summary, $list] = reportDocument($this, ReportType::TreatmentStatus, $this->officer)->sections;

    expect($list->rows)->toHaveCount(2)
        ->and(sectionValues($list, 11))->toBe([__('treatments.progress_status.overdue'), __('treatments.progress_status.on_track')])
        ->and($summary->rows)->toBe([['Bagian Distribusi', 1, 0, 1, 0, 2]])
        ->and($summary->footer)->toBe([__('reports.columns.total'), 1, 0, 1, 0, 2]);
});

it('reports approved KRIs with the latest value and a trend of recent periods', function () {
    $risk = reportRisk($this, 'DST-001');
    $kri = Kri::factory()->create(['code' => 'NRW', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]);
    $riskKri = app(AssignKriAction::class)->execute($risk, $kri, '25', '30', $this->officer);
    $riskKri->forceFill(['status' => RiskKriStatus::Approved])->save();

    foreach (range(1, 8) as $i) {
        $month = CarbonImmutable::parse('2026-07-01')->addMonths($i);
        app(RecordKriValueAction::class)->execute($riskKri, $month, (string) (20 + $i), null, $this->officer);
    }

    [$counts, $list, $trend] = reportDocument($this, ReportType::Kri, $this->officer)->sections;

    expect($list->rows[0][10])->toBe('28.0000')
        ->and($list->rows[0][12])->toBe(__('kri.statuses.yellow'))
        ->and($list->rows[0][13])->toBe($risk->owner->name)
        ->and($trend->rows)->toHaveCount((int) config('rms.reports.kri_trend_periods'))
        ->and($trend->rows[count($trend->rows) - 1][3])->toBe('28.0000')
        ->and($counts->rows[1])->toBe([__('dashboard.kri.status.yellow'), 1]);
});

it('reports verified loss events in the date range with exact totals', function () {
    $base = ['org_unit_id' => $this->unit->id, 'risk_category_id' => $this->category->id];
    Incident::factory()->status(IncidentStatus::Approved)->create([...$base, 'code' => 'INS-1', 'occurred_at' => '2027-02-01', 'occurred_time' => '14:30', 'actual_loss' => '1000000.10', 'net_loss' => '900000.10']);
    Incident::factory()->status(IncidentStatus::Closed)->create([...$base, 'code' => 'INS-2', 'occurred_at' => '2027-03-01', 'actual_loss' => '2000000.20', 'net_loss' => '1500000.20']);
    Incident::factory()->status(IncidentStatus::Submitted)->create([...$base, 'code' => 'INS-3', 'occurred_at' => '2027-03-02']);
    Incident::factory()->status(IncidentStatus::Approved)->create([...$base, 'code' => 'INS-4', 'occurred_at' => '2026-12-31']);

    [$byType, $list] = reportDocument($this, ReportType::LossEvents, $this->officer, ['from' => '2027-01-01', 'to' => '2027-03-31'])->sections;

    expect(sectionValues($list, 1))->toBe(['INS-1', 'INS-2'])
        ->and(sectionValues($list, 3))->toBe(['14:30', null])
        ->and($list->footer)->toHaveCount(count($list->columns))
        ->and(array_slice($list->footer, -3))->toBe(['3000000.30', '10000000.00', '2400000.30'])
        ->and(array_sum(sectionValues($byType, 1)))->toBe(2);
});

it('generates PDF and Excel files, notifies the requester and lets only them download (FR-RP-05)', function (ReportFormat $format) {
    Notification::fake();
    reportAssessment($this, reportRisk($this, 'DST-001'), [4, 4], [3, 4]);

    requestReport($this, ['type' => 'risk_profile', 'format' => $format->value, 'period' => (string) $this->period->id])
        ->assertSessionHasNoErrors();

    $report = GeneratedReport::sole();
    $contents = Storage::disk('reports')->get((string) $report->path);

    expect($report->status)->toBe(ReportStatus::Completed)
        ->and($report->file_name)->toBe('profil-risiko-20270320-1600.'.$format->value)
        ->and($report->size)->toBe(strlen((string) $contents));

    if ($format === ReportFormat::Pdf) {
        expect(str_starts_with((string) $contents, '%PDF'))->toBeTrue();
    } else {
        $file = tempnam(sys_get_temp_dir(), 'rms-test-');
        file_put_contents($file, $contents);
        $book = IOFactory::load($file);
        @unlink($file);

        expect($book->getSheet(0)->getCell('A2')->getValue())->toBe(ReportType::RiskProfile->label())
            ->and($book->getSheetCount())->toBe(count(reportDocument($this, ReportType::RiskProfile, $this->officer)->sections) + 1);
    }

    Notification::assertSentTo($this->officer, ReportReadyNotification::class);

    $this->actingAs($this->officer)->get(route('reports.download', $report))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload($report->file_name);

    $this->actingAs($this->direksi)->get(route('reports.download', $report))->assertForbidden();
})->with([ReportFormat::Pdf, ReportFormat::Xlsx]);

it('fails the report when the requester lost access while it was queued', function () {
    Queue::fake();
    requestReport($this, ['type' => 'kri'])->assertSessionHasNoErrors();
    $report = GeneratedReport::sole();

    $this->officer->syncRoles([]);
    (new GenerateReport($report->id))->handle(app(GenerateReportAction::class));

    expect($report->fresh()->status)->toBe(ReportStatus::Failed)
        ->and($report->fresh()->path)->toBeNull();
});

it('writes text cells as strings so spreadsheet formulas are never executed', function () {
    $document = new ReportDocument(ReportType::Kri, 'Uji', [], [
        new ReportSection('Data', [new ReportColumn('Teks')], [['=HYPERLINK("http://contoh")']]),
    ]);

    $file = tempnam(sys_get_temp_dir(), 'rms-test-');
    file_put_contents($file, app(RenderXlsxReportAction::class)->execute($document));
    $cell = IOFactory::load($file)->getSheet(1)->getCell('A2');
    @unlink($file);

    expect($cell->getDataType())->toBe('s')
        ->and($cell->getValue())->toBe('=HYPERLINK("http://contoh")');
});

it('prunes report files after the retention period', function () {
    Storage::disk('reports')->put('1/lama.pdf', 'x');
    Storage::disk('reports')->put('1/baru.pdf', 'x');
    $old = GeneratedReport::create(['user_id' => $this->officer->id, 'type' => ReportType::Kri, 'format' => ReportFormat::Pdf, 'filters' => [], 'status' => ReportStatus::Completed, 'disk' => 'reports', 'path' => '1/lama.pdf']);
    $old->forceFill(['created_at' => now()->subDays((int) config('rms.reports.retention_days') + 1)])->save();
    GeneratedReport::create(['user_id' => $this->officer->id, 'type' => ReportType::Kri, 'format' => ReportFormat::Pdf, 'filters' => [], 'status' => ReportStatus::Completed, 'disk' => 'reports', 'path' => '1/baru.pdf']);

    $this->artisan('model:prune', ['--model' => [GeneratedReport::class]])->assertSuccessful();

    expect(GeneratedReport::pluck('path')->all())->toBe(['1/baru.pdf'])
        ->and(Storage::disk('reports')->exists('1/lama.pdf'))->toBeFalse()
        ->and(Storage::disk('reports')->exists('1/baru.pdf'))->toBeTrue();
});

it('prints the period, matrix, data status and approval records on every report without signature lines', function (ReportType $type) {
    $risk = reportRisk($this, 'DST-001');
    app(SubmitForApprovalAction::class)->execute($pending = Risk::factory()->create(['org_unit_id' => $this->unit->id, 'owner_id' => $this->owner->id, 'created_by' => $this->officer->id]), $this->officer);
    app(ApproveAction::class)->execute($pending, $this->owner);

    $document = reportDocument($this, $type, $this->officer);
    $labels = array_column($document->meta, 'label');

    expect($labels)->toContain(__('reports.fields.matrix'), __('reports.fields.data_scope'), __('reports.fields.generated_at'))
        ->and(array_intersect($labels, [__('reports.fields.period'), __('reports.fields.as_of'), __('reports.fields.monitoring_range'), __('reports.fields.date_range')]))->not->toBeEmpty()
        ->and($document->signatures)->toBe([]);

    if ($type === ReportType::RiskProfile) {
        return;
    }

    $record = $document->sections[count($document->sections) - 1];
    expect($record->title)->toBe(__('team-reports.sections.approvals'))
        ->and($record->note)->toContain(__('reports.electronic'));

    if ($type === ReportType::RiskRegister) {
        // Risiko DST-001 dibuat langsung berstatus disetujui, sehingga tidak punya catatan dan harus disebutkan.
        expect($record->rows)->toHaveCount(1)
            ->and($record->rows[0][0])->toBe($pending->code)
            ->and($record->rows[0][2])->toContain($this->owner->username)
            ->and($record->rows[0][4])->toBe(ApprovalAction::Approve->label())
            ->and($record->note)->toContain(trans_choice('reports.no_approval_record', 1, ['count' => 1]))
            ->and($risk->status)->toBe(RiskStatus::Approved);
    }
})->with(ReportType::cases());

it('lists only the approval of the latest round after a revision (BR-04)', function () {
    $risk = Risk::factory()->create(['org_unit_id' => $this->unit->id, 'owner_id' => $this->owner->id, 'created_by' => $this->officer->id]);
    foreach (['2027-03-01 08:00', '2027-03-05 08:00'] as $index => $time) {
        $this->travelTo(CarbonImmutable::parse($time, 'UTC'));
        if ($index > 0) {
            app(RequestRevisionAction::class)->execute($risk->refresh(), $this->officer, 'Perbaikan');
        }
        app(SubmitForApprovalAction::class)->execute($risk->refresh(), $this->officer);
        app(ApproveAction::class)->execute($risk->refresh(), $this->owner);
    }

    $rows = ApprovalRecords::section(['risk' => [$risk->id]])->rows;
    expect($rows)->toHaveCount(1)->and($rows[0][5])->toStartWith('05/03/2027');
});
