<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\Kri\Actions\CreateKriAction;
use App\Domain\Kri\Actions\DeleteKriAction;
use App\Domain\Kri\Actions\UpdateKriAction;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Exceptions\KriInUseException;
use App\Domain\Kri\Models\Kri;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\KriRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

// FR-KRI-01: pustaka definisi KRI.
class KriLibraryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Kri::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $search = $request->string('search')->trim()->toString();
        $kris = Kri::query()
            ->withCount('riskKris')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('code', 'like', '%'.$search.'%')))
            ->orderBy('code')
            ->get();

        return Inertia::render('master-data/kri', [
            'pageTranslations' => Translations::groups(['master-data', 'kri']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => ['search' => $search],
            'options' => [
                'frequencies' => Present::options(KriFrequency::cases()),
                'directions' => Present::options(KriDirection::cases()),
            ],
            'kris' => $kris->map(fn (Kri $kri): array => [
                'id' => $kri->id,
                'code' => $kri->code,
                'name' => $kri->name,
                'description' => $kri->description,
                'unit' => $kri->unit,
                'frequency' => $kri->frequency->value,
                'frequencyLabel' => $kri->frequency->label(),
                'direction' => $kri->direction->value,
                'directionLabel' => $kri->direction->label(),
                'source' => $kri->source,
                'used' => $kri->risk_kris_count,
                'isActive' => $kri->is_active,
                'can' => ['update' => $user->can('update', $kri), 'delete' => $user->can('delete', $kri)],
                'urls' => ['update' => route('master-data.kri.update', $kri), 'destroy' => route('master-data.kri.destroy', $kri)],
            ])->all(),
            'can' => ['create' => $user->can('create', Kri::class)],
            'urls' => ['index' => route('master-data.kri'), 'store' => route('master-data.kri.store')],
        ]);
    }

    public function store(KriRequest $request, CreateKriAction $createKri): RedirectResponse
    {
        $createKri->execute($request->toData());

        return back()->with('status', __('kri.library.flash.created'));
    }

    public function update(KriRequest $request, Kri $kri, UpdateKriAction $updateKri): RedirectResponse
    {
        try {
            $updateKri->execute($kri, $request->toData());
        } catch (LogicException) {
            return back()->withErrors(['direction' => __('kri.library.direction_locked')]);
        }

        return back()->with('status', __('kri.library.flash.updated'));
    }

    public function destroy(Kri $kri, DeleteKriAction $deleteKri): RedirectResponse
    {
        Gate::authorize('delete', $kri);

        try {
            $deleteKri->execute($kri);
        } catch (KriInUseException) {
            return back()->with('error', __('kri.library.in_use', ['name' => $kri->name]));
        }

        return back()->with('status', __('kri.library.flash.deleted', ['name' => $kri->name]));
    }
}
