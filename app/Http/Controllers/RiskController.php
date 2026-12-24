<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Contexts\Models\RiskContextObjective;
use App\Domain\Contexts\Support\ContextObjectives;
use App\Domain\Incidents\Actions\LinkIncidentRiskAction;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskTemplate;
use App\Domain\Risks\Actions\CreateRiskAction;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Actions\ExportRiskRegisterAction;
use App\Domain\Risks\Actions\UpdateRiskAction;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Risks\Support\RiskFormOptions;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Risks\RiskRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// FR-RR-01..08: register risiko.
class RiskController extends Controller
{
    private const array TRANSLATIONS = ['risks', 'assessments', 'workflow', 'master-data'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Risk::class);
        $user = $this->actor($request);
        $filters = $this->filterInput($request);

        $risks = Risk::query()
            ->visibleTo($user)
            ->filtered(RiskFilters::fromInput(...array_values($filters)))
            ->with(['orgUnit', 'category', 'processArea', 'owner'])
            ->orderByDesc('identified_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $expiredIds = Risk::query()->whereKey($risks->getCollection()->modelKeys())->withExpiredAcceptance()->pluck('id')->all();

        return Inertia::render('risks/index', [
            'pageTranslations' => Translations::groups(self::TRANSLATIONS),
            'filters' => $filters,
            'options' => [
                'units' => Present::unitFilterOptions($user),
                'categories' => $this->categoryOptions(RiskCategory::query()->topLevel()->with(['children' => fn ($query) => $query->orderBy('code')])->orderBy('code')->get()),
                'statuses' => Present::options(RiskStatus::cases()),
                'processAreas' => ProcessArea::query()->orderBy('name')->get()
                    ->map(fn (ProcessArea $area): array => ['value' => (string) $area->id, 'label' => $area->name])->all(),
            ],
            'risks' => [
                'data' => $risks->getCollection()->map(fn (Risk $risk): array => [
                    'id' => $risk->id,
                    'code' => $risk->code,
                    'title' => $risk->title,
                    'sop' => $risk->sop_code,
                    'href' => route('risks.show', $risk),
                    'unit' => $risk->orgUnit->name,
                    'category' => $risk->category->code.' · '.$risk->category->name,
                    'processArea' => $risk->processArea?->name,
                    'owner' => $risk->owner->name,
                    'identifiedAt' => Present::date($risk->identified_at),
                    'status' => Present::status($risk->status),
                    'needsReassessment' => $risk->needs_reassessment,
                    'acceptanceExpired' => in_array($risk->id, $expiredIds, true),
                ])->all(),
                'meta' => Present::pagination($risks),
            ],
            'can' => [
                'create' => $user->can('create', Risk::class),
                'import' => $user->can('create', RiskImport::class),
            ],
            'urls' => [
                'index' => route('risks.index'),
                'create' => route('risks.create'),
                'import' => route('risks.import'),
                'export' => route('risks.export'),
            ],
        ]);
    }

