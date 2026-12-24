<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\CreateProcessAreaAction;
use App\Domain\MasterData\Actions\DeleteProcessAreaAction;
use App\Domain\MasterData\Actions\UpdateProcessAreaAction;
use App\Domain\MasterData\Exceptions\ProcessAreaInUseException;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\ProcessAreaRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// Area Proses wajib diisi pada risiko baru (Buku Pedoman v8, bagian 4.2).
class ProcessAreaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ProcessArea::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $search = $request->string('search')->trim()->toString();
        $areas = ProcessArea::query()
            ->withCount('risks')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('scope', 'like', '%'.$search.'%')))
            ->orderBy('id')
            ->get();

        return Inertia::render('master-data/process-areas', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => ['search' => $search],
            'areas' => $areas->map(fn (ProcessArea $area): array => [
                'id' => $area->id,
                'name' => $area->name,
                'scope' => $area->scope,
                'isActive' => $area->is_active,
                'used' => $area->risks_count,
                'can' => ['update' => $user->can('update', $area), 'delete' => $user->can('delete', $area)],
                'urls' => ['update' => route('master-data.process-areas.update', $area), 'destroy' => route('master-data.process-areas.destroy', $area)],
            ])->all(),
            'can' => ['create' => $user->can('create', ProcessArea::class)],
            'urls' => ['index' => route('master-data.process-areas'), 'store' => route('master-data.process-areas.store')],
        ]);
    }

    public function store(ProcessAreaRequest $request, CreateProcessAreaAction $createArea): RedirectResponse
    {
        $createArea->execute($request->toData());

        return back()->with('status', __('master-data.process_areas.flash.created'));
    }

    public function update(ProcessAreaRequest $request, ProcessArea $processArea, UpdateProcessAreaAction $updateArea): RedirectResponse
    {
        $updateArea->execute($processArea, $request->toData());

        return back()->with('status', __('master-data.process_areas.flash.updated'));
    }

    public function destroy(ProcessArea $processArea, DeleteProcessAreaAction $deleteArea): RedirectResponse
    {
        Gate::authorize('delete', $processArea);

        try {
            $deleteArea->execute($processArea);
        } catch (ProcessAreaInUseException) {
            return back()->with('error', __('master-data.process_areas.in_use', ['name' => $processArea->name]));
        }

        return back()->with('status', __('master-data.process_areas.flash.deleted', ['name' => $processArea->name]));
    }
}
