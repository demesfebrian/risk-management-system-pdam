<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Actions\BuildAccountSummaryAction;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Data\DashboardFilters;
use App\Domain\Reports\Support\ReportOptions;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\DashboardPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// FR-RP-01..04. Super Admin tidak melihat data risiko, sehingga mendapat ringkasan akun.
class DashboardController extends Controller
{
    public function __invoke(Request $request, BuildDashboardAction $buildDashboard, BuildAccountSummaryAction $buildAccountSummary): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $props = ['pageTranslations' => Translations::groups(['dashboard']), 'data' => null, 'accounts' => null];

        if ($user->can(Permission::RisksView->value)) {
            $period = $request->string('period')->toString();
            if ($period === '') {
                $period = (string) (BuildDashboardAction::defaultPeriodId($user) ?? '');
            }

            $filters = [
                'period' => $period,
                'unit' => $request->string('unit')->toString(),
                'category' => $request->string('category')->toString(),
                'process_area' => $request->string('process_area')->toString(),
            ];
            $data = $buildDashboard->execute($user, DashboardFilters::fromInput($filters['period'], $filters['unit'], $filters['category'], $filters['process_area']));

            return Inertia::render('dashboard', [
                ...$props,
                'filters' => $filters,
                'options' => [
                    'periods' => RiskPeriod::query()->orderByDesc('start_date')->get()
                        ->map(fn (RiskPeriod $option): array => ['value' => (string) $option->id, 'label' => $option->name])->all(),
                    'units' => array_map(fn (array $row): array => [
                        'value' => (string) $row['unit']->id,
                        'label' => $row['unit']->name,
                        'depth' => $row['depth'],
                    ], ReportOptions::units($user)),
                    'categories' => RiskCategory::query()->topLevel()->orderBy('code')->get()
                        ->map(fn (RiskCategory $option): array => ['value' => (string) $option->id, 'label' => $option->code.' · '.$option->name])->all(),
                    'processAreas' => ProcessArea::query()->orderBy('name')->get()
                        ->map(fn (ProcessArea $option): array => ['value' => (string) $option->id, 'label' => $option->name])->all(),
                ],
                'data' => (new DashboardPresenter($user, $filters['unit'], $filters['process_area']))->present($data),
                'dashboardUrl' => route('dashboard'),
            ]);
        }

        return Inertia::render('dashboard', [
            ...$props,
            'accounts' => $user->can(Permission::UsersManage->value) ? [
                'counts' => $buildAccountSummary->execute(),
                'url' => route('users.index'),
            ] : null,
        ]);
    }
}
