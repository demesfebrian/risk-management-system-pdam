<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Actions\BuildTeamReportAction;
use App\Domain\Reports\Actions\CreateTeamReportAction;
use App\Domain\Reports\Actions\PublishTeamReportAction;
use App\Domain\Reports\Actions\RenderPdfReportAction;
use App\Domain\Reports\Actions\RenderTeamReportFileAction;
use App\Domain\Reports\Actions\RenderXlsxReportAction;
use App\Domain\Reports\Actions\UpdateTeamReportAction;
use App\Domain\Reports\Data\DashboardFilters;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\TeamReportStatus;
use App\Domain\Reports\Exceptions\TeamReportIncompleteException;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\ReportSnapshot;
use App\Domain\Reports\Support\TeamReportSchedule;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Models\Approval;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('attachments');
    $this->travelTo(CarbonImmutable::parse('2027-12-20 03:00', 'UTC'));

    $this->matrix = app(CreateBpkpRiskMatrixAction::class)->execute(activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->category = RiskCategory::factory()->create(['appetite' => 11]);
    $this->third = RiskPeriod::factory()->create(['name' => 'Triwulan III 2027', 'start_date' => '2027-07-01', 'end_date' => '2027-09-30']);
    $this->fourth = RiskPeriod::factory()->create(['name' => 'Triwulan IV 2027', 'start_date' => '2027-10-01', 'end_date' => '2027-12-31']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi);
    $this->chair = userWithRole(Role::KetuaTimMr, ['name' => 'Ketua Tim']);
});

function teamRisk(object $test, string $code, ?OrgUnit $unit = null, RiskStatus $status = RiskStatus::Approved): Risk
{
    return Risk::factory()->create([
        'code' => $code,
        'title' => 'Risiko '.$code,
        'org_unit_id' => ($unit ?? $test->unit)->id,
        'risk_category_id' => $test->category->id,
        'owner_id' => $test->owner->id,
        'created_by' => $test->officer->id,
        'status' => $status,
    ]);
}

