<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Data\ControlData;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Attachments\Actions\StoreAttachmentAction;
use App\Domain\Audit\Support\AuditContext;
use App\Domain\Incidents\Actions\AddIncidentActionAction;
use App\Domain\Incidents\Actions\CloseIncidentAction;
use App\Domain\Incidents\Actions\CompleteIncidentActionAction;
use App\Domain\Incidents\Actions\CreateIncidentAction;
use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use App\Domain\MasterData\Actions\CloseRiskPeriodAction;
use App\Domain\MasterData\Actions\CreateOrgUnitAction;
use App\Domain\MasterData\Actions\CreateRiskPeriodAction;
use App\Domain\MasterData\Data\RiskPeriodData;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Actions\CreateRiskAction;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateProgressUpdateAction;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Actions\GiveAcceptanceOpinionAction;
use App\Domain\Treatments\Data\ProgressDetails;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Actions\CreateUserAction;
use App\Domain\Users\Actions\GenerateUsernameAction;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\CreateApprovalDelegationAction;
use App\Domain\Workflow\Actions\ReturnToMakerAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Carbon\CarbonImmutable;
use Closure;
use Database\Seeders\DefaultRiskMatrixSeeder;
use Database\Seeders\Pdam\IncidentTypeSeeder;
use Database\Seeders\Pdam\KriLibrarySeeder;
use Database\Seeders\Pdam\LibraryTemplateSeeder;
use Database\Seeders\Pdam\RiskTaxonomySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

// Data contoh untuk demo dan screenshot: unit, pengguna, risiko, penilaian per triwulan, mitigasi, KRI, dan insiden.
// Dijalankan manual (php artisan db:seed --class="Database\Seeders\Demo\DemoDataSeeder"), tidak termasuk DatabaseSeeder.
// Seluruh data lewat Action yang sama dengan aplikasi, sehingga skor, workflow, dan audit trail konsisten.
class DemoDataSeeder extends Seeder
{
    private const array LEVELS = ['direksi' => OrgUnitLevel::Direksi, 'bagian' => OrgUnitLevel::Bagian, 'sub_bagian' => OrgUnitLevel::SubBagian, 'cabang' => OrgUnitLevel::Cabang, 'ipa' => OrgUnitLevel::Ipa];

    /** @var array<string, OrgUnit> */
    private array $units = [];

    /** @var array<string, User> */
    private array $owners = [];

    /** @var array<string, list<User>> */
    private array $officers = [];

    /** @var list<User> */
    private array $direksi = [];

    private User $riskTeamChair;

    private User $riskAdmin;

    /** @var list<RiskPeriod> */
    private array $periods = [];

    private CarbonImmutable $today;

    private const int APPETITE = 6;

    /** @var array<string, mixed> */
    private array $currentScenario = [];

    /** @var array<string, int> */
    private array $stats = ['risks' => 0, 'assessments' => 0, 'treatments' => 0, 'progress' => 0, 'kris' => 0, 'kri_values' => 0, 'incidents' => 0, 'waiting' => 0, 'skipped' => 0];

