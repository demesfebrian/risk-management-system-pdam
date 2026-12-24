<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Actions\RequestReportAction;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Enums\ScheduleFrequency;
use App\Domain\Reports\Exceptions\TooManyPendingReportsException;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Reports\Support\ReportOptions;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Reports\ReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// FR-RP-05: permintaan laporan standar; file dibuat queue worker lalu diunduh dari daftar di halaman ini.
class ReportController extends Controller
{
    private const int HISTORY_LIMIT = 20;

    public function index(Request $request): Response
    {
        Gate::authorize('create', GeneratedReport::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $today = CarbonImmutable::now((string) config('app.display_timezone'));
        $reports = GeneratedReport::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        return Inertia::render('reports/index', [
            'pageTranslations' => Translations::groups(['reports']),
            'values' => [
                'type' => ReportType::RiskProfile->value,
                'format' => ReportFormat::Pdf->value,
                'period' => (string) (BuildDashboardAction::defaultPeriodId($user) ?? ''),
                'unit' => '',
                'category' => '',
                'process_area' => '',
                'from' => $today->startOfYear()->toDateString(),
                'to' => $today->toDateString(),
            ],
            'options' => [
                'types' => array_map(fn (ReportType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                    'description' => $type->description(),
                    'usesPeriod' => $type->usesPeriod(),
                    'usesDateRange' => $type->usesDateRange(),
                    'usesMonitoringPresets' => $type === ReportType::RiskMonitoring,
                ], ReportType::cases()),
                'formats' => Present::options(ReportFormat::cases()),
                'periods' => RiskPeriod::query()->orderByDesc('start_date')->get()
                    ->map(fn (RiskPeriod $period): array => ['value' => (string) $period->id, 'label' => $period->name])->all(),
                'units' => array_map(fn (array $row): array => [
                    'value' => (string) $row['unit']->id,
                    'label' => $row['unit']->name,
                    'depth' => $row['depth'],
                ], ReportOptions::units($user)),
                'categories' => RiskCategory::query()->topLevel()->orderBy('code')->get()
                    ->map(fn (RiskCategory $category): array => ['value' => (string) $category->id, 'label' => $category->code.' · '.$category->name])->all(),
                'processAreas' => ProcessArea::query()->orderBy('name')->get()
                    ->map(fn (ProcessArea $area): array => ['value' => (string) $area->id, 'label' => $area->name])->all(),
            ],
            'reports' => $reports->map(fn (GeneratedReport $report): array => [
                'id' => $report->id,
                'at' => Present::dateTime($report->created_at),
                'type' => $report->type->label(),
                'format' => $report->format->label(),
                'status' => Present::status($report->status),
                'error' => $report->error,
                'fileName' => $report->file_name,
                'downloadUrl' => $report->isDownloadable() ? route('reports.download', $report) : null,
            ])->all(),
            'schedules' => ReportSchedule::query()->where('user_id', $user->id)->with(['unit', 'category'])->orderBy('id')->get()->map(fn (ReportSchedule $schedule): array => [
                'id' => $schedule->id,
                'type' => $schedule->type->value,
                'typeLabel' => $schedule->type->label(),
                'format' => $schedule->format->value,
                'formatLabel' => $schedule->format->label(),
                'frequency' => $schedule->frequency->value,
                'day' => $schedule->day,
                'unit' => $schedule->unit_id === null ? '' : (string) $schedule->unit_id,
                'unitLabel' => $schedule->unit?->name,
                'category' => $schedule->category_id === null ? '' : (string) $schedule->category_id,
                'categoryLabel' => $schedule->category?->name,
                'isActive' => $schedule->is_active,
                'lastRun' => Present::date($schedule->last_run_on),
                'urls' => ['update' => route('reports.schedules.update', $schedule), 'destroy' => route('reports.schedules.destroy', $schedule)],
            ])->all(),
            'scheduleOptions' => [
                'frequencies' => array_map(fn (ScheduleFrequency $frequency): array => ['value' => $frequency->value, 'label' => $frequency->label(), 'maxDay' => $frequency->maxDay()], ScheduleFrequency::cases()),
                'limit' => (int) config('rms.reports.max_schedules'),
            ],
            'hasEmail' => filled($user->email),
            'polling' => $reports->contains(fn (GeneratedReport $report): bool => ! $report->status->isFinished()),
            'retentionDays' => (int) config('rms.reports.retention_days'),
            'urls' => ['store' => route('reports.store'), 'storeSchedule' => route('reports.schedules.store')],
        ]);
    }

    public function store(ReportRequest $request, RequestReportAction $requestReport): RedirectResponse
    {
        try {
            $requestReport->execute($request->actor(), $request->reportType(), $request->reportFormat(), $request->filters());
        } catch (TooManyPendingReportsException $e) {
            return back()->withErrors(['type' => $e->getMessage()]);
        }

        return back()->with('status', __('reports.queued'));
    }

    public function download(GeneratedReport $report): StreamedResponse
    {
        Gate::authorize('view', $report);
        abort_unless($report->isDownloadable(), 404);

        $disk = Storage::disk((string) $report->disk);
        abort_unless($disk->exists((string) $report->path), 404);

        return $disk->download((string) $report->path, $report->file_name, [
            'Content-Type' => $report->format->mimeType(),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
