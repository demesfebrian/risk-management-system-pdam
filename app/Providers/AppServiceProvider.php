<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Notifications\Listeners\EscalateSubmittedIncident;
use App\Domain\Notifications\Listeners\SendWorkflowNotifications;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Workflow\Events\WorkflowTransitioned;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Alias tetap untuk relasi polimorfik (lampiran, persetujuan) agar data tidak bergantung pada nama class PHP.
        Relation::morphMap([
            'risk' => Risk::class,
            'risk_context' => RiskContext::class,
            'risk_assessment' => RiskAssessment::class,
            'risk_treatment' => RiskTreatment::class,
            'treatment_progress_update' => TreatmentProgressUpdate::class,
            'treatment_extension' => TreatmentExtension::class,
            'risk_kri' => RiskKri::class,
            'incident' => Incident::class,
            'team_report' => TeamReport::class,
        ]);

        // Listener di app/Domain tidak ikut event discovery Laravel, jadi didaftarkan di sini.
        Event::listen(WorkflowTransitioned::class, SendWorkflowNotifications::class);
        Event::listen(WorkflowTransitioned::class, EscalateSubmittedIncident::class);

        // FR-UM-07: panjang minimal 12 karakter.
        Password::defaults(fn () => Password::min(12)->max(128));

        // Lapisan kedua di atas penguncian akun: membatasi tebakan username yang tidak ada.
        // Dikembalikan sebagai error form, bukan halaman 429, agar tampil di form login.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)
            ->by(Str::lower((string) $request->input('username')).'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => back()->withInput($request->only('username'))->withErrors([
                'username' => __('auth.throttle', ['seconds' => (int) ($headers['Retry-After'] ?? 60)]),
            ])));

    }
}
