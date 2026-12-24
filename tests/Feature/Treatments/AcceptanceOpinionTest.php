<?php

declare(strict_types=1);

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Notifications\Actions\SendAcceptanceExpiryRemindersAction;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Actions\GiveAcceptanceOpinionAction;
use App\Domain\Treatments\Actions\RenderAcceptancePdfAction;
use App\Domain\Treatments\Actions\UpdateAlternateOpinionGiverAction;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\RejectAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00', 'UTC'));

    app(CreateRiskMatrixAction::class)->execute('Matriks 5x5', 5, 5, activate: true);
    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->period = RiskPeriod::factory()->create(['name' => 'Maret 2027', 'start_date' => '2027-03-01', 'end_date' => '2027-03-31']);

    $this->officer = userWithRole(Role::RiskOfficer, ['name' => 'Rina Officer']);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->direksi = userWithRole(Role::Direksi, ['name' => 'Dirut']);
    $this->admin = userWithRole(Role::RiskAdmin);
    $this->chair = userWithRole(Role::KetuaTimMr, ['name' => 'Ketua Tim']);
    $this->member = userWithRole(Role::RiskOwner, ['name' => 'Anggota Tim']);
    $this->member->orgUnits()->attach($this->otherUnit);

    $this->risk = Risk::factory()->create([
        'code' => 'DST-2027-001',
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => RiskCategory::factory()->create(['appetite' => 10])->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
});

function draftAcceptance(object $test): RiskTreatment
{
    app(CreateRiskAssessmentAction::class)->execute($test->risk, $test->period, new RiskAssessmentData(
        inherent: new ScoreInput(5, 4, 'Riwayat tinggi'),
        residual: new ScoreInput(4, 4, 'Kontrol belum memadai'),
        target: null,
        controls: [],
        residualIncreaseReason: null,
    ), $test->officer);

    return app(CreateTreatmentAction::class)->execute($test->risk, new TreatmentData(
        response: TreatmentResponse::Accept,
        actionPlan: 'Biaya mitigasi lebih besar dari dampaknya.',
        picId: null,
        startDate: null,
        dueDate: null,
        budget: null,
        expectedOutput: null,
        validUntil: CarbonImmutable::parse('2027-09-01'),
        optionsConsidered: 'Kurangi: biaya terlalu besar.',
        ongoingControls: 'Patroli jaringan',
        monitoredKris: 'NRW',
    ), $test->officer);
}

// Penerimaan di atas selera yang sudah disetujui Risk Owner dan menunggu pendapat.
function acceptanceAwaitingOpinion(object $test): RiskTreatment
{
    $treatment = draftAcceptance($test);
    app(SubmitForApprovalAction::class)->execute($treatment, $test->officer);
    app(ApproveAction::class)->execute($treatment, $test->owner);

    return $treatment->refresh();
}

it('keeps the Ketua Tim MR role free of approval and master data rights', function () {
    expect(Role::KetuaTimMr->permissions())->toBe([Permission::RisksView, Permission::RisksViewAll, Permission::RisksGiveOpinion, Permission::ReportsPublish, Permission::IncidentsView])
        ->and(Role::RiskAdmin->permissions())->not->toContain(Permission::RisksGiveOpinion);

    $risk = Risk::factory()->create(['org_unit_id' => $this->unit->id, 'owner_id' => $this->owner->id, 'created_by' => $this->officer->id]);
    app(SubmitForApprovalAction::class)->execute($risk, $this->officer);

    expect($this->chair->can('view', $risk))->toBeTrue()
        ->and($this->chair->can('approve', $risk))->toBeFalse()
        ->and(fn () => app(ApproveAction::class)->execute($risk, $this->chair))->toThrow(NotApproverException::class);

    $this->actingAs($this->chair)->get(route('master-data.risk-team'))->assertForbidden();
});

