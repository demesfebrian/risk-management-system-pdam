<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\ActivateRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\DeleteRiskMatrixAction;
use App\Domain\MasterData\Actions\UpdateRiskMatrixAction;
use App\Domain\MasterData\Data\BpkpRiskMatrixTemplate;
use App\Domain\MasterData\Enums\MatrixAxis;
use App\Domain\MasterData\Exceptions\AppetiteExceedsMatrixException;
use App\Domain\MasterData\Exceptions\MasterDataInUseException;
use App\Domain\MasterData\Models\RiskLevel;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskMatrixScale;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\CreateRiskMatrixRequest;
use App\Http\Requests\MasterData\UpdateRiskMatrixRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-MD-03, BR-01: matriks risiko, skala kemungkinan/dampak, dan rentang level.
class RiskMatrixController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskMatrix::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $matrices = RiskMatrix::query()->orderByDesc('is_active')->orderBy('name')->get();
        $matrix = $matrices->firstWhere('id', $request->integer('matrix')) ?? $matrices->first();
        $matrix?->load(['scales', 'levels', 'cells', 'categoryCriteria']);

        return Inertia::render('master-data/matrix', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'matrices' => $matrices->map(fn (RiskMatrix $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'size' => $item->likelihood_size.'×'.$item->impact_size,
                'isActive' => $item->is_active,
                'can' => ['activate' => $user->can('activate', $item), 'delete' => $user->can('delete', $item)],
                'urls' => [
                    'show' => route('master-data.matrix', ['matrix' => $item->id]),
                    'activate' => route('master-data.matrix.activate', $item),
                    'destroy' => route('master-data.matrix.destroy', $item),
                ],
            ])->all(),
            'matrix' => $matrix === null ? null : [
                'id' => $matrix->id,
                'name' => $matrix->name,
                'isActive' => $matrix->is_active,
                'maxScore' => $matrix->maxScore(),
                'heatMap' => Present::matrix($matrix),
                'cells' => $matrix->cells->groupBy('likelihood')->map(fn ($row) => $row->sortBy('impact')->pluck('score')->values()->all())->values()->all(),
                'categoryCriteria' => $matrix->categoryCriteria->groupBy('category_code')->map(fn ($rows, $code) => [
                    'code' => $code,
                    'impacts' => $rows->sortBy('impact')->pluck('description')->values()->all(),
                ])->sortBy(fn (array $row): int|false => array_search($row['code'], array_keys(BpkpRiskMatrixTemplate::CATEGORY_CRITERIA), true))->values()->all(),
                'levels' => $matrix->levels->map(fn (RiskLevel $level): array => [
                    'name' => $level->name,
                    'minScore' => $level->min_score,
                    'maxScore' => $level->max_score,
                    'color' => $level->color,
                ])->values()->all(),
                'likelihood' => $matrix->scalesFor(MatrixAxis::Likelihood)->map(fn (RiskMatrixScale $scale): array => [
                    'value' => $scale->value,
                    'label' => $scale->label,
                    'description' => $scale->description,
                ])->values()->all(),
                'impact' => $matrix->scalesFor(MatrixAxis::Impact)->map(fn (RiskMatrixScale $scale): array => [
                    'value' => $scale->value,
                    'label' => $scale->label,
                    'description' => $scale->description,
                    'financialCriteria' => $scale->financial_criteria,
                ])->values()->all(),
                'can' => ['update' => $user->can('update', $matrix), 'activate' => $user->can('activate', $matrix)],
                'urls' => [
                    'update' => route('master-data.matrix.update', $matrix),
                    'activate' => route('master-data.matrix.activate', $matrix),
                ],
            ],
            'axisLabels' => ['likelihood' => MatrixAxis::Likelihood->label(), 'impact' => MatrixAxis::Impact->label()],
            'limits' => ['minSize' => RiskMatrix::MIN_SIZE, 'maxSize' => RiskMatrix::MAX_SIZE, 'maxLevels' => UpdateRiskMatrixRequest::MAX_LEVELS],
            'can' => ['create' => $user->can('create', RiskMatrix::class)],
            'urls' => ['store' => route('master-data.matrix.store')],
        ]);
    }

    public function store(CreateRiskMatrixRequest $request, CreateRiskMatrixAction $createMatrix): RedirectResponse
    {
        $matrix = $createMatrix->execute(
            trim($request->string('name')->toString()),
            $request->integer('likelihood_size'),
            $request->integer('impact_size'),
            activate: ! RiskMatrix::query()->where('is_active', true)->exists(),
        );

        return to_route('master-data.matrix', ['matrix' => $matrix->id])->with('status', __('master-data.matrix.flash.created'));
    }

    public function update(UpdateRiskMatrixRequest $request, RiskMatrix $matrix, UpdateRiskMatrixAction $updateMatrix): RedirectResponse
    {
        $updateMatrix->execute($matrix, trim($request->string('name')->toString()), $request->likelihood(), $request->impact(), $request->levels(), $request->cells());

        return back()->with('status', __('master-data.matrix.flash.updated'));
    }

    public function activate(RiskMatrix $matrix, ActivateRiskMatrixAction $activateMatrix): RedirectResponse
    {
        Gate::authorize('activate', $matrix);

        try {
            $activateMatrix->execute($matrix);
        } catch (AppetiteExceedsMatrixException $exception) {
            return back()->with('error', __('master-data.matrix.appetite_conflict', [
                'max' => $matrix->maxScore(),
                'categories' => implode(', ', $exception->categoryNames),
            ]));
        }

        return back()->with('status', __('master-data.matrix.flash.activated', ['name' => $matrix->name]));
    }

    public function destroy(RiskMatrix $matrix, DeleteRiskMatrixAction $deleteMatrix): RedirectResponse
    {
        Gate::authorize('delete', $matrix);

        try {
            $deleteMatrix->execute($matrix);
        } catch (MasterDataInUseException) {
            return back()->with('error', __('master-data.matrix.in_use', ['name' => $matrix->name]));
        }

        return to_route('master-data.matrix')->with('status', __('master-data.matrix.flash.deleted', ['name' => $matrix->name]));
    }
}