    // FR-RR-07: ekspor mengikuti filter yang sedang dipakai dan pembatasan data per unit.
    public function export(Request $request, ExportRiskRegisterAction $exportRegister): StreamedResponse
    {
        Gate::authorize('viewAny', Risk::class);

        $spreadsheet = $exportRegister->execute($this->actor($request), RiskFilters::fromInput(...array_values($this->filterInput($request))));
        $filename = 'register-risiko-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Risk::class);
        $user = $this->actor($request);

        $values = [
            'title' => '',
            'description' => '',
            'org_unit_id' => '',
            'risk_category_id' => '',
            'process_area_id' => '',
            'public_health' => false,
            'risk_context_objective_id' => '',
            'objective' => '',
            'sop_code' => '',
            'sop_reference' => '',
            'owner_id' => '',
            'identified_at' => now(config('app.display_timezone'))->toDateString(),
            'causes' => [''],
            'cause_types' => [''],
            'impacts' => [''],
            'incident' => null,
        ];

        // Unit yang ditetapkan langsung ke pengguna dipilih otomatis bila hanya satu; sub-unitnya tetap bisa dipilih.
        $assigned = $user->orgUnits()->where('is_active', true)->pluck('org_units.id');
        if ($assigned->count() === 1) {
            $values['org_unit_id'] = (string) $assigned->first();
        }

        // FR-LE-04: risiko diusulkan dari laporan insiden.
        $incident = RiskFormOptions::sourceIncident($user, $request->integer('incident'));
        if ($incident !== null) {
            $values = [
                ...$values,
                'title' => $incident->title,
                'description' => $incident->description,
                'risk_category_id' => (string) $incident->risk_category_id,
                'identified_at' => $incident->discovered_at->toDateString(),
                'causes' => [$incident->cause],
                'cause_types' => [''],
                'incident' => $incident->id,
            ];
            if (in_array($incident->org_unit_id, RiskFormOptions::unitIds($user), true)) {
                $values['org_unit_id'] = (string) $incident->org_unit_id;
            }
        }

        // Risk Owner dipilih otomatis bila unit terpilih hanya punya satu calon.
        $owners = RiskFormOptions::ownerIds($values['org_unit_id'] !== '' ? (int) $values['org_unit_id'] : null);
        if (count($owners) === 1) {
            $values['owner_id'] = (string) $owners[0];
        }

        return $this->form($user, null, $values, $incident !== null);
    }

    public function store(RiskRequest $request, CreateRiskAction $createRisk, LinkIncidentRiskAction $linkIncident): RedirectResponse
    {
        Gate::authorize('create', Risk::class);
        $user = $this->actor($request);

        $risk = $createRisk->execute($request->toData(), $user);

        $incident = RiskFormOptions::sourceIncident($user, $request->integer('incident'));
        if ($incident !== null && $incident->org_unit_id === $risk->org_unit_id) {
            $linkIncident->execute($incident, $risk);
        }

        return to_route('risks.show', $risk)->with('status', __('risks.flash.created', ['code' => $risk->code]));
    }