it('stops Direksi from deciding before the opinion is given', function () {
    $treatment = acceptanceAwaitingOpinion($this);

    foreach (['approve', 'sendBack', 'reject'] as $ability) {
        expect($this->direksi->can($ability, $treatment))->toBeFalse();
    }
    expect(fn () => app(ApproveAction::class)->execute($treatment, $this->direksi))->toThrow(NotApproverException::class)
        ->and(fn () => app(RejectAction::class)->execute($treatment->fresh(), $this->direksi, 'Tolak.'))->toThrow(NotApproverException::class)
        ->and(inboxTitles($this, $this->direksi))->toBe([])
        ->and(inboxTitles($this, $this->chair, 'opinions'))->toHaveCount(1)
        ->and($this->chair->notifications()->count())->toBe(1)
        ->and($this->direksi->notifications()->count())->toBe(0);

    $this->actingAs($this->direksi)->get(route('treatments.show', $treatment))
        ->assertInertia(fn (Assert $page) => $page->where('opinion.awaiting', true)->where('opinion.givers', ['Ketua Tim'])->where('workflow.actions', []));

    $this->actingAs($this->chair)->post(route('treatments.opinion.store', $treatment), ['opinion' => ''])->assertSessionHasErrors('opinion');
    $this->actingAs($this->chair)->post(route('treatments.opinion.store', $treatment), ['opinion' => 'Dapat diterima dengan pemantauan.'])
        ->assertSessionHas('status', __('treatments.flash.opinion_given'));

    $treatment->refresh();
    expect($treatment->status)->toBe(TreatmentStatus::Submitted)
        ->and($treatment->opinion?->user_id)->toBe($this->chair->id)
        ->and($this->chair->can('approve', $treatment))->toBeFalse()
        ->and($this->direksi->can('approve', $treatment))->toBeTrue()
        ->and($this->direksi->notifications()->count())->toBe(1)
        ->and(inboxTitles($this, $this->chair, 'opinions'))->toBe([])
        ->and(AuditLog::where('auditable_type', 'risk_acceptance_opinion')->where('event', 'created')->exists())->toBeTrue();

    $this->actingAs($this->chair)->post(route('treatments.opinion.store', $treatment), ['opinion' => 'Kedua kali.'])->assertForbidden();
    expect(fn () => app(GiveAcceptanceOpinionAction::class)->execute($treatment, $this->chair, 'Kedua kali.'))->toThrow(WorkflowBlockedException::class);

    app(ApproveAction::class)->execute($treatment->fresh(), $this->direksi);
    expect($treatment->fresh()->isApprovedByDireksi())->toBeTrue();
});

it('bars the chair from an opinion on their own unit and hands it to the appointed alternate', function () {
    $this->chair->assignRole(Role::RiskOwner->value);
    $this->chair->orgUnits()->attach($this->unit);
    $chair = $this->chair->fresh();
    $treatment = acceptanceAwaitingOpinion($this);

    expect($chair->can('giveOpinion', $treatment))->toBeFalse()
        ->and($this->member->can('giveOpinion', $treatment))->toBeFalse()
        ->and($this->member->can('view', $treatment))->toBeFalse()
        ->and($this->admin->notifications()->count())->toBe(1);
    $this->actingAs($chair)->post(route('treatments.opinion.store', $treatment), ['opinion' => 'Boleh.'])->assertForbidden();
    expect(fn () => app(GiveAcceptanceOpinionAction::class)->execute($treatment, $chair, 'Boleh.'))->toThrow(NotApproverException::class);

    $this->actingAs($this->admin)->put(route('master-data.risk-team.update'), ['alternate_id' => (string) $this->member->id])->assertSessionHasNoErrors();

    $this->actingAs($this->member)->get(route('treatments.show', $treatment))
        ->assertInertia(fn (Assert $page) => $page->where('can.giveOpinion', true)->where('risk.href', null));
    expect(inboxTitles($this, $this->member, 'opinions'))->toHaveCount(1);

    $this->actingAs($this->member)->post(route('treatments.opinion.store', $treatment), ['opinion' => 'Setuju dengan syarat pemantauan.'])->assertSessionHasNoErrors();
    expect(RiskAcceptanceOpinion::sole()->capacity->value)->toBe('alternate')
        ->and($this->member->can('view', $treatment->fresh()))->toBeTrue()
        ->and($this->member->can('view', $this->risk))->toBeFalse();
});