function teamAssessment(object $test, Risk $risk, RiskPeriod $period, array $residual, AssessmentStatus $status = AssessmentStatus::Approved): RiskAssessment
{
    $assessment = app(CreateRiskAssessmentAction::class)->execute($risk, $period, new RiskAssessmentData(
        inherent: new ScoreInput(5, 5, 'Riwayat kejadian'),
        residual: new ScoreInput($residual[0], $residual[1], 'Kontrol berjalan'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    ), $test->officer);
    $assessment->forceFill(['status' => $status])->save();

    return $assessment;
}

function teamReport(object $test, PeriodType $type, string $start, string $decisions = 'Setujui anggaran pipa.'): TeamReport
{
    $report = app(CreateTeamReportAction::class)->execute($type, CarbonImmutable::parse($start), $test->chair);

    return app(UpdateTeamReportAction::class)->execute($report, ['decisions' => $decisions]);
}

function teamDocument(object $test, TeamReport $report): ReportDocument
{
    return app(BuildTeamReportAction::class)->execute($report, $test->chair);
}

function teamSection(ReportDocument $document, string $title): ReportSection
{
    return collect($document->sections)->firstOrFail(fn (ReportSection $section): bool => $section->title === $title);
}

/**
 * @return list<list<mixed>>
 */
function teamRows(ReportDocument $document, string $key): array
{
    return array_map(
        fn (array $row): array => array_map(fn (mixed $value): mixed => $value instanceof ReportCell ? $value->value : $value, $row),
        teamSection($document, __('team-reports.sections.'.$key))->rows,
    );
}

function teamMeta(ReportDocument $document, string $key): string
{
    return collect($document->meta)->firstWhere('label', __($key))['value'];
}

function pdfPageCount(string $pdf): int
{
    return (int) preg_match_all('~/Type\s*/Page[^s]~', $pdf);
}

it('reports the same numbers as the dashboard (Formulir D.9a and D.9b)', function () {
    $a = teamRisk($this, 'DST-001');
    teamAssessment($this, $a, $this->third, [2, 2]);
    teamAssessment($this, $a, $this->fourth, [4, 3]);
    $b = teamRisk($this, 'DST-002');
    teamAssessment($this, $b, $this->fourth, [1, 5]);
    teamAssessment($this, teamRisk($this, 'DST-003'), $this->fourth, [2, 2]);
    teamAssessment($this, teamRisk($this, 'DST-004'), $this->fourth, [5, 5], AssessmentStatus::Submitted);
    teamRisk($this, 'DST-005', status: RiskStatus::Draft);

    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $a->id, 'action_plan' => 'Ganti pipa', 'start_date' => '2027-10-01', 'due_date' => '2027-12-10']);
    RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $b->id, 'action_plan' => 'Pasang meter', 'start_date' => '2027-12-01', 'due_date' => '2028-12-31']);
    Incident::factory()->status(IncidentStatus::Approved)->create(['org_unit_id' => $this->unit->id, 'occurred_at' => '2027-11-10', 'net_loss' => '15000000.50']);
    Incident::factory()->status(IncidentStatus::Closed)->create(['org_unit_id' => $this->unit->id, 'occurred_at' => '2027-12-01', 'net_loss' => '5000000.25']);
    Incident::factory()->status(IncidentStatus::Submitted)->create(['org_unit_id' => $this->unit->id, 'occurred_at' => '2027-12-02']);
    Incident::factory()->status(IncidentStatus::Approved)->create(['org_unit_id' => $this->unit->id, 'occurred_at' => '2027-09-30']);

    $report = teamReport($this, PeriodType::Quarterly, '2027-10-01');
    $report = app(UpdateTeamReportAction::class)->execute($report, ['risk_decisions' => [$b->id => 'Tambah anggaran meter']]);
    $document = teamDocument($this, $report);
    $dashboard = app(BuildDashboardAction::class)->execute($this->chair, new DashboardFilters($this->fourth->id));
    $top = teamRows($document, 'top_risks');
    $summary = teamRows($document, 'summary');

    expect(array_column($top, 1))->toBe($dashboard->topRisks->map(fn (RiskAssessment $row): string => $row->risk->code)->all())
        ->and(array_column($top, 1))->toBe(['DST-002', 'DST-001', 'DST-003'])
        ->and($top[0][8])->toBe('Tambah anggaran meter')
        ->and([$top[0][4], $top[0][6]])->toBe(['Belum ada', null])
        ->and($top[1][4])->toEndWith('Triwulan III 2027')
        ->and([$top[1][5], $top[1][6]])->toBe(["16 Tinggi\nTriwulan IV 2027", 'Naik'])
        ->and($top[1][7])->toContain('Ganti pipa', 'Overdue')
        ->and(teamMeta($document, 'team-reports.meta.active'))->toBe('4')
        ->and(teamMeta($document, 'team-reports.meta.above'))->toBe('2')
        ->and(teamMeta($document, 'team-reports.meta.late'))->toBe('1 (Bagian Distribusi)')
        ->and($summary[0][1])->toBe('1 / 0 / 1')
        ->and($summary[2][1])->toStartWith('2 / Rp 20.000.000,75')
        ->and(teamSection($document, __('team-reports.sections.summary'))->note)->toContain('risiko 1', 'penilaian risiko 1', 'insiden 1')
        ->and(array_column(teamRows($document, 'above_appetite'), 0))->toBe(['DST-002', 'DST-001']);
});

