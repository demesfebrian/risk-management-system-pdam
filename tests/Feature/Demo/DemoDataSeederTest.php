<?php

declare(strict_types=1);

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\KriValue;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Database\Seeders\Demo\DemoDataSeeder;
use Illuminate\Support\Facades\Storage;

// Menjaga seeder tetap sejalan dengan aturan bisnis: bila Action atau aturan workflow berubah, seeder yang rusak akan gagal di sini.
it('builds a coherent demo data set through the real actions', function () {
    Storage::fake('attachments');

    $this->seed(DemoDataSeeder::class);

    expect(Risk::count())->toBeGreaterThanOrEqual(100)
        ->and(RiskAssessment::count())->toBeGreaterThanOrEqual(250)
        ->and(RiskTreatment::count())->toBeGreaterThanOrEqual(30)
        ->and(KriValue::count())->toBeGreaterThanOrEqual(200)
        ->and(Incident::count())->toBeGreaterThanOrEqual(50)
        ->and(OrgUnit::count())->toBe(14)
        ->and(User::count())->toBeGreaterThanOrEqual(35);

    $periods = RiskPeriod::orderBy('start_date')->get();
    expect($periods->last()->status)->toBe(PeriodStatus::Open)
        ->and($periods->slice(0, -1)->every(fn (RiskPeriod $p): bool => $p->status === PeriodStatus::Closed))->toBeTrue();

    // BR-01 dan BR-02: skor residual tidak melebihi inheren pada data contoh.
    expect(RiskAssessment::with('scores')->get()->every(function (RiskAssessment $a): bool {
        $scores = $a->scores->keyBy(fn ($s) => $s->type->value);

        return $scores['residual']->score <= $scores['inherent']->score;
    }))->toBeTrue();

    // Tidak ada akun dengan password yang bisa ditebak: semua wajib ganti password.
    expect(User::where('must_change_password', false)->count())->toBe(0);
});

it('skips when demo data already exists', function () {
    Storage::fake('attachments');

    $this->seed(DemoDataSeeder::class);
    $risks = Risk::count();

    $this->seed(DemoDataSeeder::class);

    expect(Risk::count())->toBe($risks);
});