    public function show(Request $request, Risk $risk): Response
    {
        Gate::authorize('view', $risk);
        $user = $this->actor($request);

        $risk->load(['orgUnit', 'category.parent', 'processArea', 'contextObjective.context.period', 'owner', 'creator', 'causes', 'impacts', 'treatments.pic', 'kris.kri', 'kris.latestValue', 'kris.risk', 'incidents']);

        // FR-RR-08: riwayat skor per periode, terbaru di atas.
        $assessments = $risk->assessments()
            ->with(['period', 'matrix', 'scores'])
            ->get()
            ->each(fn (RiskAssessment $assessment) => $assessment->setRelation('risk', $risk))
            ->sortByDesc(fn (RiskAssessment $assessment): string => $assessment->period->start_date->toDateString())
            ->values();

        return Inertia::render('risks/show', [
            'pageTranslations' => Translations::groups([...self::TRANSLATIONS, 'treatments', 'kri', 'incidents']),
            'risk' => [
                'id' => $risk->id,
                'code' => $risk->code,
                'title' => $risk->title,
                'description' => $risk->description,
                'unit' => $risk->orgUnit->code.' · '.$risk->orgUnit->name,
                'categoryParent' => $risk->category->parent?->name,
                'category' => $risk->category->code.' · '.$risk->category->name,
                'processArea' => $risk->processArea?->name,
                'publicHealth' => $risk->public_health,
                'acceptanceAllowed' => $risk->acceptanceAllowed(),
                'contextObjective' => $risk->contextObjective === null ? null : [
                    'summary' => $risk->contextObjective->summary(),
                    'period' => $risk->contextObjective->context->period->name,
                    'href' => route('contexts.show', $risk->contextObjective->context),
                ],
                'objective' => $risk->objective,
                'sopCode' => $risk->sop_code,
                'sopReference' => $risk->sop_reference,
                'owner' => $risk->owner->name,
                'identifiedAt' => Present::date($risk->identified_at),
                'creator' => $risk->creator->name,
                'createdAt' => Present::dateTime($risk->created_at),
                'status' => Present::status($risk->status),
                'needsReassessment' => $risk->needs_reassessment,
                'acceptanceExpired' => Risk::query()->whereKey($risk->id)->withExpiredAcceptance()->exists(),
                'causes' => $risk->causes->pluck('description')->all(),
                'causeTypes' => $risk->causes->map(fn ($cause): ?string => $cause->controllability)->all(),
                'impacts' => $risk->impacts->pluck('description')->all(),
            ],
            'scoreTypes' => array_map(fn (ScoreType $type): array => ['value' => $type->value, 'label' => $type->label()], ScoreType::cases()),
            'assessments' => $assessments->map(fn (RiskAssessment $assessment): array => [
                'id' => $assessment->id,
                'href' => route('assessments.show', $assessment),
                'period' => $assessment->period->name,
                'matrix' => $assessment->matrix->name,
                'exceedsAppetite' => $assessment->exceedsAppetite(),
                'scores' => array_combine(
                    array_map(fn (ScoreType $type): string => $type->value, ScoreType::cases()),
                    array_map(fn (ScoreType $type): ?array => Present::score($assessment->score($type)), ScoreType::cases()),
                ),
                'status' => Present::status($assessment->status),
            ])->all(),
            'treatments' => RowPresenter::treatments($risk->treatments),
            'kris' => RowPresenter::kris($risk->kris),
            'incidents' => $user->can('viewAny', Incident::class) ? RowPresenter::incidents($risk->incidents) : null,
            'attachments' => RowPresenter::attachments($risk, $user, __('risks.attachments.title'), __('risks.attachments.help')),
            'workflow' => Present::workflow($risk, $user, $risk->owner->name),
            'can' => [
                'update' => $user->can('update', $risk),
                'delete' => $user->can('delete', $risk),
                'assess' => $user->can('create', [RiskAssessment::class, $risk]),
                'createTreatment' => $user->can('create', [RiskTreatment::class, $risk]),
                'assignKri' => $user->can('create', [RiskKri::class, $risk]),
            ],
            'urls' => [
                'index' => route('risks.index'),
                'edit' => route('risks.edit', $risk),
                'destroy' => route('risks.destroy', $risk),
                'assess' => route('risks.assessments.create', $risk),
                'createTreatment' => route('risks.treatments.create', $risk),
                'assignKri' => route('risks.kri.create', $risk),
            ],
        ]);
    }

    public function edit(Request $request, Risk $risk): Response
    {
        Gate::authorize('update', $risk);

        $risk->load(['causes', 'impacts']);

        return $this->form($this->actor($request), $risk, [
            'title' => $risk->title,
            'description' => (string) $risk->description,
            'org_unit_id' => (string) $risk->org_unit_id,
            'risk_category_id' => (string) $risk->risk_category_id,
            'process_area_id' => (string) $risk->process_area_id,
            'public_health' => $risk->public_health,
            'risk_context_objective_id' => (string) $risk->risk_context_objective_id,
            'objective' => (string) $risk->objective,
            'sop_code' => (string) $risk->sop_code,
            'sop_reference' => (string) $risk->sop_reference,
            'owner_id' => (string) $risk->owner_id,
            'identified_at' => $risk->identified_at->toDateString(),
            'causes' => $risk->causes->pluck('description')->values()->all() ?: [''],
            'cause_types' => $risk->causes->map(fn ($cause): string => (string) $cause->controllability)->values()->all() ?: [''],
            'impacts' => $risk->impacts->pluck('description')->values()->all() ?: [''],
            'incident' => null,
        ]);
    }

    public function update(RiskRequest $request, Risk $risk, UpdateRiskAction $updateRisk): RedirectResponse
    {
        Gate::authorize('update', $risk);

        $risk = $updateRisk->execute($risk, $request->toData());

        return to_route('risks.show', $risk)->with('status', __('risks.flash.updated', ['code' => $risk->code]));
    }

