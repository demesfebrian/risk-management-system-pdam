<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\Reports\Actions\BuildTeamReportAction;
use App\Domain\Reports\Actions\CollectTeamReportFactsAction;
use App\Domain\Reports\Actions\CreateTeamReportAction;
use App\Domain\Reports\Actions\DeleteTeamReportAction;
use App\Domain\Reports\Actions\PublishTeamReportAction;
use App\Domain\Reports\Actions\RenderTeamReportFileAction;
use App\Domain\Reports\Actions\UpdateTeamReportAction;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\TeamReportStatus;
use App\Domain\Reports\Exceptions\TeamReportIncompleteException;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\ReportSnapshot;
use App\Domain\Reports\Support\ReportValue;
use App\Domain\Reports\Support\TeamReportSchedule;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Reports\StoreTeamReportRequest;
use App\Http\Requests\Reports\UpdateTeamReportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

// FR-RP-08: laporan bulanan, triwulanan, dan tahunan Tim MR (Formulir D.9).
class TeamReportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TeamReport::class);
        $user = $this->actor($request);
        $canCreate = $user->can('create', TeamReport::class);

        $reports = TeamReport::query()
            ->when(! $canCreate, fn (Builder $query) => $query->where('status', TeamReportStatus::Published))
            ->select(['id', 'type', 'start_date', 'end_date', 'status', 'published_at', 'published_by'])
            ->with('publisher')
            ->withCount('attachments')
            ->orderByDesc('end_date')
            ->orderByDesc('type')
            ->paginate(20);

        return Inertia::render('team-reports/index', [
            'pageTranslations' => Translations::groups(['team-reports']),
            'reports' => [
                'data' => $reports->getCollection()->map(fn (TeamReport $report): array => [
                    'id' => $report->id,
                    'href' => route('team-reports.show', $report),
                    'title' => $report->title(),
                    'range' => Present::date($report->start_date).' - '.Present::date($report->end_date),
                    'due' => Present::date($report->dueDate()),
                    'late' => $this->isLate($report),
                    'publishedAt' => Present::dateTime($report->published_at),
                    'publisher' => $report->publisher?->name,
                    'scans' => (int) $report->getAttribute('attachments_count'),
                    'status' => Present::status($report->status),
                ])->all(),
                'meta' => Present::pagination($reports),
            ],
            'types' => $canCreate ? $this->createOptions() : [],
            'can' => ['create' => $canCreate],
            'urls' => ['store' => route('team-reports.store')],
        ]);
    }

    public function store(StoreTeamReportRequest $request, CreateTeamReportAction $createReport): RedirectResponse
    {
        $report = $createReport->execute($request->type(), $request->startDate(), $this->actor($request));

        return to_route('team-reports.show', $report)->with('status', __('team-reports.flash.created'));
    }

    public function show(Request $request, TeamReport $teamReport, BuildTeamReportAction $buildReport, CollectTeamReportFactsAction $collectFacts): Response
    {
        Gate::authorize('view', $teamReport);
        $user = $this->actor($request);
        $canEdit = $user->can('edit', $teamReport);
        $document = $teamReport->isPublished() ? ReportSnapshot::unpack((array) $teamReport->content) : $buildReport->execute($teamReport, $user);

        $topRisks = $canEdit && $teamReport->type !== PeriodType::Monthly
            ? $buildReport->topRisks($collectFacts->execute($teamReport))->values()->map(fn (RiskAssessment $assessment): array => [
                'risk_id' => $assessment->risk_id,
                'code' => $assessment->risk->code,
                'title' => $assessment->risk->title,
                'text' => $teamReport->risk_decisions[$assessment->risk_id] ?? '',
            ])->all()
            : [];

        return Inertia::render('team-reports/show', [
            'pageTranslations' => Translations::groups(['team-reports', 'reports', 'risks']),
            'report' => [
                'title' => $teamReport->title(),
                'status' => Present::status($teamReport->status),
                'due' => Present::date($teamReport->dueDate()),
                'late' => $this->isLate($teamReport),
                'hasEnded' => $teamReport->hasEnded(),
                'isMonthly' => $teamReport->type === PeriodType::Monthly,
                'narrative' => collect(['decisions', ...($teamReport->type === PeriodType::Annual ? TeamReport::ANNUAL_FIELDS : [])])
                    ->map(fn (string $field): array => ['name' => $field, 'label' => __('team-reports.fields.'.$field), 'value' => (string) $teamReport->getAttribute($field)])
                    ->all(),
                'topRisks' => $topRisks,
            ],
            'document' => $this->document($document),
            'attachments' => $teamReport->isPublished()
                ? RowPresenter::attachments($teamReport, $user, __('team-reports.scan.title'), __('team-reports.scan.help'))
                : null,
            'can' => [
                'edit' => $canEdit,
                'publish' => $user->can('publish', $teamReport),
                'delete' => $user->can('delete', $teamReport),
            ],
            'urls' => [
                'index' => route('team-reports.index'),
                'update' => route('team-reports.update', $teamReport),
                'publish' => route('team-reports.publish', $teamReport),
                'destroy' => route('team-reports.destroy', $teamReport),
                'pdf' => route('team-reports.download', [$teamReport, ReportFormat::Pdf->value]),
                'xlsx' => route('team-reports.download', [$teamReport, ReportFormat::Xlsx->value]),
            ],
        ]);
    }

    public function update(UpdateTeamReportRequest $request, TeamReport $teamReport, UpdateTeamReportAction $updateReport): RedirectResponse
    {
        $updateReport->execute($teamReport, $request->narrative());

        return back()->with('status', __('team-reports.flash.saved'));
    }

    public function publish(Request $request, TeamReport $teamReport, PublishTeamReportAction $publishReport): RedirectResponse
    {
        Gate::authorize('publish', $teamReport);

        try {
            $publishReport->execute($teamReport, $this->actor($request));
        } catch (TeamReportIncompleteException $exception) {
            $fields = array_map(fn (string $field): string => __('team-reports.fields.'.$field), $exception->fields);

            return back()->with('error', __('team-reports.errors.incomplete', ['fields' => implode(', ', $fields)]));
        } catch (LogicException) {
            return back()->with('error', __('team-reports.errors.cannot_publish'));
        }

        return back()->with('status', __('team-reports.flash.published'));
    }

    public function destroy(TeamReport $teamReport, DeleteTeamReportAction $deleteReport): RedirectResponse
    {
        Gate::authorize('delete', $teamReport);
        $deleteReport->execute($teamReport);

        return to_route('team-reports.index')->with('status', __('team-reports.flash.deleted'));
    }

    public function download(Request $request, TeamReport $teamReport, ReportFormat $format, RenderTeamReportFileAction $renderFile): HttpResponse
    {
        Gate::authorize('view', $teamReport);

        $name = Str::slug($teamReport->title()).($teamReport->isPublished() ? '' : '-draft').'.'.$format->value;

        return response($renderFile->execute($teamReport, $format, $this->actor($request)), 200, [
            'Content-Type' => $format === ReportFormat::Pdf ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    private function isLate(TeamReport $report): bool
    {
        $due = $report->dueDate();
        $settled = $report->published_at?->copy()->timezone((string) config('app.display_timezone')) ?? CarbonImmutable::now((string) config('app.display_timezone'));

        return $due !== null && $settled->toDateString() > $due->toDateString();
    }

    /**
     * @return list<array{value: string, label: string, periods: list<array{value: string, label: string}>}>
     */
    private function createOptions(): array
    {
        $today = CarbonImmutable::now((string) config('app.display_timezone'));
        $existing = TeamReport::query()->get(['id', 'type', 'start_date'])->map(fn (TeamReport $report): string => $report->type->value.$report->start_date->toDateString())->all();

        return array_map(fn (PeriodType $type): array => [
            'value' => $type->value,
            'label' => $type->label(),
            'periods' => array_values(array_map(
                fn (CarbonImmutable $date): array => ['value' => $date->toDateString(), 'label' => $type->suggestedName($date)],
                array_filter(TeamReportSchedule::startDates($type, $today), fn (CarbonImmutable $date): bool => ! in_array($type->value.$date->toDateString(), $existing, true)),
            )),
        ], PeriodType::cases());
    }

    /**
     * Lampiran hanya disebut jumlah barisnya; isinya bisa ribuan baris dan lengkap di PDF serta Excel.
     *
     * @return array<string, mixed>
     */
    private function document(ReportDocument $document): array
    {
        $attachments = array_values(array_filter($document->sections, fn (ReportSection $section): bool => $section->attachment));

        return [
            'meta' => $document->meta,
            'sections' => array_values(array_map(fn (ReportSection $section): array => [
                'title' => $section->title,
                'columns' => array_map(fn (ReportColumn $column): array => ['label' => $column->label, 'numeric' => $column->type->isNumeric()], $section->columns),
                'rows' => array_map(fn (array $row): array => $this->cells($row, $section->columns), $section->rows),
                'footer' => $section->footer !== null ? $this->cells($section->footer, $section->columns) : null,
                'note' => $section->note,
                'text' => $section->text,
            ], array_filter($document->sections, fn (ReportSection $section): bool => ! $section->attachment))),
            'attachments' => array_map(fn (ReportSection $section): array => ['title' => $section->title, 'rows' => count($section->rows)], $attachments),
        ];
    }

    /**
     * @param  list<mixed>  $row
     * @param  list<ReportColumn>  $columns
     * @return list<array{text: string, background: ?string, color: ?string}>
     */
    private function cells(array $row, array $columns): array
    {
        return array_map(fn (mixed $value, ReportColumn $column): array => [
            'text' => ReportValue::text($value, $column->type),
            'background' => $value instanceof ReportCell ? $value->background : null,
            'color' => $value instanceof ReportCell ? $value->textColor : null,
        ], $row, $columns);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
