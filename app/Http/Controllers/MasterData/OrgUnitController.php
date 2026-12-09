<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\CreateOrgUnitAction;
use App\Domain\MasterData\Actions\DeleteOrgUnitAction;
use App\Domain\MasterData\Actions\UpdateOrgUnitAction;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Exceptions\OrgUnitInUseException;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\OrgUnitRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-MD-01: struktur unit kerja berjenjang.
class OrgUnitController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', OrgUnit::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'level' => $request->string('level')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $units = OrgUnit::query()
            ->withCount(['users', 'children'])
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$filters['search'].'%')
                ->orWhere('code', 'like', '%'.$filters['search'].'%')))
            ->when(OrgUnitLevel::tryFrom($filters['level']), fn (Builder $query, OrgUnitLevel $level) => $query->where('level', $level))
            ->when(in_array($filters['status'], ['active', 'inactive'], true), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->get();

        $canCreate = $user->can('create', OrgUnit::class);

        return Inertia::render('master-data/org-units', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => $filters,
            'options' => [
                'levels' => Present::options(OrgUnitLevel::cases()),
                'statuses' => [
                    ['value' => 'active', 'label' => __('master-data.status.active')],
                    ['value' => 'inactive', 'label' => __('master-data.status.inactive')],
                ],
                // Calon unit induk dikirim utuh; form menyaring unit itu sendiri dan turunannya.
                'parents' => array_map(fn (array $row): array => [
                    'value' => (string) $row['unit']->id,
                    'label' => $row['unit']->name,
                    'depth' => $row['depth'],
                    'isActive' => $row['unit']->is_active,
                ], OrgUnit::flattenTree(OrgUnit::query()->get())),
            ],
            'units' => array_map(function (array $row) use ($user): array {
                $unit = $row['unit'];
                $canUpdate = $user->can('update', $unit);

                return [
                    'id' => $unit->id,
                    'code' => $unit->code,
                    'name' => $unit->name,
                    'depth' => $row['depth'],
                    'level' => $unit->level->value,
                    'levelLabel' => $unit->level->label(),
                    'parentId' => $unit->parent_id !== null ? (string) $unit->parent_id : '',
                    'users' => $unit->users_count,
                    'isActive' => $unit->is_active,
                    'excludedParentIds' => $canUpdate ? array_map('strval', [$unit->id, ...$unit->descendantIds()]) : [],
                    'can' => ['update' => $canUpdate, 'delete' => $user->can('delete', $unit)],
                    'urls' => ['update' => route('master-data.org-units.update', $unit), 'destroy' => route('master-data.org-units.destroy', $unit)],
                ];
            }, OrgUnit::flattenTree($units)),
            'can' => ['create' => $canCreate],
            'urls' => ['index' => route('master-data.org-units'), 'store' => route('master-data.org-units.store')],
        ]);
    }

    public function store(OrgUnitRequest $request, CreateOrgUnitAction $createOrgUnit): RedirectResponse
    {
        $createOrgUnit->execute($request->string('code')->toString(), $request->string('name')->toString(), $request->level(), $request->parentId(), $request->boolean('is_active'));

        return back()->with('status', __('master-data.org_units.flash.created'));
    }

    public function update(OrgUnitRequest $request, OrgUnit $orgUnit, UpdateOrgUnitAction $updateOrgUnit): RedirectResponse
    {
        $updateOrgUnit->execute($orgUnit, $request->string('code')->toString(), $request->string('name')->toString(), $request->level(), $request->parentId(), $request->boolean('is_active'));

        return back()->with('status', __('master-data.org_units.flash.updated'));
    }

    public function destroy(OrgUnit $orgUnit, DeleteOrgUnitAction $deleteOrgUnit): RedirectResponse
    {
        Gate::authorize('delete', $orgUnit);

        try {
            $deleteOrgUnit->execute($orgUnit);
        } catch (OrgUnitInUseException) {
            return back()->with('error', __('master-data.org_units.in_use', ['name' => $orgUnit->name]));
        }

        return back()->with('status', __('master-data.org_units.flash.deleted', ['name' => $orgUnit->name]));
    }
}