    public function destroy(Risk $risk, DeleteRiskAction $deleteRisk): RedirectResponse
    {
        Gate::authorize('delete', $risk);

        $code = $risk->code;

        // Penilaian pada periode tertutup (BR-05) atau yang sudah diajukan (BR-04) tidak boleh ikut terhapus.
        try {
            $deleteRisk->execute($risk);
        } catch (PeriodClosedException|LogicException) {
            return back()->with('error', __('risks.delete_blocked'));
        }

        return to_route('risks.index')->with('status', __('risks.flash.deleted', ['code' => $code]));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function form(User $user, ?Risk $risk, array $values, bool $fromIncident = false): Response
    {
        $units = RiskFormOptions::units($user, $risk);

        // Calon Risk Owner per unit dikirim sekaligus agar pilihan langsung berganti saat unit diubah.
        $owners = [];
        foreach ($units as $row) {
            $owners[(string) $row['unit']->id] = Risk::ownerCandidatesFor($row['unit'])
                ->map(fn (User $owner): array => ['value' => (string) $owner->id, 'label' => $owner->name])
                ->all();
        }

        $unitIds = array_map(fn (array $row): int => $row['unit']->id, $units);
        $objectives = [];
        foreach (ContextObjectives::forUnits($unitIds, $risk) as $unitId => $list) {
            $objectives[(string) $unitId] = $list->map(fn (RiskContextObjective $objective): array => [
                'value' => (string) $objective->id,
                'label' => $objective->summary().' · '.$objective->context->period->name,
            ])->values()->all();
        }

        return Inertia::render('risks/form', [
            'pageTranslations' => Translations::groups(['risks', 'master-data', 'incidents']),
            'risk' => $risk === null ? null : ['code' => $risk->code, 'title' => $risk->title],
            'values' => $values,
            'fromIncident' => $fromIncident,
            'maxFactors' => Risk::MAX_FACTORS,
            'library' => $risk !== null ? [] : RiskTemplate::query()->where('is_active', true)->orderBy('code')->get()->map(fn (RiskTemplate $template): array => [
                'value' => (string) $template->id,
                'label' => $template->code.' · '.$template->title,
                'title' => $template->title,
                'description' => $template->description ?? '',
                'categoryId' => $template->risk_category_id === null ? '' : (string) $template->risk_category_id,
                'causes' => $template->causes,
                'impacts' => $template->impacts,
            ])->all(),
            'options' => [
                'units' => array_map(fn (array $row): array => [
                    'value' => (string) $row['unit']->id,
                    'label' => $row['unit']->code.' · '.$row['unit']->name,
                    'depth' => $row['depth'],
                ], $units),
                'categories' => $this->categoryOptions(RiskFormOptions::categories($risk)),
                'processAreas' => RiskFormOptions::processAreas($risk)->map(fn ($area): array => ['value' => (string) $area->id, 'label' => $area->name])->all(),
                'owners' => $owners,
                'objectives' => (object) $objectives,
            ],
            'unitsWithContext' => ContextObjectives::approvedContexts($unitIds)->keys()->map(fn (int $id): string => (string) $id)->values()->all(),
            'urls' => [
                'submit' => $risk === null ? route('risks.store') : route('risks.update', $risk),
                'cancel' => $risk === null ? route('risks.index') : route('risks.show', $risk),
            ],
        ]);
    }

    /**
     * @param  iterable<RiskCategory>  $categories
     * @return list<array{value: string, label: string, depth: int}>
     */
    private function categoryOptions(iterable $categories): array
    {
        $options = [];
        foreach ($categories as $parent) {
            $options[] = ['value' => (string) $parent->id, 'label' => $parent->code.' · '.$parent->name, 'depth' => 0];
            foreach ($parent->children as $child) {
                $options[] = ['value' => (string) $child->id, 'label' => $child->code.' · '.$child->name, 'depth' => 1];
            }
        }

        return $options;
    }

    /**
     * @return array{search: string, unit: string, category: string, status: string, process_area: string}
     */
    private function filterInput(Request $request): array
    {
        return [
            'search' => $request->string('search')->toString(),
            'unit' => $request->string('unit')->toString(),
            'category' => $request->string('category')->toString(),
            'status' => $request->string('status')->toString(),
            'process_area' => $request->string('process_area')->toString(),
            'reassessment' => $request->string('reassessment')->toString(),
        ];
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