    /** @var list<string> */
    private array $errors = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh dibuat di lingkungan produksi.');
        }

        if (OrgUnit::query()->where('code', 'PRD')->exists()) {
            $this->command?->warn('Data contoh sudah ada (unit PRD ditemukan); dilewati. Jalankan di database kosong: php artisan migrate:fresh --seed.');

            return;
        }

        // Notifikasi dan antrean dimatikan agar pengisian data tidak mengirim apa pun dan tidak menumpuk job.
        Notification::fake();
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        mt_srand(2026);
        fake()->seed(2026);
        $this->today = CarbonImmutable::now((string) config('app.display_timezone'))->startOfDay();

        $this->call([
            RolesAndPermissionsSeeder::class,
            DefaultRiskMatrixSeeder::class,
            RiskTaxonomySeeder::class,
            KriLibrarySeeder::class,
            IncidentTypeSeeder::class,
            LibraryTemplateSeeder::class,
        ]);

        $this->step('Unit kerja dan pengguna', $this->seedUnitsAndUsers(...));
        $this->step('Periode dan appetite', $this->seedPeriods(...));
        $this->step('Risiko, penilaian, mitigasi, dan KRI', $this->seedRisks(...));
        $this->step('Penutupan periode lampau', $this->closePastPeriods(...));
        $this->step('Insiden dan kerugian', $this->seedIncidents(...));
        $this->step('Delegasi approval', $this->seedDelegations(...));

        $this->report();
    }

    private function step(string $label, Closure $work): void
    {
        $this->command?->info($label.' ...');
        $work();
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function as(User $user, Closure $work): mixed
    {
        Auth::setUser($user);

        return AuditContext::runAs($user, '127.0.0.1', 'demo-seeder', $work);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T|null
     */
    private function attempt(string $what, Closure $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $e) {
            $this->stats['skipped']++;
            $this->errors[] = $what.': '.$e->getMessage();

            return null;
        }
    }

    private function seedUnitsAndUsers(): void
    {
        $createUnit = app(CreateOrgUnitAction::class);
        $createUser = app(CreateUserAction::class);
        $username = app(GenerateUsernameAction::class);

        foreach (DemoCatalog::UNITS as $code => [$name, $level, $parent]) {
            $this->units[$code] = $createUnit->execute($code, $name, self::LEVELS[$level], $parent === null ? null : $this->units[$parent]->id, true);
        }

        $make = function (Role $role, array $unitIds) use ($createUser, $username): User {
            $name = fake('id_ID')->firstName().' '.fake('id_ID')->lastName();

            // Password acak yang tidak ditampilkan; Super Admin mengatur ulang lewat menu Pengguna bila akun ingin dipakai masuk.
            return $createUser->execute($name, $username->execute($name), null, [$role], $unitIds, null)->user;
        };

        $this->riskAdmin = $make(Role::RiskAdmin, []);
        $make(Role::RiskAdmin, []);

        foreach (DemoCatalog::UNITS as $code => [, , , $officerCount]) {
            if ($code === 'DIR') {
                continue;
            }

            $this->owners[$code] = $make(Role::RiskOwner, [$this->units[$code]->id]);
            $this->officers[$code] = array_map(fn (int $i): User => $make(Role::RiskOfficer, [$this->units[$code]->id]), range(1, $officerCount));
        }

        foreach (range(1, 3) as $i) {
            $this->direksi[] = $make(Role::Direksi, []);
        }
        $this->riskTeamChair = $make(Role::KetuaTimMr, []);
        foreach ([Role::DewanPengawas, Role::DewanPengawas, Role::Spi, Role::Spi] as $role) {
            $make($role, []);
        }
    }

    private function seedPeriods(): void
    {
        $create = app(CreateRiskPeriodAction::class);
        $year = $this->today->year;
        $quarter = (int) ceil($this->today->month / 3);
        $roman = ['I', 'II', 'III', 'IV'];

        $this->as($this->riskAdmin, function () use ($create, $year, $quarter, $roman): void {
            for ($q = 1; $q <= $quarter; $q++) {
                $start = CarbonImmutable::create($year, ($q - 1) * 3 + 1, 1)->startOfDay();
                $this->periods[] = $create->execute(new RiskPeriodData("Triwulan {$roman[$q - 1]} {$year}", PeriodType::Quarterly, $start, $start->addMonths(3)->subDay()));
            }
        });

        // Selera risiko ditetapkan bila Risk Admin belum mengisinya; kategori anak mewarisi dari induk.
        RiskCategory::query()->whereNull('parent_id')->whereNull('appetite')->update(['appetite' => self::APPETITE]);
    }

    /**
     * Kode kategori lama pada katalog contoh dipetakan ke kategori BPKP dan Area Proses.
     *
     * @return array{0: RiskCategory, 1: ?ProcessArea}
     */
    private function resolveTaxonomy(string $legacyCode): array
    {
        $prefix = strtok($legacyCode, '.');
        [$categoryCode, $areaName] = DemoCatalog::BPKP_MAP[$prefix] ?? ['OPR', null];

        return [
            RiskCategory::query()->where('code', $categoryCode)->firstOrFail(),
            $areaName === null ? null : ProcessArea::query()->where('name', $areaName)->first(),
        ];
    }

    private function seedRisks(): void
    {
        $kris = Kri::query()->get()->keyBy('code');

        foreach (DemoCatalog::SCENARIOS as $scenario) {
            [$category, $area] = $this->resolveTaxonomy($scenario['cat']);

            foreach ($scenario['units'] as $unitCode) {
                $this->attempt($scenario['title'].' / '.$unitCode, fn () => $this->seedRisk($scenario, $unitCode, $category, $kris, $area));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $s
     * @param  \Illuminate\Support\Collection<string, Kri>  $kris
     */
    private function seedRisk(array $s, string $unitCode, RiskCategory $category, $kris, ?ProcessArea $area): void
    {
        $this->currentScenario = $s;
        $unit = $this->units[$unitCode];
        $officer = $this->pick($this->officers[$unitCode] ?? $this->officers['UMM']);
        $owner = $this->owners[$unitCode];
        $multi = count($s['units']) > 1;

        // Tanggal identifikasi tersebar sepanjang tahun, condong ke awal tahun agar riwayat penilaian cukup panjang.
        $daysIntoYear = (int) ($this->today->startOfYear()->diffInDays($this->today) * (mt_rand(0, 100) / 100) ** 1.4);
        $identified = $this->today->startOfYear()->addDays($daysIntoYear);

        $risk = $this->as($officer, fn (): Risk => app(CreateRiskAction::class)->execute(new RiskData(
            title: $s['title'].($multi ? ' - '.$unit->name : ''),
            description: $s['desc'],
            orgUnitId: $unit->id,
            categoryId: $category->id,
            objective: $s['obj'],
            ownerId: $owner->id,
            identifiedAt: $identified,
            causes: $s['causes'],
            impacts: $s['impacts'],
            processAreaId: $area?->id,
            causeTypes: array_map(fn (): string => 'C', $s['causes']),
        ), $officer));
        $this->stats['risks']++;

        $fate = $this->weighted(['approved' => 90, 'submitted' => 4, 'returned' => 3, 'draft' => 3]);
        if ($fate === 'draft') {
            return;
        }

        $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($risk, $officer));
        if ($fate === 'submitted') {
            return;
        }
        if ($fate === 'returned') {
            $this->as($owner, fn () => app(ReturnToMakerAction::class)->execute($risk, $owner, 'Mohon lengkapi uraian penyebab dan dampak sebelum disetujui.'));

            return;
        }
        $this->as($owner, fn () => app(ApproveAction::class)->execute($risk, $owner));

        $plan = $this->planAssessments($s, $identified);

        $created = $this->createAssessments($risk, $plan, $officer);

        // BR-03: penilaian dengan residual di atas appetite hanya dapat diajukan bila risiko sudah punya penanganan.
        if (collect($plan)->contains(fn (array $p): bool => $p['resL'] * $p['resI'] > self::APPETITE)) {
            $this->treat($risk, $s, $unitCode, $officer, $owner);
        }

        $this->finalizeAssessments($created, $officer, $owner);

        if ($s['kri'] !== null && isset($kris[$s['kri']]) && mt_rand(1, 100) <= 75) {
            $this->monitor($risk, $kris[$s['kri']], $identified, $officer, $owner);
        }
    }

    /**
     * Rencana nilai tiap triwulan sejak risiko teridentifikasi; residual cenderung membaik seiring mitigasi berjalan.
     *
     * @param  array<string, mixed>  $s
     * @return list<array{index: int, inhL: int, inhI: int, resL: int, resI: int}>
     */
    private function planAssessments(array $s, CarbonImmutable $identified): array
    {
        $first = 0;
        foreach ($this->periods as $index => $period) {
            if ($period->start_date->lessThanOrEqualTo($identified)) {
                $first = $index;
            }
        }

        [$inhL, $inhI] = [$this->clamp($s['inh'][0] + $this->jitter()), $this->clamp($s['inh'][1] + $this->jitter())];
        [$resL, $resI] = [min($inhL, $this->clamp($s['res'][0] + $this->jitter())), min($inhI, $this->clamp($s['res'][1] + $this->jitter()))];
        $plan = [];

        for ($i = $first; $i < count($this->periods); $i++) {
            if ($i > $first && mt_rand(0, 100) < 45) {
                mt_rand(0, 1) === 1 ? $resL = max(1, $resL - 1) : $resI = max(1, $resI - 1);
            }

            $plan[] = ['index' => $i, 'inhL' => $inhL, 'inhI' => $inhI, 'resL' => $resL, 'resI' => $resI];
        }

        return $plan;
    }

    /**
     * Penilaian dibuat dulu sebagai draft karena kebutuhan persetujuan Direksi pada mitigasi bergantung pada penilaian terbaru.
     *
     * @param  list<array{index: int, inhL: int, inhI: int, resL: int, resI: int}>  $plan
     * @return list<array{0: RiskAssessment, 1: int}>
     */
    private function createAssessments(Risk $risk, array $plan, User $officer): array
    {
        $created = [];

        foreach ($plan as $row) {
            $data = new RiskAssessmentData(
                inherent: new ScoreInput($row['inhL'], $row['inhI'], $this->justify('inheren', $row['inhL'], $row['inhI'])),
                residual: new ScoreInput($row['resL'], $row['resI'], $this->justify('residual', $row['resL'], $row['resI'])),
                target: new ScoreInput(max(1, $row['resL'] - 1), max(1, $row['resI'] - 1), 'Target setelah seluruh mitigasi terlaksana.'),
                controls: array_map(fn (array $c): ControlData => new ControlData($c[0], ControlType::from($c[1]), $this->effectiveness($c[2]), null), $this->currentScenario['controls']),
            );

            $assessment = $this->attempt('Penilaian '.$risk->code, fn (): RiskAssessment => $this->as($officer, fn (): RiskAssessment => app(CreateRiskAssessmentAction::class)->execute($risk, $this->periods[$row['index']], $data, $officer)));
            if ($assessment !== null) {
                $this->stats['assessments']++;
                $created[] = [$assessment, $row['index']];
            }
        }

        return $created;
    }

    /**
     * Hanya triwulan terakhir yang boleh berstatus belum final; triwulan lampau disetujui agar periodenya dapat ditutup.
     *
     * @param  list<array{0: RiskAssessment, 1: int}>  $created
     */
    private function finalizeAssessments(array $created, User $officer, User $owner): void
    {
        $lastIndex = count($this->periods) - 1;

        foreach ($created as [$assessment, $index]) {
            $fate = $index === $lastIndex ? $this->weighted(['approved' => 78, 'submitted' => 10, 'returned' => 5, 'draft' => 7]) : 'approved';
            if ($fate === 'draft') {
                continue;
            }

            // Pengajuan atau persetujuan yang ditolak aturan (mis. rencana mitigasi belum disetujui) dibiarkan menunggu.
            try {
                $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($assessment, $officer));
                if ($fate === 'returned') {
                    $this->as($owner, fn () => app(ReturnToMakerAction::class)->execute($assessment, $owner, 'Mohon jelaskan dasar skor residual dan efektivitas kontrol.'));
                } elseif ($fate === 'approved') {
                    $this->as($owner, fn () => app(ApproveAction::class)->execute($assessment, $owner));
                }
            } catch (WorkflowBlockedException) {
                $this->stats['waiting']++;
            }
        }
    }
    /**
     * @param  array<string, mixed>  $s
     */
    private function treat(Risk $risk, array $s, string $unitCode, User $officer, User $owner): void
    {
        [$response, $plan, $output, $budget] = $s['tr'];
        $response = $this->weighted($response === 'reduce' ? ['reduce' => 92, 'accept' => 8] : [$response => 80, 'reduce' => 12, 'accept' => 8]);
        $accept = $response === 'accept';
        $start = $this->today->startOfYear()->addDays(mt_rand(10, max(11, (int) $this->today->startOfYear()->diffInDays($this->today) - 20)));

        $data = new TreatmentData(
            response: TreatmentResponse::from($response),
            actionPlan: $accept ? 'Dampak dan kemungkinan dinilai dapat diterima oleh unit dengan pemantauan berkala.' : $plan,
            picId: $this->pick($this->officers[$unitCode] ?? $this->officers['UMM'])->id,
            startDate: $start,
            dueDate: $start->addDays(mt_rand(120, 420)),
            budget: (string) (max(10, $budget + mt_rand(-20, 20)) * 1_000_000).'.00',
            expectedOutput: $output !== '' ? $output : 'Risiko dipantau dan dilaporkan setiap periode.',
            validUntil: $accept ? $this->today->addDays(mt_rand(30, 330)) : null,
            optionsConsidered: $accept ? 'Kurangi: biaya lebih besar daripada dampak yang mungkin terjadi. Alihkan: tidak ada pihak yang dapat menanggungnya.' : null,
            ongoingControls: $accept ? 'Pengendalian yang tercatat pada penilaian tetap berjalan.' : null,
        );

        $treatment = $this->as($officer, fn (): RiskTreatment => app(CreateTreatmentAction::class)->execute($risk, $data, $officer));
        $this->stats['treatments']++;

        $fate = $this->weighted(['approved' => 86, 'submitted' => 8, 'draft' => 6]);
        if ($fate === 'draft') {
            return;
        }

        $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($treatment, $officer));
        if ($fate === 'submitted') {
            return;
        }
        $this->as($owner, fn () => app(ApproveAction::class)->execute($treatment, $owner));

        if ($accept) {
            // Risk acceptance di atas appetite memerlukan persetujuan Direksi; sebagian dibiarkan menunggu.
            if ($treatment->refresh()->approval_steps >= RiskTreatment::DIREKSI_STEP && mt_rand(1, 100) <= 65) {
                $chair = $this->riskTeamChair;
                $this->as($chair, fn () => app(GiveAcceptanceOpinionAction::class)->execute($treatment, $chair, 'Penerimaan dapat dipertimbangkan selama pengendalian yang ada tetap berjalan dan KRI dipantau.'));
                $director = $this->pick($this->direksi);
                $this->as($director, fn () => app(ApproveAction::class)->execute($treatment, $director));
            }

            return;
        }

        $this->progress($treatment, $officer, $owner);
    }

    private function progress(RiskTreatment $treatment, User $officer, User $owner): void
    {
        $updates = mt_rand(0, 4);
        $value = 0;
        $notes = ['Pekerjaan persiapan dan pengadaan berjalan.', 'Pelaksanaan lapangan sedang berlangsung.', 'Sebagian besar pekerjaan selesai, menunggu pengujian.', 'Pekerjaan selesai dan sudah diserahterimakan.'];

        for ($i = 0; $i < $updates; $i++) {
            $value = min(100, $value + mt_rand(15, 40));
            $update = $this->attempt('Progres '.$treatment->id, fn () => $this->as($officer, fn () => app(CreateProgressUpdateAction::class)->execute($treatment->refresh(), $value, $notes[min($i, 3)], $officer, new ProgressDetails(
                realization: $value.'% pekerjaan selesai menurut laporan lapangan.',
                obstacles: $value < 100 ? 'Menunggu material dari pemasok.' : null,
                followUp: $value < 100 ? 'Memantau jadwal pengiriman setiap minggu.' : null,
            ))));
            if ($update === null) {
                return;
            }
            $this->stats['progress']++;
            $this->as($officer, fn () => app(StoreAttachmentAction::class)->execute($update, UploadedFile::fake()->image('dokumentasi-lapangan-'.($i + 1).'.jpg', 800, 600), $officer));

            if ($i === $updates - 1 && mt_rand(1, 100) <= 25) {
                return;
            }

            $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($update, $officer));
            $this->as($owner, fn () => app(ApproveAction::class)->execute($update, $owner));
        }
    }

    private function monitor(Risk $risk, Kri $kri, CarbonImmutable $identified, User $officer, User $owner): void
    {
        [$yellow, $red, $base, $spread] = DemoCatalog::KRI_PROFILE[$kri->code];

        $riskKri = $this->as($officer, fn () => app(AssignKriAction::class)->execute($risk, $kri, $yellow, $red, $officer));
        $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($riskKri, $officer));
        $this->as($owner, fn () => app(ApproveAction::class)->execute($riskKri, $owner));
        $riskKri->refresh();
        $this->stats['kris']++;

        $count = match ($kri->frequency) {
            KriFrequency::Daily => 20,
            KriFrequency::Monthly => max(3, min(12, (int) $identified->diffInMonths($this->today) + 1)),
            KriFrequency::Quarterly => 4,
            KriFrequency::Annual => 2,
        };

        $level = $base + (mt_rand(-100, 100) / 100) * $spread * 0.5;
        $drift = (mt_rand(-100, 100) / 100) * $spread * 0.08;
        $record = app(RecordKriValueAction::class);

        for ($i = $count - 1; $i >= 0; $i--) {
            $date = match ($kri->frequency) {
                KriFrequency::Daily => $this->today->subDays($i),
                KriFrequency::Monthly => $this->today->subMonths($i),
                KriFrequency::Quarterly => $this->today->subMonths($i * 3),
                KriFrequency::Annual => $this->today->subYears($i),
            };
            $level += $drift + (mt_rand(-100, 100) / 100) * $spread * 0.18;
            $value = max(0.0, $level);

            $this->attempt('Nilai KRI '.$kri->code, function () use ($record, $riskKri, $date, $value, $officer): void {
                $this->as($officer, fn () => $record->execute($riskKri, $date, number_format($value, $value < 5 ? 2 : 1, '.', ''), null, $officer, notify: false));
                $this->stats['kri_values']++;
            });
        }
    }

    private function closePastPeriods(): void
    {
        $close = app(CloseRiskPeriodAction::class);

        foreach (array_slice($this->periods, 0, -1) as $period) {
            $this->as($this->riskAdmin, fn () => $close->execute($period->refresh(), $this->riskAdmin, 'Periode berakhir dan seluruh penilaian telah difinalisasi.'));
        }
    }

    private function seedIncidents(): void
    {
        $types = IncidentType::query()->get()->keyBy('code');
        $create = app(CreateIncidentAction::class);
        $risks = Risk::query()->whereIn('status', ['approved'])->get();

        foreach (DemoCatalog::SCENARIOS as $scenario) {
            $code = $scenario['incident'] ?? null;
            if ($code === null || ! isset($types[$code])) {
                continue;
            }

            foreach ($scenario['units'] as $unitCode) {
                if (mt_rand(1, 100) > 55 || ! isset($this->owners[$unitCode])) {
                    continue;
                }

                foreach (range(1, mt_rand(1, 3)) as $n) {
                    $this->attempt('Insiden '.$code.' / '.$unitCode, fn () => $this->seedIncident($code, $types[$code], $scenario, $unitCode, $risks, $create));
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $scenario
     * @param  \Illuminate\Support\Collection<int, Risk>  $risks
     */
    private function seedIncident(string $code, IncidentType $type, array $scenario, string $unitCode, $risks, CreateIncidentAction $create): void
    {
        [$title, $description, $cause, [$min, $max]] = DemoCatalog::INCIDENTS[$code];
        $unit = $this->units[$unitCode];
        $officer = $this->pick($this->officers[$unitCode]);
        $owner = $this->owners[$unitCode];
        [$category] = $this->resolveTaxonomy($scenario['cat']);

        $occurred = $this->today->subDays(mt_rand(3, 330));
        $actual = mt_rand($min, $max) * 1_000_000;
        $recovered = (int) ($actual * (mt_rand(0, 100) < 30 ? mt_rand(5, 40) / 100 : 0));
        $location = DemoCatalog::LOCATIONS[array_rand(DemoCatalog::LOCATIONS)];
        $linked = $risks->first(fn (Risk $risk): bool => $risk->org_unit_id === $unit->id && $risk->risk_category_id === $category->id);

        $incident = $this->as($officer, fn (): Incident => $create->execute(new IncidentData(
            title: $title.' - '.$location,
            description: $description.' Lokasi: '.$location.', wilayah '.$unit->name.'.',
            cause: $cause,
            orgUnitId: $unit->id,
            typeId: $type->id,
            categoryId: $category->id,
            riskId: $linked?->id,
            occurredAt: $occurred,
            discoveredAt: $occurred->addDays(mt_rand(0, 2)),
            potentialLoss: number_format($actual * 1.6, 2, '.', ''),
            actualLoss: number_format($actual, 2, '.', ''),
            recoveryAmount: number_format($recovered, 2, '.', ''),
            verifierId: $owner->id,
            location: $location,
            immediateAction: 'Petugas mengamankan lokasi dan memberi tahu pelanggan yang terdampak.',
            disruptionHours: number_format(mt_rand(2, 48) / 2, 2, '.', ''),
            affectedCustomers: mt_rand(5, 400) * 10,
        ), $officer));
        $this->stats['incidents']++;

        $fate = $this->weighted(['closed' => 55, 'verified' => 18, 'submitted' => 14, 'draft' => 9, 'returned' => 4]);
        if ($fate === 'draft') {
            return;
        }

        $this->as($officer, fn () => app(SubmitForApprovalAction::class)->execute($incident, $officer));
        if ($fate === 'submitted') {
            return;
        }
        if ($fate === 'returned') {
            $this->as($owner, fn () => app(ReturnToMakerAction::class)->execute($incident, $owner, 'Mohon lengkapi besaran kerugian dan bukti pendukung.'));

            return;
        }
        $this->as($owner, fn () => app(ApproveAction::class)->execute($incident, $owner));

        $incident->refresh();
        $actionCount = mt_rand(1, 2);
        $steps = ['Perbaikan permanen pada titik kejadian', 'Pemeriksaan titik serupa di wilayah yang sama', 'Evaluasi prosedur dan briefing petugas'];
        $actions = [];
        for ($i = 0; $i < $actionCount; $i++) {
            $actions[] = $this->as($officer, fn () => app(AddIncidentActionAction::class)->execute($incident, $steps[$i], $officer->id, $occurred->addDays(mt_rand(10, 45)), $officer));
        }

        if ($fate === 'closed') {
            foreach ($actions as $action) {
                $this->as($officer, fn () => app(CompleteIncidentActionAction::class)->execute($action, 'Tindakan selesai dilaksanakan dan didokumentasikan.'));
            }
            $this->as($owner, fn () => app(CloseIncidentAction::class)->execute($incident->refresh(), $owner, 'Seluruh tindakan korektif selesai.'));
        } elseif ($actionCount === 2) {
            $this->as($officer, fn () => app(CompleteIncidentActionAction::class)->execute($actions[0], 'Tindakan pertama selesai dilaksanakan.'));
        }
    }

    private function seedDelegations(): void
    {
        $create = app(CreateApprovalDelegationAction::class);
        $pairs = [['PRD', 'IP1'], ['DST', 'TKN']];

        foreach ($pairs as $i => [$from, $to]) {
            $this->attempt('Delegasi '.$from, fn () => $create->execute(
                $this->owners[$from],
                $this->owners[$to],
                $this->today->subDays($i === 0 ? 2 : 0),
                $this->today->addDays($i === 0 ? 12 : 7),
                $i === 0 ? 'Dinas luar kota' : 'Cuti tahunan',
            ));
        }
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    /**
     * @param  array<string, int>  $weights
     */
    private function weighted(array $weights): string
    {
        $roll = mt_rand(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return (string) $key;
            }
        }

        return (string) array_key_first($weights);
    }

    private function jitter(): int
    {
        $roll = mt_rand(1, 100);

        return $roll <= 70 ? 0 : ($roll <= 85 ? -1 : 1);
    }

    private function clamp(int $value): int
    {
        return max(1, min(5, $value));
    }

    private function effectiveness(string $base): ControlEffectiveness
    {
        return ControlEffectiveness::from($this->weighted([$base => 75, 'partially_effective' => 15, 'ineffective' => 10]));
    }

    private function justify(string $kind, int $likelihood, int $impact): string
    {
        $freq = ['hampir tidak pernah', 'jarang', 'kadang-kadang', 'sering', 'hampir pasti'][$likelihood - 1];
        $scale = ['tidak signifikan', 'kecil', 'sedang', 'besar', 'sangat besar'][$impact - 1];

        return ucfirst($kind).": kejadian serupa {$freq} terjadi dalam 12 bulan terakhir dan dampaknya {$scale} terhadap layanan dan keuangan.";
    }

    private function report(): void
    {
        $this->command?->table(['Data', 'Jumlah'], collect($this->stats)->map(fn (int $count, string $key): array => [$key, $count])->values()->all());

        if ($this->errors !== []) {
            $this->command?->warn(count($this->errors).' item dilewati. Contoh:');
            foreach (array_slice(array_unique($this->errors), 0, 8) as $error) {
                $this->command?->line(' - '.$error);
            }
        }

        $this->command?->info('Selesai. Akun contoh memakai password acak; atur ulang lewat menu Pengguna (Super Admin) bila ingin masuk sebagai peran tertentu.');
    }
}