it('never compares results from two matrices (D.9a)', function () {
    $risk = teamRisk($this, 'DST-001');
    $old = app(CreateRiskMatrixAction::class)->execute('Matriks lama', 5, 5);
    teamAssessment($this, $risk, $this->third, [2, 2])->forceFill(['risk_matrix_id' => $old->id])->save();
    teamAssessment($this, $risk, $this->fourth, [4, 3]);
    teamAssessment($this, teamRisk($this, 'DST-002'), $this->third, [5, 5])->forceFill(['risk_matrix_id' => $old->id])->save();

    $document = teamDocument($this, teamReport($this, PeriodType::Quarterly, '2027-10-01'));
    $top = teamRows($document, 'top_risks');

    expect(array_column($top, 1))->toBe(['DST-001'])
        ->and($top[0][6])->toBe(__('reports.monitoring.directions.different_matrix'))
        ->and(teamSection($document, __('team-reports.sections.top_risks'))->note)->toContain('1 risiko dinilai dengan matriks lain')
        ->and(teamRows($document, 'changes'))->toBe([])
        ->and(teamMeta($document, 'reports.fields.matrix'))->toContain('Matriks lama', $this->matrix->name);
});

it('names the assessment period in a monthly report without new assessments', function () {
    $risk = teamRisk($this, 'DST-001');
    teamAssessment($this, $risk, $this->third, [4, 3]);
    $riskKri = app(AssignKriAction::class)->execute($risk, Kri::factory()->create(['frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]), '25', '30', $this->officer);
    $riskKri->forceFill(['status' => RiskKriStatus::Approved])->save();
    app(RecordKriValueAction::class)->execute($riskKri, CarbonImmutable::parse('2027-10-01'), '35', 'Perbaikan pompa', $this->officer);
    // KRI yang baru dipasang sesudah bulan laporan tidak ikut dihitung.
    $riskKri->newQuery()->update(['created_at' => '2027-10-01 00:00:00']);

    $document = teamDocument($this, teamReport($this, PeriodType::Monthly, '2027-11-01'));

    expect(teamMeta($document, 'team-reports.meta.basis'))->toBe('Triwulan III 2027 (1 risiko)')
        ->and(teamMeta($document, 'team-reports.meta.late'))->toBe('1 (Bagian Distribusi)')
        ->and(teamRows($document, 'summary')[1][1])->toBe('0 / 1')
        ->and(teamRows($document, 'kris')[0][6])->toBe('Perbaikan pompa')
        ->and(teamRows($document, 'changes'))->toBe([]);
});

it('keeps the monthly report body within two pages and moves the rest to the appendix', function () {
    foreach (range(1, 30) as $i) {
        $risk = teamRisk($this, sprintf('DST-%03d', $i), status: RiskStatus::Draft);
        $risk->update(['title' => 'Gangguan pengaliran akibat pipa distribusi berumur lebih dari tiga puluh tahun di beberapa zona pelayanan '.$i]);
        app(SubmitForApprovalAction::class)->execute($risk, $this->officer);
        app(ApproveAction::class)->execute($risk->refresh(), $this->owner);
        teamAssessment($this, $risk, $this->fourth, [4, 3]);
        RiskTreatment::factory()->status(TreatmentStatus::Approved)->create(['risk_id' => $risk->id, 'action_plan' => str_repeat('Mengganti pipa tua secara bertahap. ', 8), 'start_date' => '2027-10-01', 'due_date' => '2027-11-01', 'created_at' => '2027-10-01']);
        Incident::factory()->status(IncidentStatus::Approved)->create(['org_unit_id' => $this->unit->id, 'title' => str_repeat('Pipa pecah di jalan utama ', 5), 'occurred_at' => '2027-12-05']);
        $riskKri = app(AssignKriAction::class)->execute($risk, Kri::factory()->create(['frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse]), '25', '30', $this->officer);
        $riskKri->forceFill(['status' => RiskKriStatus::Approved])->save();
        app(RecordKriValueAction::class)->execute($riskKri, CarbonImmutable::parse('2027-12-01'), '35', str_repeat('Perbaikan pompa berjalan. ', 8), $this->officer);
    }

    // Desember dipakai agar seluruh data contoh berada pada bulan laporan.
    $document = teamDocument($this, teamReport($this, PeriodType::Monthly, '2027-12-01', str_repeat('Mohon persetujuan anggaran penggantian pipa. ', 22)));
    $body = array_filter($document->sections, fn (ReportSection $section): bool => ! $section->attachment);
    $attachments = array_filter($document->sections, fn (ReportSection $section): bool => $section->attachment);
    $bodyOnly = new ReportDocument(null, $document->title, $document->meta, array_values($body), $document->signatures, $document->banner, $document->flowing);

    expect(pdfPageCount(app(RenderPdfReportAction::class)->execute($bodyOnly)))->toBeLessThanOrEqual(2)
        ->and(array_map(fn (ReportSection $section): int => count($section->rows), array_values($attachments)))->toBe([30, 30, 30, 30, 30])
        ->and(teamSection($document, __('team-reports.sections.incidents'))->rows)->toHaveCount(3)
        ->and(teamSection($document, __('team-reports.sections.incidents'))->note)->toContain('27 baris');
});

it('freezes a published quarterly report (FR-RP-08)', function () {
    $risk = teamRisk($this, 'DST-001');
    teamAssessment($this, $risk, $this->fourth, [4, 3]);
    $report = teamReport($this, PeriodType::Quarterly, '2027-10-01');

    expect(fn () => app(PublishTeamReportAction::class)->execute($report, $this->chair))->toThrow(LogicException::class);

    $this->travelTo(CarbonImmutable::parse('2028-01-10 03:00', 'UTC'));
    $expected = json_encode(ReportSnapshot::pack(teamDocument($this, $report))['sections']);
    $this->actingAs($this->chair)->post(route('team-reports.publish', $report))->assertSessionHas('status', __('team-reports.flash.published'));
    $report->refresh();
    $pdf = $this->get(route('team-reports.download', [$report, 'pdf']))->assertOk()->getContent();

    $risk->forceFill(['title' => 'Judul baru', 'code' => 'DST-999'])->save();
    Incident::factory()->status(IncidentStatus::Approved)->create(['org_unit_id' => $this->unit->id, 'occurred_at' => '2027-11-11']);

    expect($report->status)->toBe(TeamReportStatus::Published)
        ->and($report->published_by)->toBe($this->chair->id)
        ->and(json_encode(ReportSnapshot::pack(ReportSnapshot::unpack($report->fresh()->content))['sections']))->toBe($expected)
        ->and($this->get(route('team-reports.download', [$report, 'pdf']))->getContent())->toBe($pdf);
    $this->get(route('team-reports.show', $report))
        ->assertInertia(fn (Assert $page) => $page->where('document.sections.1.rows.0.1.text', 'DST-001')->where('can.edit', false)->where('can.publish', false));

    // Isi terbit tidak dapat diubah atau dihapus lewat jalur mana pun.
    $this->put(route('team-reports.update', $report), ['decisions' => 'Diganti'])->assertForbidden();
    $this->delete(route('team-reports.destroy', $report))->assertForbidden();
    expect(fn () => $report->fresh()->fill(['decisions' => 'Diganti'])->save())->toThrow(LogicException::class)
        ->and(fn () => $report->fresh()->delete())->toThrow(LogicException::class)
        ->and(AuditLog::query()->where('auditable_type', 'team_report')->get()->contains(fn (AuditLog $log): bool => array_key_exists('content', $log->new_values ?? [])))->toBeFalse();
});

it('renders the published files again from the frozen content when they are missing', function () {
    teamAssessment($this, teamRisk($this, 'DST-001'), $this->third, [4, 3]);
    $report = app(PublishTeamReportAction::class)->execute(teamReport($this, PeriodType::Monthly, '2027-11-01'), $this->chair)->refresh();

    Storage::disk('attachments')->assertExists([$report->pdf_path, $report->xlsx_path]);
    Storage::disk('attachments')->delete($report->pdf_path);

    expect(app(RenderTeamReportFileAction::class)->execute($report, ReportFormat::Pdf, $this->direksi))->toStartWith('%PDF');
});

it('lists the approvals exactly as recorded in the approval history', function () {
    $risk = teamRisk($this, 'DST-001', status: RiskStatus::Draft);
    app(SubmitForApprovalAction::class)->execute($risk, $this->officer);
    app(ReturnToMakerAction::class)->execute($risk, $this->owner, 'Lengkapi penyebab');
    $this->travel(1)->hours();
    app(SubmitForApprovalAction::class)->execute($risk, $this->officer);
    app(ApproveAction::class)->execute($risk, $this->owner);
    $assessment = teamAssessment($this, $risk, $this->fourth, [2, 2], AssessmentStatus::Draft);
    app(SubmitForApprovalAction::class)->execute($assessment, $this->officer);
    $this->travel(1)->hours();
    app(ApproveAction::class)->execute($assessment, $this->owner);

    $rows = teamRows(teamDocument($this, teamReport($this, PeriodType::Quarterly, '2027-10-01')), 'approvals');
    $history = Approval::query()->whereIn('action', ['approve', 'return', 'reject'])->orderBy('created_at')->orderBy('id')->get()
        ->map(fn (Approval $approval): array => [
            'DST-001',
            __('audit.entities.'.$approval->approvable_type),
            $approval->user->name.' ('.$approval->user->username.')',
            Role::RiskOwner->label(),
            $approval->action->label(),
            $approval->created_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i'),
        ])->all();

    expect($rows)->toHaveCount(3)->toBe($history);
});

it('requires the annual narratives and shows them in the report', function () {
    $report = teamReport($this, PeriodType::Annual, '2027-01-01');
    $this->travelTo(CarbonImmutable::parse('2028-01-10 03:00', 'UTC'));

    expect(fn () => app(PublishTeamReportAction::class)->execute($report, $this->chair))->toThrow(TeamReportIncompleteException::class);
    $this->actingAs($this->chair)->post(route('team-reports.publish', $report))->assertSessionHas('error');

    $this->put(route('team-reports.update', $report), [
        'decisions' => 'Tidak ada',
        'program_achievements' => 'Seluruh unit dilatih',
        'maturity_result' => 'Level 2',
        'recommendation_followup' => 'Selesai',
        'appetite_proposal' => 'Tetap 11',
    ])->assertSessionHasNoErrors();
    $this->post(route('team-reports.publish', $report))->assertSessionHas('status');

    $titles = array_column($report->fresh()->content['sections'], 'title');
    expect($titles)->toContain(__('team-reports.fields.maturity_result'), __('reports.types.risk_monitoring.label'))
        ->and(app(RenderXlsxReportAction::class)->execute(ReportSnapshot::unpack($report->fresh()->content)))->not->toBeEmpty();
});

it('adds Formulir D.5 to the reports of quarters two and four only', function (string $start, bool $expected) {
    teamAssessment($this, teamRisk($this, 'DST-001'), $this->third, [4, 3]);
    $titles = array_map(fn (ReportSection $section): string => $section->title, teamDocument($this, teamReport($this, PeriodType::Quarterly, $start))->sections);

    expect(in_array(__('reports.types.risk_monitoring.label'), $titles, true))->toBe($expected)
        ->and($titles)->toContain('Peta risiko Perusahaan: '.__('reports.map.target'), 'Bagian Distribusi: '.__('reports.map.residual'));
})->with([['2027-07-01', false], ['2027-10-01', true]]);

it('keeps the published content when a signed scan is uploaded', function () {
    $draft = teamReport($this, PeriodType::Monthly, '2027-11-01');
    $scan = fn (): UploadedFile => UploadedFile::fake()->createWithContent('pindai.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
    $this->actingAs($this->chair)->post(route('attachments.store', ['type' => 'team_report', 'id' => $draft->id]), ['file' => $scan()])->assertForbidden();

    $report = app(PublishTeamReportAction::class)->execute($draft, $this->chair)->refresh();
    $before = $report->getAttributes();
    $this->post(route('attachments.store', ['type' => 'team_report', 'id' => $report->id]), ['file' => $scan()])->assertSessionHasNoErrors();

    expect($report->attachments()->count())->toBe(1)
        ->and($report->fresh()->getAttributes())->toBe($before);
    $this->actingAs($this->direksi)->post(route('attachments.store', ['type' => 'team_report', 'id' => $report->id]), ['file' => $scan()])->assertForbidden();
});

it('lets only the head of the team prepare reports and only all-unit readers open them', function () {
    $draft = teamReport($this, PeriodType::Monthly, '2027-11-01');
    $input = ['type' => 'monthly', 'start_date' => '2027-10-01'];

    foreach ([Role::Direksi, Role::DewanPengawas, Role::Spi, Role::RiskAdmin] as $role) {
        $this->actingAs(userWithRole($role));
        $this->get(route('team-reports.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('reports.data', 0)->where('can.create', false));
        $this->get(route('team-reports.show', $draft))->assertForbidden();
        $this->post(route('team-reports.store'), $input)->assertForbidden();
        $this->post(route('team-reports.publish', $draft))->assertForbidden();
    }

    app(PublishTeamReportAction::class)->execute($draft, $this->chair);
    $this->actingAs($this->direksi)->get(route('team-reports.show', $draft))->assertOk();
    foreach ([$this->officer, $this->owner] as $user) {
        $this->actingAs($user)->get(route('team-reports.index'))->assertForbidden();
        $this->get(route('team-reports.download', [$draft, 'pdf']))->assertForbidden();
    }

    $this->actingAs($this->chair)->post(route('team-reports.store'), $input)->assertSessionHasNoErrors();
    $this->post(route('team-reports.store'), $input)->assertSessionHasErrors('start_date');
    // Bulan ketiga triwulan sudah tercakup laporan triwulanan; periode mendatang belum bisa dilaporkan.
    $this->post(route('team-reports.store'), ['type' => 'monthly', 'start_date' => '2027-09-01'])->assertSessionHasErrors('start_date');
    $this->post(route('team-reports.store'), ['type' => 'quarterly', 'start_date' => '2028-01-01'])->assertSessionHasErrors('start_date');
    $this->get(route('team-reports.index'))->assertInertia(fn (Assert $page) => $page->has('reports.data', 2));
    $this->delete(route('team-reports.destroy', TeamReport::query()->where('status', TeamReportStatus::Draft)->sole()))->assertRedirect(route('team-reports.index'));
});

it('derives due dates from an editable day', function () {
    $monthly = teamReport($this, PeriodType::Monthly, '2027-11-01');
    $quarterly = teamReport($this, PeriodType::Quarterly, '2027-10-01');

    expect($monthly->dueDate()?->toDateString())->toBe('2027-12-15')
        ->and($quarterly->dueDate()?->toDateString())->toBe('2028-01-31');
    $this->actingAs($this->chair)->get(route('team-reports.show', $monthly))->assertInertia(fn (Assert $page) => $page->where('report.late', true));

    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->put(route('master-data.risk-team.update'), ['alternate_id' => '', 'monthly_due_day' => 22])->assertSessionHasNoErrors();
    $this->put(route('master-data.risk-team.update'), ['alternate_id' => '', 'monthly_due_day' => 31])->assertSessionHasErrors('monthly_due_day');

    expect(TeamReportSchedule::monthlyDueDay())->toBe(22)
        ->and($monthly->dueDate()?->toDateString())->toBe('2027-12-22');
});

it('marks a draft download as a draft', function () {
    $html = view('reports.pdf', ['document' => teamDocument($this, teamReport($this, PeriodType::Monthly, '2027-11-01')), 'organization' => 'Uji'])->render();

    expect($html)->toContain(__('team-reports.draft_banner'));
});
