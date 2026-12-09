<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\MasterData\Actions\SaveLibraryTemplateAction;
use App\Domain\MasterData\Models\ControlTemplate;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskTemplate;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\RiskTemplateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-MD-06: pustaka risiko dan pustaka kontrol sebagai templat; halamannya memuat keduanya.
class RiskTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskTemplate::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('master-data/library', [
            'pageTranslations' => Translations::groups(['master-data', 'risks', 'assessments']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'riskTemplates' => RiskTemplate::query()->with('category')->orderBy('code')->get()->map(fn (RiskTemplate $template): array => [
                'id' => $template->id,
                'code' => $template->code,
                'title' => $template->title,
                'description' => $template->description,
                'categoryId' => $template->risk_category_id === null ? '' : (string) $template->risk_category_id,
                'category' => $template->category === null ? null : $template->category->code.' · '.$template->category->name,
                'causes' => $template->causes,
                'impacts' => $template->impacts,
                'isActive' => $template->is_active,
                'can' => ['update' => $user->can('update', $template), 'delete' => $user->can('delete', $template)],
                'urls' => ['update' => route('master-data.risk-templates.update', $template), 'destroy' => route('master-data.risk-templates.destroy', $template)],
            ])->all(),
            'controlTemplates' => ControlTemplate::query()->orderBy('code')->get()->map(fn (ControlTemplate $template): array => [
                'id' => $template->id,
                'code' => $template->code,
                'name' => $template->name,
                'type' => $template->type->value,
                'typeLabel' => $template->type->label(),
                'description' => $template->description,
                'isActive' => $template->is_active,
                'can' => ['update' => $user->can('update', $template), 'delete' => $user->can('delete', $template)],
                'urls' => ['update' => route('master-data.control-templates.update', $template), 'destroy' => route('master-data.control-templates.destroy', $template)],
            ])->all(),
            'options' => [
                'categories' => $this->categoryOptions(),
                'controlTypes' => Present::options(ControlType::cases()),
            ],
            'maxFactors' => Risk::MAX_FACTORS,
            'can' => ['create' => $user->can('create', RiskTemplate::class)],
            'urls' => ['storeRisk' => route('master-data.risk-templates.store'), 'storeControl' => route('master-data.control-templates.store')],
        ]);
    }

    public function store(RiskTemplateRequest $request, SaveLibraryTemplateAction $save): RedirectResponse
    {
        $save->execute(new RiskTemplate(), $request->attributesForSave());

        return back()->with('status', __('master-data.library.flash.created'));
    }

    public function update(RiskTemplateRequest $request, RiskTemplate $riskTemplate, SaveLibraryTemplateAction $save): RedirectResponse
    {
        $save->execute($riskTemplate, $request->attributesForSave());

        return back()->with('status', __('master-data.library.flash.updated'));
    }

    public function destroy(RiskTemplate $riskTemplate): RedirectResponse
    {
        Gate::authorize('delete', $riskTemplate);

        $riskTemplate->delete();

        return back()->with('status', __('master-data.library.flash.deleted', ['name' => $riskTemplate->title]));
    }

    /**
     * @return list<array{value: string, label: string, depth: int}>
     */
    private function categoryOptions(): array
    {
        $options = [];

        foreach (RiskCategory::query()->topLevel()->with(['children' => fn ($query) => $query->orderBy('code')])->orderBy('code')->get() as $parent) {
            $options[] = ['value' => (string) $parent->id, 'label' => $parent->code.' · '.$parent->name, 'depth' => 0];

            foreach ($parent->children as $child) {
                $options[] = ['value' => (string) $child->id, 'label' => $child->code.' · '.$child->name, 'depth' => 1];
            }
        }

        return $options;
    }
}