it('ignores the alternate when they belong to the risk unit or when the chair may give the opinion', function () {
    $treatment = acceptanceAwaitingOpinion($this);
    app(UpdateAlternateOpinionGiverAction::class)->execute($this->member->id);
    expect($this->member->can('giveOpinion', $treatment))->toBeFalse()
        ->and($this->chair->can('giveOpinion', $treatment))->toBeTrue();

    $this->chair->orgUnits()->attach($this->unit);
    $this->member->orgUnits()->attach($this->unit);
    expect($this->member->fresh()->can('giveOpinion', $treatment->fresh()))->toBeFalse()
        ->and($this->chair->fresh()->can('giveOpinion', $treatment->fresh()))->toBeFalse();
});

it('only lets the Risk Admin appoint an eligible alternate', function () {
    $spi = userWithRole(Role::Spi);

    foreach ([$this->chair, $this->direksi, $spi] as $user) {
        $this->actingAs($this->admin)->put(route('master-data.risk-team.update'), ['alternate_id' => (string) $user->id])->assertSessionHasErrors('alternate_id');
    }
    $this->actingAs($spi)->get(route('master-data.risk-team'))->assertOk();
    $this->actingAs($spi)->put(route('master-data.risk-team.update'), ['alternate_id' => ''])->assertForbidden();
    $this->actingAs($this->admin)->get(route('master-data.risk-team'))
        ->assertInertia(fn (Assert $page) => $page->component('master-data/risk-team')->where('chairs.0.name', 'Ketua Tim')->where('alternateId', ''));
});

it('asks for a new opinion after a resubmission and keeps the earlier one', function () {
    $treatment = acceptanceAwaitingOpinion($this);
    app(GiveAcceptanceOpinionAction::class)->execute($treatment, $this->chair, 'Pendapat pertama.');
    app(ReturnToMakerAction::class)->execute($treatment->fresh(), $this->direksi, 'Lengkapi.');
    app(SubmitForApprovalAction::class)->execute($treatment->fresh(), $this->officer);
    app(ApproveAction::class)->execute($treatment->fresh(), $this->owner);

    expect($treatment->fresh()->awaitsOpinion())->toBeTrue()
        ->and($this->direksi->can('approve', $treatment->fresh()))->toBeFalse()
        ->and($treatment->opinions()->count())->toBe(1);
});

it('stores the D.7 fields and freezes the residual at submission', function () {
    $treatment = acceptanceAwaitingOpinion($this);
    $summary = $treatment->residualSummary();

    expect($treatment->residual_score)->toBe(16)
        ->and($treatment->residual_basis)->toBe('Maret 2027')
        ->and($treatment->options_considered)->toBe('Kurangi: biaya terlalu besar.');

    $this->risk->assessments()->sole()->scores()->where('type', 'residual')->update(['score' => 20]);
    expect($treatment->fresh()->residualSummary())->toBe($summary);

    $this->actingAs($this->officer)->post(route('risks.treatments.store', $this->risk), [
        'response' => 'accept',
        'action_plan' => 'Alasan.',
        'valid_until' => '2027-08-01',
        'options_considered' => 'Alihkan: tidak ada penanggung.',
        'ongoing_controls' => 'Patroli',
        'monitored_kris' => 'NRW',
    ])->assertSessionHasNoErrors();
    expect(RiskTreatment::query()->latest('id')->firstOrFail()->monitored_kris)->toBe('NRW');
});

