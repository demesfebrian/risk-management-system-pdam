<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\CreateRiskCategoryAction;
use App\Domain\MasterData\Actions\DeleteRiskCategoryAction;
use App\Domain\MasterData\Actions\UpdateRiskCategoryAction;
use App\Domain\MasterData\Exceptions\RiskCategoryInUseException;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\RiskCategoryRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// FR-MD-02, FR-MD-04: kategori risiko dua level dengan risk appetite per kategori induk.
class RiskCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskCategory::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $all = RiskCategory::query()->withCount('children')->orderBy('code')->get();
        $statusMatches = fn (RiskCategory $category): bool => ! in_array($filters['status'], ['active', 'inactive'], true)
            || $category->is_active === ($filters['status'] === 'active');
        $searchMatches = fn (RiskCategory $category): bool => $filters['search'] === ''
            || Str::contains($category->name, $filters['search'], ignoreCase: true)
            || Str::contains($category->code, $filters['search'], ignoreCase: true);

        $row = fn (RiskCategory $category, ?RiskCategory $parent): array => [
            'id' => $category->id,
            'code' => $category->code,
            'name' => $category->name,
            'description' => $category->description,
            'parentId' => $category->parent_id !== null ? (string) $category->parent_id : '',
            // Sub-kategori mewarisi appetite dan toleransi induknya.
            'appetite' => ($parent ?? $category)->appetite,
            'tolerance' => ($parent ?? $category)->tolerance_description,
            'inherited' => $parent !== null,
            'allowsAcceptance' => ($parent ?? $category)->allows_acceptance,
            'hasChildren' => $category->children_count > 0,
            'isActive' => $category->is_active,
            'can' => ['update' => $user->can('update', $category), 'delete' => $user->can('delete', $category)],
            'urls' => ['update' => route('master-data.categories.update', $category), 'destroy' => route('master-data.categories.destroy', $category)],
        ];

        $groups = [];
        $children = $all->whereNotNull('parent_id')->groupBy('parent_id');
        foreach ($all->whereNull('parent_id')->filter($statusMatches) as $parent) {
            $kids = $children->get($parent->id, collect())->filter($statusMatches);
            $visible = $searchMatches($parent) ? $kids : $kids->filter($searchMatches);

            if ($searchMatches($parent) || $visible->isNotEmpty()) {
                $groups[] = [
                    'parent' => $row($parent, null),
                    'children' => $visible->map(fn (RiskCategory $child): array => $row($child, $parent))->values()->all(),
                ];
            }
        }

        return Inertia::render('master-data/categories', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => $filters,
            'options' => [
                'statuses' => [
                    ['value' => 'active', 'label' => __('master-data.status.active')],
                    ['value' => 'inactive', 'label' => __('master-data.status.inactive')],
                ],
                'parents' => $all->whereNull('parent_id')->map(fn (RiskCategory $category): array => [
                    'value' => (string) $category->id,
                    'label' => $category->code.' · '.$category->name,
                    'isActive' => $category->is_active,
                ])->values()->all(),
            ],
            'groups' => $groups,
            'maxScore' => RiskCategoryRequest::maxScore(),
            'can' => ['create' => $user->can('create', RiskCategory::class)],
            'urls' => ['index' => route('master-data.categories'), 'store' => route('master-data.categories.store')],
        ]);
    }

    public function store(RiskCategoryRequest $request, CreateRiskCategoryAction $createCategory): RedirectResponse
    {
        $createCategory->execute($request->toData());

        return back()->with('status', __('master-data.categories.flash.created'));
    }

    public function update(RiskCategoryRequest $request, RiskCategory $category, UpdateRiskCategoryAction $updateCategory): RedirectResponse
    {
        $updateCategory->execute($category, $request->toData());

        return back()->with('status', __('master-data.categories.flash.updated'));
    }

    public function destroy(RiskCategory $category, DeleteRiskCategoryAction $deleteCategory): RedirectResponse
    {
        Gate::authorize('delete', $category);

        try {
            $deleteCategory->execute($category);
        } catch (RiskCategoryInUseException) {
            return back()->with('error', __('master-data.categories.in_use', ['name' => $category->name]));
        }

        return back()->with('status', __('master-data.categories.flash.deleted', ['name' => $category->name]));
    }
}
