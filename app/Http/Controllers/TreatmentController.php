<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Actions\CreateTreatmentAction;
use App\Domain\Treatments\Actions\DeleteTreatmentAction;
use App\Domain\Treatments\Actions\GiveAcceptanceOpinionAction;
use App\Domain\Treatments\Actions\RenderAcceptancePdfAction;
use App\Domain\Treatments\Actions\UpdateTreatmentAction;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Treatments\Support\OpinionGivers;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Treatments\AcceptanceOpinionRequest;
use App\Http\Requests\Treatments\TreatmentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// FR-RT-01..09: rencana mitigasi dan risk acceptance.
class TreatmentController extends Controller
{
    private const array TRANSLATIONS = ['treatments', 'workflow', 'master-data'];

    // FR-RT-04: daftar rencana mitigasi dengan status pemantauan per unit.
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskTreatment::class);
        $user = $this->actor($request);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'unit' => $request->string('unit')->toString(),
            'status' => $request->string('status')->toString(),
            'monitoring' => $request->string('monitoring')->toString(),
        ];
        $unitId = ctype_digit($filters['unit']) ? (int) $filters['unit'] : null;

        $treatments = RiskTreatment::query()
            ->visibleTo($user)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('action_plan', 'like', $term)
                    ->orWhereHas('risk', fn (Builder $risk) => $risk->where('code', 'like', $term)));
            })
            ->when($unitId, fn (Builder $query, int $id) => $query->whereHas('risk', fn (Builder $risk) => $risk->whereIn('org_unit_id', OrgUnit::withDescendantIds([$id]))))
            ->when(TreatmentStatus::tryFrom($filters['status']), fn (Builder $query, TreatmentStatus $status) => $query->where('status', $status))
            ->when(TreatmentProgressStatus::tryFrom($filters['monitoring']), fn (Builder $query, TreatmentProgressStatus $status) => $query->withProgressStatus($status))
            ->with(['risk', 'pic'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('treatments/index', [
            'pageTranslations' => Translations::groups(['treatments', 'risks']),
            'filters' => $filters,
            'options' => [
                'units' => Present::unitFilterOptions($user),
                'statuses' => Present::options(TreatmentStatus::cases()),
                'monitoring' => Present::options(TreatmentProgressStatus::cases()),
            ],
            'treatments' => [
                'data' => RowPresenter::treatments($treatments->getCollection()),
                'meta' => Present::pagination($treatments),
            ],
            'urls' => ['index' => route('treatments.index')],
        ]);
    }

    public function create(Request $request, Risk $risk): Response
    {
        Gate::authorize('create', [RiskTreatment::class, $risk]);

        return $this->form($risk, null, [
            'response' => '',
            'action_plan' => '',
            'pic_id' => '',
            'start_date' => RiskTreatment::today()->toDateString(),
            'due_date' => '',
            'budget' => '',
            'expected_output' => '',
            'valid_until' => '',
            'options_considered' => '',
            // Diisi awal dari penilaian dan KRI risiko agar tidak diketik ulang; tetap dapat diubah.
            'ongoing_controls' => (string) $risk->latestAssessment()?->controls->pluck('name')->implode("\n"),
            'monitored_kris' => $risk->kris()->with('kri')->get()->pluck('kri.name')->implode("\n"),
        ]);
    }

    public function store(TreatmentRequest $request, Risk $risk, CreateTreatmentAction $createTreatment): RedirectResponse
    {
        $treatment = $createTreatment->execute($risk, $request->toData(), $this->actor($request));

        return to_route('treatments.show', $treatment)->with('status', __('treatments.flash.created'));
    }

    public function show(Request $request, RiskTreatment $treatment): Response
    {
        Gate::authorize('view', $treatment);
        $user = $this->actor($request);

        $treatment->load(['risk.owner', 'pic', 'creator', 'progressUpdates.creator', 'extensions', 'opinions.user']);
        $isPlan = $treatment->response->requiresActionPlan();
        $monitoring = $treatment->progressStatus();

        // Selama masih bisa diubah, jalur persetujuan dihitung dari penilaian terbaru; setelah diajukan, dari yang ditetapkan saat itu.
        $needsDireksi = $treatment->status->isEditable()
            ? $treatment->requiresDireksiApproval()
            : $treatment->approval_steps >= RiskTreatment::DIREKSI_STEP;
        $atDireksiStep = $treatment->status === TreatmentStatus::Submitted && $treatment->approval_step >= RiskTreatment::DIREKSI_STEP;

        return Inertia::render('treatments/show', [
            'pageTranslations' => Translations::groups(self::TRANSLATIONS),
            'treatment' => [
                'id' => $treatment->id,
                'heading' => $treatment->response->label().': '.Str::limit($treatment->action_plan, 80),
                'response' => $treatment->response->label(),
                'isPlan' => $isPlan,
                'actionPlan' => $treatment->action_plan,
                'needsDireksi' => $needsDireksi,
                'pic' => $treatment->pic?->name,
                'startDate' => Present::date($treatment->start_date),
                'dueDate' => Present::date($treatment->due_date),
                'budget' => $treatment->budget !== null ? Number::format((float) $treatment->budget, locale: 'id') : null,
                'expectedOutput' => $treatment->expected_output,
                'validUntil' => Present::date($treatment->valid_until),
                'expired' => $treatment->isExpiredAcceptance(),
                'optionsConsidered' => $treatment->options_considered,
                'ongoingControls' => $treatment->ongoing_controls,
                'monitoredKris' => $treatment->monitored_kris,
                'residual' => $isPlan ? null : $treatment->residualSummary(),
                'progress' => $treatment->progress,
                'completedAt' => Present::date($treatment->completed_at),
                'creator' => $treatment->creator->name,
                'createdAt' => Present::dateTime($treatment->created_at),
                'status' => Present::status($treatment->status),
                'monitoring' => $monitoring !== null ? Present::status($monitoring) : null,
            ],
            'risk' => ['code' => $treatment->risk->code, 'title' => $treatment->risk->title, 'href' => $user->can('view', $treatment->risk) ? route('risks.show', $treatment->risk) : null],
            'opinion' => $isPlan || ! $needsDireksi ? null : [
                'awaiting' => $treatment->awaitsOpinion(),
                'givers' => $treatment->awaitsOpinion() ? OpinionGivers::for($treatment)->pluck('name')->all() : [],
                'entries' => $treatment->opinions->sortByDesc('id')->values()->map(fn (RiskAcceptanceOpinion $opinion): array => [
                    'id' => $opinion->id,
                    'text' => $opinion->opinion,
                    'user' => $opinion->user->name,
                    'capacity' => $opinion->capacity->label(),
                    'at' => Present::dateTime($opinion->created_at),
                    'current' => $opinion->id === $treatment->opinion_id,
                ])->all(),
            ],
            'progressUpdates' => $treatment->progressUpdates->sortByDesc('id')->values()->map(fn (TreatmentProgressUpdate $update): array => [
                'id' => $update->id,
                'href' => route('treatments.progress.show', $update),
                'progress' => $update->progress,
                'note' => Str::limit($update->note, 80),
                'creator' => $update->creator->name,
                'at' => $update->created_at->timezone((string) config('app.display_timezone'))->format('d/m/Y'),
                'status' => Present::status($update->status),
            ])->all(),
            'extensions' => $treatment->extensions->sortByDesc('id')->values()->map(fn (TreatmentExtension $extension): array => [
                'id' => $extension->id,
                'href' => route('treatments.extensions.show', $extension),
                'previousDueDate' => Present::date($extension->previous_due_date),
                'requestedDueDate' => Present::date($extension->requested_due_date),
                'reason' => Str::limit($extension->reason, 80),
                'status' => Present::status($extension->status),
            ])->all(),
            'workflow' => Present::workflow($treatment, $user, $atDireksiStep ? Role::Direksi->label() : $treatment->risk->owner->name),
            'can' => [
                'update' => $user->can('update', $treatment),
                'delete' => $user->can('delete', $treatment),
                'addProgress' => $isPlan && $user->can('addProgress', $treatment),
                'requestExtension' => $isPlan && $user->can('requestExtension', $treatment),
                'giveOpinion' => $user->can('giveOpinion', $treatment),
            ],
            'urls' => [
                'index' => route('treatments.index'),
                'edit' => route('treatments.edit', $treatment),
                'destroy' => route('treatments.destroy', $treatment),
                'storeProgress' => route('treatments.progress.store', $treatment),
                'storeExtension' => route('treatments.extensions.store', $treatment),
                'storeOpinion' => route('treatments.opinion.store', $treatment),
                'pdf' => $isPlan ? null : route('treatments.pdf', $treatment),
            ],
        ]);
    }

    // FR-RT-08.
    public function storeOpinion(AcceptanceOpinionRequest $request, RiskTreatment $treatment, GiveAcceptanceOpinionAction $giveOpinion): RedirectResponse
    {
        try {
            $giveOpinion->execute($treatment, $this->actor($request), $request->validated('opinion'));
        } catch (WorkflowBlockedException $exception) {
            return back()->with('error', $exception->userMessage());
        }

        return back()->with('status', __('treatments.flash.opinion_given'));
    }

    // FR-RT-09.
    public function pdf(RiskTreatment $treatment, RenderAcceptancePdfAction $renderPdf): HttpResponse
    {
        Gate::authorize('view', $treatment);
        abort_if($treatment->response->requiresActionPlan(), 404);

        return response($renderPdf->execute($treatment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="berita-acara-penerimaan-'.Str::slug($treatment->risk->code).'.pdf"',
        ]);
    }

    public function edit(RiskTreatment $treatment): Response
    {
        Gate::authorize('update', $treatment);

        return $this->form($treatment->risk, $treatment, [
            'response' => $treatment->response->value,
            'action_plan' => $treatment->action_plan,
            'pic_id' => $treatment->pic_id !== null ? (string) $treatment->pic_id : '',
            'start_date' => (string) $treatment->start_date?->toDateString(),
            'due_date' => (string) $treatment->due_date?->toDateString(),
            'budget' => match (true) {
                $treatment->budget === null => '',
                str_contains($treatment->budget, '.') => rtrim(rtrim($treatment->budget, '0'), '.'),
                default => $treatment->budget,
            },
            'expected_output' => (string) $treatment->expected_output,
            'valid_until' => (string) $treatment->valid_until?->toDateString(),
            'options_considered' => (string) $treatment->options_considered,
            'ongoing_controls' => (string) $treatment->ongoing_controls,
            'monitored_kris' => (string) $treatment->monitored_kris,
        ]);
    }

    public function update(TreatmentRequest $request, RiskTreatment $treatment, UpdateTreatmentAction $updateTreatment): RedirectResponse
    {
        $treatment = $updateTreatment->execute($treatment, $request->toData());

        return to_route('treatments.show', $treatment)->with('status', __('treatments.flash.updated'));
    }

    public function destroy(RiskTreatment $treatment, DeleteTreatmentAction $deleteTreatment): RedirectResponse
    {
        Gate::authorize('delete', $treatment);

        $risk = $treatment->risk;
        $deleteTreatment->execute($treatment);

        return to_route('risks.show', $risk)->with('status', __('treatments.flash.deleted'));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function form(Risk $risk, ?RiskTreatment $treatment, array $values): Response
    {
        return Inertia::render('treatments/form', [
            'pageTranslations' => Translations::groups(['treatments', 'master-data']),
            'isEdit' => $treatment !== null,
            'risk' => ['code' => $risk->code, 'title' => $risk->title],
            'values' => $values,
            'needsDireksi' => $risk->latestAssessment()?->exceedsAppetite() ?? false,
            'acceptValue' => TreatmentResponse::Accept->value,
            'acceptanceAllowed' => $risk->acceptanceAllowed(),
            'acceptanceMaxDate' => RiskTreatment::today()->addDays(RiskTreatment::ACCEPTANCE_MAX_DAYS)->toDateString(),
            'options' => [
                'responses' => Present::options(TreatmentResponse::cases()),
                'pics' => RiskTreatment::picCandidatesFor($risk)->map(fn (User $pic): array => ['value' => (string) $pic->id, 'label' => $pic->name])->values()->all(),
            ],
            'urls' => [
                'submit' => $treatment === null ? route('risks.treatments.store', $risk) : route('treatments.update', $treatment),
                'cancel' => $treatment === null ? route('risks.show', $risk) : route('treatments.show', $treatment),
            ],
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