it('prints the acceptance record with every stage and a draft label until approved', function () {
    $treatment = acceptanceAwaitingOpinion($this);
    app(GiveAcceptanceOpinionAction::class)->execute($treatment, $this->chair, 'Dapat dipertimbangkan.');

    $html = fn (): string => view('treatments.acceptance-pdf', [...app(RenderAcceptancePdfAction::class)->viewData($treatment->fresh()), 'organization' => 'PDAM Contoh'])->render();
    expect($html())->toContain('DRAFT');

    app(ApproveAction::class)->execute($treatment->fresh(), $this->direksi);
    $stages = app(RenderAcceptancePdfAction::class)->viewData($treatment->fresh())['stages'];

    expect(array_column($stages, 'role'))->toBe([Role::RiskOfficer->label(), Role::RiskOwner->label(), __('treatments.opinion.capacity.chair'), Role::Direksi->label()])
        ->and($stages[2]['account'])->toBe('Ketua Tim ('.$this->chair->username.')')
        ->and($html())->not->toContain('DRAFT')->toContain('Dapat dipertimbangkan.')->toContain('Dirut')->toContain('01/03/2027')
        ->toContain(__('treatments.pdf.electronic'), __('treatments.pdf.matrix'), $treatment->fresh()->residual_matrix)
        ->not->toContain('(....');

    // Nama matriks dibekukan bersama besarannya, jadi tidak ikut berubah saat matriks aktif diganti.
    $name = $treatment->fresh()->residual_matrix;
    RiskMatrix::query()->update(['name' => 'Matriks baru']);
    expect($name)->not->toBe('Matriks baru')->and($html())->toContain($name)->not->toContain('Matriks baru');

    $this->actingAs($this->direksi)->get(route('treatments.pdf', $treatment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($this->member)->get(route('treatments.pdf', $treatment))->assertForbidden();
});

it('reminds before the acceptance expires and marks the risk for review afterwards (BR-03)', function () {
    $treatment = acceptanceAwaitingOpinion($this);
    app(GiveAcceptanceOpinionAction::class)->execute($treatment, $this->chair, 'Dapat dipertimbangkan.');
    app(ApproveAction::class)->execute($treatment->fresh(), $this->direksi);
    $send = fn (string $date): int => app(SendAcceptanceExpiryRemindersAction::class)->execute(CarbonImmutable::parse($date, config('app.display_timezone')));
    $marked = fn (): bool => Risk::query()->withExpiredAcceptance()->whereKey($this->risk->id)->exists();

    // Pembuat dan Risk Owner pada H-30, H-14, dan hari terakhir; Ketua Tim MR ikut setelah lewat.
    expect($send('2027-07-01'))->toBe(0)
        ->and($send('2027-08-02'))->toBe(2)
        ->and($send('2027-08-03'))->toBe(0)
        ->and($send('2027-08-18'))->toBe(2)
        ->and($send('2027-09-01'))->toBe(2);

    $this->travelTo(CarbonImmutable::parse('2027-09-01 12:00', config('app.display_timezone')));
    expect($marked())->toBeFalse()->and(RiskTreatment::coversAppetiteBreach($this->risk, true))->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2027-09-02 00:30', config('app.display_timezone')));
    expect($send('2027-09-02'))->toBe(3)
        ->and($send('2027-09-03'))->toBe(0)
        ->and($send('2027-09-09'))->toBe(3)
        ->and($marked())->toBeTrue()
        ->and(RiskTreatment::coversAppetiteBreach($this->risk, true))->toBeFalse();

    // Password pengguna sudah melewati 90 hari pada tanggal uji ini.
    $this->officer->forceFill(['password_changed_at' => now()])->save();
    $this->actingAs($this->officer)->get(route('risks.show', $this->risk))->assertInertia(fn (Assert $page) => $page->where('risk.acceptanceExpired', true));
    $this->actingAs($this->officer)->get(route('risks.index'))->assertInertia(fn (Assert $page) => $page->where('risks.data.0.acceptanceExpired', true));

    $plan = RiskTreatment::factory()->create(['risk_id' => $this->risk->id, 'response' => TreatmentResponse::Reduce]);
    $plan->forceFill(['status' => TreatmentStatus::Approved])->save();
    expect($marked())->toBeFalse()->and($send('2027-09-20'))->toBe(0);

    $plan->forceFill(['progress' => 100, 'completed_at' => '2027-09-10'])->save();
    expect($marked())->toBeFalse();
});
