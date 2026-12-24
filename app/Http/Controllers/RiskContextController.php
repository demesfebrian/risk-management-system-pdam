<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Contexts\Actions\CreateRiskContextAction;
use App\Domain\Contexts\Actions\DeleteRiskContextAction;
use App\Domain\Contexts\Actions\RenderRiskContextPdfAction;
use App\Domain\Contexts\Actions\UpdateRiskContextAction;
use App\Domain\Contexts\Enums\ObjectiveSource;
use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Enums\StakeholderType;
use App\Domain\Contexts\Exceptions\ObjectiveInUseException;
use App\Domain\Contexts\Exceptions\RiskContextExistsException;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Contexts\Models\RiskContextObjective;
use App\Domain\Contexts\Models\RiskContextRegulation;
use App\Domain\Contexts\Models\RiskContextStakeholder;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Support\RiskFormOptions;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Contexts\RiskContextRequest;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// FR-CTX-01..04: konteks risiko per unit dan periode (Formulir D.1).
class RiskContextController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskContext::class);
        $user = $this->actor($request);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'unit' => $request->string('unit')->toString(),
            'period' => $request->string('period')->toString(),
            'status' => $request->string('status')->toString(),
        ];
        $unitId = ctype_digit($filters['unit']) ? (int) $filters['unit'] : null;
        $periodId = ctype_digit($filters['period']) ? (int) $filters['period'] : null;

        $contexts = RiskContext::query()
            ->visibleTo($user)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->whereHas('orgUnit', fn (Builder $unit) => $unit->where(fn (Builder $inner) => $inner->where('code', 'like', $term)->orWhere('name', 'like', $term)));
            })
            ->when($unitId, fn (Builder $query, int $id) => $query->whereIn('org_unit_id', OrgUnit::withDescendantIds([$id])))
            ->when($periodId, fn (Builder $query, int $id) => $query->where('risk_period_id', $id))
            ->when(RiskContextStatus::tryFrom($filters['status']), fn (Builder $query, RiskContextStatus $status) => $query->where('status', $status))
            ->with(['orgUnit', 'period', 'owner'])
            ->withCount('objectives')
            ->orderByDesc(RiskPeriod::query()->select('start_date')->whereColumn('risk_periods.id', 'risk_contexts.risk_period_id'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('contexts/index', [
            'pageTranslations' => Translations::groups(['contexts']),
            'filters' => $filters,
            'options' => [
                'units' => Present::unitFilterOptions($user),
                'periods' => $this->periodOptions(RiskPeriod::query()->orderByDesc('start_date')->get()),
                'statuses' => Present::options(RiskContextStatus::cases()),
            ],
            'contexts' => [
                'data' => $contexts->getCollection()->map(fn (RiskContext $context): array => [
                    'id' => $context->id,
                    'href' => route('contexts.show', $context),
                    'unit' => $context->orgUnit->code.' · '.$context->orgUnit->name,
                    'period' => $context->period->name,
                    'owner' => $context->owner->name,
                    'objectives' => (int) $context->getAttribute('objectives_count'),
                    'updatedAt' => Present::dateTime($context->updated_at),
                    'status' => Present::status($context->status),
                ])->all(),
                'meta' => Present::pagination($contexts),
            ],
            'can' => ['create' => $user->can('create', RiskContext::class)],
            'urls' => ['index' => route('contexts.index'), 'create' => route('contexts.create')],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', RiskContext::class);
        $user = $this->actor($request);
        $source = $this->copySource($request, $user);

        $unitId = $source !== null ? $source->org_unit_id : null;
        if ($unitId === null) {
            $assigned = $user->orgUnits()->where('is_active', true)->pluck('org_units.id');
            $unitId = $assigned->count() === 1 ? (int) $assigned->first() : null;
        }

        $owners = RiskFormOptions::ownerIds($unitId);
        $ownerId = $source !== null && in_array($source->owner_id, $owners, true) ? $source->owner_id : (count($owners) === 1 ? $owners[0] : null);

        // Id baris sumber tidak dibawa, sehingga salinan menjadi baris baru dan konteks lama tidak ikut berubah.
        $rows = $source === null
            ? ['objectives' => [], 'stakeholders' => [], 'regulations' => []]
            : array_map(fn (array $list): array => array_map(fn (array $row): array => [...$row, 'id' => null], $list), $this->rows($source));

        return $this->form($user, null, [
            'org_unit_id' => (string) $unitId,
            'risk_period_id' => '',
            'owner_id' => (string) $ownerId,
            ...$rows,
        ], $source);
    }

    public function store(RiskContextRequest $request, CreateRiskContextAction $createContext): RedirectResponse
    {
        try {
            $context = $createContext->execute($request->unit(), $request->period(), $request->toData(), $this->actor($request));
        } catch (RiskContextExistsException) {
            return back()->withErrors(['risk_period_id' => __('contexts.errors.exists')]);
        } catch (PeriodClosedException) {
            return back()->withErrors(['risk_period_id' => __('contexts.errors.period_closed')]);
        }

        return to_route('contexts.show', $context)->with('status', __('contexts.flash.saved'));
    }

    public function show(Request $request, RiskContext $context): Response
    {
        Gate::authorize('view', $context);
        $user = $this->actor($request);
        $context->load(['orgUnit', 'period', 'owner', 'creator', 'objectives', 'stakeholders', 'regulations']);

        return Inertia::render('contexts/show', [
            'pageTranslations' => Translations::groups(['contexts', 'workflow']),
            'context' => [
                'name' => $context->auditLabel(),
                'unit' => $context->orgUnit->code.' · '.$context->orgUnit->name,
                'period' => $context->period->name,
                'owner' => $context->owner->name,
                'officer' => $context->creator->name,
                'updatedAt' => Present::dateTime($context->updated_at),
                'status' => Present::status($context->status),
                'objectives' => $context->objectives->map(fn (RiskContextObjective $row): array => [
                    'id' => $row->id, 'description' => $row->description, 'target' => $row->targetLabel(), 'source' => $row->source->label(),
                ])->all(),
                'stakeholders' => $context->stakeholders->map(fn (RiskContextStakeholder $row): array => [
                    'id' => $row->id, 'name' => $row->name, 'type' => $row->type->label(), 'relationship' => $row->relationship,
                ])->all(),
                'regulations' => $context->regulations->map(fn (RiskContextRegulation $row): array => [
                    'id' => $row->id, 'name' => $row->name, 'provision' => $row->provision,
                ])->all(),
            ],
            'workflow' => Present::workflow($context, $user, $context->owner->name),
            'can' => [
                'update' => $user->can('update', $context),
                'delete' => $user->can('delete', $context),
                'copy' => $user->can('create', RiskContext::class) && $user->canAccessOrgUnit($context->org_unit_id),
            ],
            'urls' => [
                'index' => route('contexts.index'),
                'edit' => route('contexts.edit', $context),
                'destroy' => route('contexts.destroy', $context),
                'copy' => route('contexts.create', ['from' => $context->id]),
                'pdf' => route('contexts.pdf', $context),
            ],
        ]);
    }

    public function pdf(RiskContext $context, RenderRiskContextPdfAction $renderPdf): HttpResponse
    {
        Gate::authorize('view', $context);

        $filename = 'konteks-risiko-'.Str::slug((string) $context->auditLabel()).'.pdf';

        return response($renderPdf->execute($context), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function edit(Request $request, RiskContext $context): Response
    {
        Gate::authorize('update', $context);
        $context->load(['orgUnit', 'period']);

        return $this->form($this->actor($request), $context, [
            'org_unit_id' => (string) $context->org_unit_id,
            'risk_period_id' => (string) $context->risk_period_id,
            'owner_id' => (string) $context->owner_id,
            ...$this->rows($context),
        ]);
    }

    public function update(RiskContextRequest $request, RiskContext $context, UpdateRiskContextAction $updateContext): RedirectResponse
    {
        try {
            $updateContext->execute($context, $request->toData());
        } catch (ObjectiveInUseException $e) {
            return back()->withErrors(['objectives' => $this->inUseMessage($e)]);
        } catch (PeriodClosedException) {
            return back()->with('error', __('contexts.errors.period_closed'));
        }

        return to_route('contexts.show', $context)->with('status', __('contexts.flash.saved'));
    }

    public function destroy(RiskContext $context, DeleteRiskContextAction $deleteContext): RedirectResponse
    {
        Gate::authorize('delete', $context);
        $name = $context->auditLabel();

        try {
            $deleteContext->execute($context);
        } catch (ObjectiveInUseException $e) {
            return back()->with('error', $this->inUseMessage($e));
        }

        return to_route('contexts.index')->with('status', __('contexts.flash.deleted', ['name' => $name]));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function form(User $user, ?RiskContext $context, array $values, ?RiskContext $source = null): Response
    {
        $units = $context !== null ? [['unit' => $context->orgUnit, 'depth' => 0]] : RiskFormOptions::units($user);

        $owners = [];
        foreach ($units as $row) {
            $owners[(string) $row['unit']->id] = Risk::ownerCandidatesFor($row['unit'])
                ->map(fn (User $owner): array => ['value' => (string) $owner->id, 'label' => $owner->name])
                ->all();
        }

        $option = fn (BackedEnum $case): array => ['value' => (string) $case->value, 'label' => method_exists($case, 'label') ? $case->label() : (string) $case->value];

        return Inertia::render('contexts/form', [
            'pageTranslations' => Translations::groups(['contexts', 'master-data']),
            'context' => $context === null ? null : ['name' => $context->auditLabel()],
            'copiedFrom' => $source?->period->name,
            'values' => $values,
            'maxRows' => RiskContext::MAX_ROWS,
            'options' => [
                'units' => array_map(fn (array $row): array => [
                    'value' => (string) $row['unit']->id,
                    'label' => $row['unit']->code.' · '.$row['unit']->name,
                    'depth' => $row['depth'],
                ], $units),
                'periods' => $this->periodOptions($context !== null ? [$context->period] : RiskPeriod::query()->open()->orderByDesc('start_date')->get()),
                'owners' => (object) $owners,
                'sources' => array_map($option, ObjectiveSource::cases()),
                'stakeholderTypes' => array_map($option, StakeholderType::cases()),
            ],
            'urls' => [
                'submit' => $context === null ? route('contexts.store') : route('contexts.update', $context),
                'cancel' => $context === null ? route('contexts.index') : route('contexts.show', $context),
            ],
        ]);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function rows(RiskContext $context): array
    {
        return [
            'objectives' => array_values($context->objectives->map(fn (RiskContextObjective $row): array => [
                'id' => $row->id, 'description' => $row->description, 'target' => $row->target, 'measure_unit' => (string) $row->measure_unit, 'source' => $row->source->value,
            ])->all()),
            'stakeholders' => array_values($context->stakeholders->map(fn (RiskContextStakeholder $row): array => [
                'id' => $row->id, 'name' => $row->name, 'type' => $row->type->value, 'relationship' => $row->relationship,
            ])->all()),
            'regulations' => array_values($context->regulations->map(fn (RiskContextRegulation $row): array => [
                'id' => $row->id, 'name' => $row->name, 'provision' => $row->provision,
            ])->all()),
        ];
    }

    // FR-CTX-02: hanya konteks unit sendiri yang dapat disalin.
    private function copySource(Request $request, User $user): ?RiskContext
    {
        $source = RiskContext::query()->with('period')->find($request->integer('from'));

        return $source !== null && in_array($source->org_unit_id, RiskFormOptions::unitIds($user), true) ? $source : null;
    }

    /**
     * @param  iterable<RiskPeriod>  $periods
     * @return list<array{value: string, label: string}>
     */
    private function periodOptions(iterable $periods): array
    {
        $options = [];
        foreach ($periods as $period) {
            $options[] = ['value' => (string) $period->id, 'label' => $period->name];
        }

        return $options;
    }

    private function inUseMessage(ObjectiveInUseException $e): string
    {
        return __('contexts.errors.objective_in_use', ['codes' => implode(', ', $e->riskCodes)]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
