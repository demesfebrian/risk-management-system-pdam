<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Incidents\Actions\CloseIncidentAction;
use App\Domain\Incidents\Actions\CreateIncidentAction;
use App\Domain\Incidents\Actions\DeleteIncidentAction;
use App\Domain\Incidents\Actions\UpdateIncidentAction;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Exceptions\IncidentHasOpenActionsException;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\Incidents\Support\IncidentFormOptions;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Incidents\CloseIncidentRequest;
use App\Http\Requests\Incidents\IncidentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

// FR-LE-01..05: register insiden dan loss event.
class IncidentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Incident::class);
        $user = $this->actor($request);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'unit' => $request->string('unit')->toString(),
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
            'escalated' => $request->string('escalated')->toString(),
        ];
        $unitId = ctype_digit($filters['unit']) ? (int) $filters['unit'] : null;
        $typeId = ctype_digit($filters['type']) ? (int) $filters['type'] : null;

        $incidents = Incident::query()
            ->visibleTo($user)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(fn (Builder $inner) => $inner->where('code', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->when($unitId, fn (Builder $query, int $id) => $query->whereIn('org_unit_id', OrgUnit::withDescendantIds([$id])))
            ->when($typeId, fn (Builder $query, int $id) => $query->where('incident_type_id', $id))
            ->when(IncidentStatus::tryFrom($filters['status']), fn (Builder $query, IncidentStatus $status) => $query->where('status', $status))
            ->when($filters['escalated'] === '1', fn (Builder $query) => $query->whereNotNull('escalated_at'))
            ->with(['orgUnit', 'type'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('incidents/index', [
            'pageTranslations' => Translations::groups(['incidents']),
            'filters' => $filters,
            'options' => [
                'units' => Present::unitFilterOptions($user),
                'types' => IncidentType::query()->orderBy('name')->get()->map(fn (IncidentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])->all(),
                'statuses' => Present::options(IncidentStatus::cases()),
                'escalated' => [['value' => '1', 'label' => __('incidents.escalation.filter_only')]],
            ],
            'incidents' => [
                'data' => $incidents->getCollection()->map(fn (Incident $incident): array => [
                    ...RowPresenter::incidents([$incident])[0],
                    'title' => Str::limit($incident->title, 80),
                    'unit' => $incident->orgUnit->name,
                    'type' => $incident->type->name,
                    'escalated' => $incident->escalated_at !== null,
                ])->all(),
                'meta' => Present::pagination($incidents),
            ],
            'can' => ['create' => $user->can('create', Incident::class)],
            'urls' => ['index' => route('incidents.index'), 'create' => route('incidents.create')],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Incident::class);
        $user = $this->actor($request);
        $today = Incident::today()->toDateString();

        $values = [
            'title' => '',
            'description' => '',
            'cause' => '',
            'location' => '',
            'immediate_action' => '',
            'disruption_hours' => '',
            'affected_customers' => '',
            'org_unit_id' => '',
            'incident_type_id' => '',
            'risk_category_id' => '',
            'risk_id' => '',
            'occurred_at' => $today,
            'occurred_time' => '',
            'discovered_at' => $today,
            'potential_loss' => '',
            'actual_loss' => '',
            'recovery_amount' => '',
            'verifier_id' => '',
        ];

        $assigned = $user->orgUnits()->where('is_active', true)->pluck('org_units.id');
        if ($assigned->count() === 1) {
            $values['org_unit_id'] = (string) $assigned->first();
        }

        return $this->form($user, null, $values);
    }

    public function store(IncidentRequest $request, CreateIncidentAction $createIncident): RedirectResponse
    {
        $incident = $createIncident->execute($request->toData(), $this->actor($request));

        return to_route('incidents.show', $incident)->with('status', __('incidents.flash.created', ['code' => $incident->code]));
    }

    public function show(Request $request, Incident $incident): Response
    {
        Gate::authorize('view', $incident);
        $user = $this->actor($request);

        $incident->load(['orgUnit', 'type', 'category.parent', 'risk', 'verifier', 'creator', 'closer', 'actions.pic']);
        $canManageActions = $user->can('manageActions', $incident);

        return Inertia::render('incidents/show', [
            'pageTranslations' => Translations::groups(['incidents', 'workflow', 'master-data', 'risks']),
            'incident' => [
                'id' => $incident->id,
                'code' => $incident->code,
                'title' => $incident->title,
                'unit' => $incident->orgUnit->code.' · '.$incident->orgUnit->name,
                'type' => $incident->type->name,
                'categoryParent' => $incident->category->parent?->name,
                'category' => $incident->category->code.' · '.$incident->category->name,
                'occurredAt' => Present::date($incident->occurred_at),
                'occurredTime' => $incident->occurred_time,
                'discoveredAt' => Present::date($incident->discovered_at),
                'description' => $incident->description,
                'cause' => $incident->cause,
                'location' => $incident->location,
                'immediateAction' => $incident->immediate_action,
                'disruptionHours' => $incident->disruption_hours !== null ? Number::format((float) $incident->disruption_hours, maxPrecision: 2, locale: 'id') : null,
                'affectedCustomers' => $incident->affected_customers !== null ? Number::format($incident->affected_customers, locale: 'id') : null,
                'risk' => $incident->risk === null ? null : [
                    'code' => $incident->risk->code,
                    'title' => $incident->risk->title,
                    'href' => $user->can('view', $incident->risk) ? route('risks.show', $incident->risk) : null,
                ],
                'creator' => $incident->creator->name,
                'createdAt' => Present::dateTime($incident->created_at),
                'closer' => $incident->closer?->name,
                'closedAt' => Present::date($incident->closed_at),
                'closingNote' => $incident->closing_note,
                'potentialLoss' => Rupiah::format($incident->potential_loss),
                'actualLoss' => Rupiah::format($incident->actual_loss),
                'recoveryAmount' => Rupiah::format($incident->recovery_amount),
                'netLoss' => Rupiah::format($incident->net_loss),
                'status' => Present::status($incident->status),
                'escalatedOn' => $incident->escalated_at?->timezone((string) config('app.display_timezone'))->format('d/m/Y'),
                'acceptsActions' => in_array($incident->status, [IncidentStatus::Approved, IncidentStatus::Closed], true),
            ],
            'actions' => $incident->actions->map(fn (IncidentAction $action): array => [
                'id' => $action->id,
                'description' => $action->description,
                'pic' => $action->pic->name,
                'picId' => (string) $action->pic_id,
                'dueDate' => Present::date($action->due_date),
                'dueDateInput' => $action->due_date->toDateString(),
                'completedAt' => Present::date($action->completed_at),
                'completionNote' => $action->completion_note,
                'state' => $action->isCompleted() ? 'done' : ($action->isOverdue() ? 'overdue' : 'open'),
                'can' => [
                    'update' => $user->can('update', $action),
                    'delete' => $user->can('delete', $action),
                    'complete' => $user->can('complete', $action),
                ],
                'urls' => [
                    'update' => route('incidents.actions.update', [$incident, $action]),
                    'destroy' => route('incidents.actions.destroy', [$incident, $action]),
                    'complete' => route('incidents.actions.complete', [$incident, $action]),
                ],
            ])->all(),
            'picCandidates' => $canManageActions
                ? $incident->picCandidates()->map(fn (User $pic): array => ['value' => (string) $pic->id, 'label' => $pic->name])->values()->all()
                : [],
            'attachments' => RowPresenter::attachments($incident, $user, __('incidents.attachments.title'), __('incidents.attachments.help')),
            'workflow' => Present::workflow($incident, $user, $incident->verifier->name),
            'can' => [
                'update' => $user->can('update', $incident),
                'delete' => $user->can('delete', $incident),
                'close' => $user->can('close', $incident),
                'manageActions' => $canManageActions,
                'proposeRisk' => $incident->risk_id === null
                    && ! in_array($incident->status, [IncidentStatus::Rejected, IncidentStatus::Closed], true)
                    && $user->can('create', Risk::class),
            ],
            'urls' => [
                'index' => route('incidents.index'),
                'edit' => route('incidents.edit', $incident),
                'destroy' => route('incidents.destroy', $incident),
                'close' => route('incidents.close', $incident),
                'storeAction' => route('incidents.actions.store', $incident),
                'proposeRisk' => route('risks.create', ['incident' => $incident->id]),
            ],
        ]);
    }

    public function edit(Request $request, Incident $incident): Response
    {
        Gate::authorize('update', $incident);

        return $this->form($this->actor($request), $incident, [
            'title' => $incident->title,
            'description' => $incident->description,
            'cause' => $incident->cause,
            'location' => (string) $incident->location,
            'immediate_action' => (string) $incident->immediate_action,
            'disruption_hours' => $incident->disruption_hours !== null ? str_replace('.', ',', (string) (float) $incident->disruption_hours) : '',
            'affected_customers' => (string) $incident->affected_customers,
            'org_unit_id' => (string) $incident->org_unit_id,
            'incident_type_id' => (string) $incident->incident_type_id,
            'risk_category_id' => (string) $incident->risk_category_id,
            'risk_id' => $incident->risk_id !== null ? (string) $incident->risk_id : '',
            'occurred_at' => $incident->occurred_at->toDateString(),
            'occurred_time' => (string) $incident->occurred_time,
            'discovered_at' => $incident->discovered_at->toDateString(),
            'potential_loss' => Rupiah::forInput($incident->potential_loss),
            'actual_loss' => Rupiah::forInput($incident->actual_loss),
            'recovery_amount' => Rupiah::forInput($incident->recovery_amount),
            'verifier_id' => (string) $incident->verifier_id,
        ]);
    }

    public function update(IncidentRequest $request, Incident $incident, UpdateIncidentAction $updateIncident): RedirectResponse
    {
        $incident = $updateIncident->execute($incident, $request->toData());

        return to_route('incidents.show', $incident)->with('status', __('incidents.flash.updated', ['code' => $incident->code]));
    }

    public function destroy(Incident $incident, DeleteIncidentAction $deleteIncident): RedirectResponse
    {
        Gate::authorize('delete', $incident);

        $code = $incident->code;
        $deleteIncident->execute($incident);

        return to_route('incidents.index')->with('status', __('incidents.flash.deleted', ['code' => $code]));
    }

    public function close(CloseIncidentRequest $request, Incident $incident, CloseIncidentAction $closeIncident): RedirectResponse
    {
        try {
            $closeIncident->execute($incident, $this->actor($request), $request->note());
        } catch (IncidentHasOpenActionsException) {
            return back()->with('error', __('incidents.errors.open_actions'));
        } catch (LogicException) {
            return back()->with('error', __('incidents.errors.stale'));
        }

        return back()->with('status', __('incidents.flash.closed'));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function form(User $user, ?Incident $incident, array $values): Response
    {
        $units = IncidentFormOptions::units($user, $incident);
        $reporter = $incident->creator ?? $user;

        // Calon verifikator dan risiko per unit dikirim sekaligus agar pilihan langsung berganti saat unit diubah.
        $verifiers = [];
        $risks = [];
        foreach ($units as $row) {
            $key = (string) $row['unit']->id;
            $verifiers[$key] = Incident::verifierCandidatesFor($row['unit'], $reporter)
                ->map(fn (User $verifier): array => ['value' => (string) $verifier->id, 'label' => $verifier->name])->values()->all();
            $risks[$key] = Incident::linkableRisksFor($row['unit']->id)
                ->map(fn (Risk $risk): array => ['value' => (string) $risk->id, 'label' => $risk->code.' · '.Str::limit($risk->title, 80)])->values()->all();
        }

        // Verifikator dipilih otomatis bila unit hanya punya satu calon.
        if ($values['verifier_id'] === '' && count($verifiers[$values['org_unit_id']] ?? []) === 1) {
            $values['verifier_id'] = $verifiers[$values['org_unit_id']][0]['value'];
        }

        $categories = [];
        foreach (IncidentFormOptions::categories($incident) as $parent) {
            $categories[] = ['value' => (string) $parent->id, 'label' => $parent->code.' · '.$parent->name, 'depth' => 0];
            foreach ($parent->children as $child) {
                /** @var RiskCategory $child */
                $categories[] = ['value' => (string) $child->id, 'label' => $child->code.' · '.$child->name, 'depth' => 1];
            }
        }

        return Inertia::render('incidents/form', [
            'pageTranslations' => Translations::groups(['incidents', 'master-data']),
            'incident' => $incident === null ? null : ['code' => $incident->code, 'title' => $incident->title],
            'values' => $values,
            'options' => [
                'units' => array_map(fn (array $row): array => [
                    'value' => (string) $row['unit']->id,
                    'label' => $row['unit']->code.' · '.$row['unit']->name,
                    'depth' => $row['depth'],
                ], $units),
                'types' => IncidentFormOptions::types($incident)->map(fn (IncidentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])->values()->all(),
                'categories' => $categories,
                'verifiers' => $verifiers,
                'risks' => $risks,
            ],
            'urls' => [
                'submit' => $incident === null ? route('incidents.store') : route('incidents.update', $incident),
                'cancel' => $incident === null ? route('incidents.index') : route('incidents.show', $incident),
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
