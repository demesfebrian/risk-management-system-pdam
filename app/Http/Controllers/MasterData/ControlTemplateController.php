<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\SaveLibraryTemplateAction;
use App\Domain\MasterData\Models\ControlTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\ControlTemplateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

// FR-MD-06: templat kontrol; daftarnya tampil di halaman pustaka (RiskTemplateController::index).
class ControlTemplateController extends Controller
{
    public function store(ControlTemplateRequest $request, SaveLibraryTemplateAction $save): RedirectResponse
    {
        $save->execute(new ControlTemplate(), $request->attributesForSave());

        return back()->with('status', __('master-data.library.flash.created'));
    }

    public function update(ControlTemplateRequest $request, ControlTemplate $controlTemplate, SaveLibraryTemplateAction $save): RedirectResponse
    {
        $save->execute($controlTemplate, $request->attributesForSave());

        return back()->with('status', __('master-data.library.flash.updated'));
    }

    public function destroy(ControlTemplate $controlTemplate): RedirectResponse
    {
        Gate::authorize('delete', $controlTemplate);

        $controlTemplate->delete();

        return back()->with('status', __('master-data.library.flash.deleted', ['name' => $controlTemplate->name]));
    }
}
