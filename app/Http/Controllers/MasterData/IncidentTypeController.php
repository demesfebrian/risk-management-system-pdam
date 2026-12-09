<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\Incidents\Actions\CreateIncidentTypeAction;
use App\Domain\Incidents\Actions\DeleteIncidentTypeAction;
use App\Domain\Incidents\Actions\UpdateIncidentTypeAction;
use App\Domain\Incidents\Exceptions\IncidentTypeInUseException;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\IncidentTypeRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-LE-03: jenis kejadian untuk klasifikasi insiden.
class IncidentTypeController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', IncidentType::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $search = $request->string('search')->trim()->toString();
        $types = IncidentType::query()
            ->withCount('incidents')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('code', 'like', '%'.$search.'%')))
            ->orderBy('code')
            ->get();

        return Inertia::render('master-data/incident-types', [
            'pageTranslations' => Translations::groups(['master-data', 'incidents']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => ['search' => $search],
            'types' => $types->map(fn (IncidentType $type): array => [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name,
                'description' => $type->description,
                'isActive' => $type->is_active,
                'used' => $type->incidents_count,
                'can' => ['update' => $user->can('update', $type), 'delete' => $user->can('delete', $type)],
                'urls' => ['update' => route('master-data.incident-types.update', $type), 'destroy' => route('master-data.incident-types.destroy', $type)],
            ])->all(),
            'can' => ['create' => $user->can('create', IncidentType::class)],
            'urls' => ['index' => route('master-data.incident-types'), 'store' => route('master-data.incident-types.store')],
        ]);
    }

    public function store(IncidentTypeRequest $request, CreateIncidentTypeAction $createType): RedirectResponse
    {
        $createType->execute($request->toData());

        return back()->with('status', __('incidents.types.flash.created'));
    }

    public function update(IncidentTypeRequest $request, IncidentType $incidentType, UpdateIncidentTypeAction $updateType): RedirectResponse
    {
        $updateType->execute($incidentType, $request->toData());

        return back()->with('status', __('incidents.types.flash.updated'));
    }

    public function destroy(IncidentType $incidentType, DeleteIncidentTypeAction $deleteType): RedirectResponse
    {
        Gate::authorize('delete', $incidentType);

        try {
            $deleteType->execute($incidentType);
        } catch (IncidentTypeInUseException) {
            return back()->with('error', __('incidents.types.in_use', ['name' => $incidentType->name]));
        }

        return back()->with('status', __('incidents.types.flash.deleted', ['name' => $incidentType->name]));
    }
}
