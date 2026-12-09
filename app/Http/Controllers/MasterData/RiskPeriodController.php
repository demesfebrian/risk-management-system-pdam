<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Actions\CloseRiskPeriodAction;
use App\Domain\MasterData\Actions\CreateRiskPeriodAction;
use App\Domain\MasterData\Actions\DeleteRiskPeriodAction;
use App\Domain\MasterData\Actions\ReopenRiskPeriodAction;
use App\Domain\MasterData\Actions\UpdateRiskPeriodAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Exceptions\MasterDataInUseException;
use App\Domain\MasterData\Exceptions\PeriodOverlapException;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\MasterData\Models\RiskPeriodLog;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\ClosePeriodRequest;
use App\Http\Requests\MasterData\ReopenPeriodRequest;
use App\Http\Requests\MasterData\RiskPeriodRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-MD-07, BR-05: periode penilaian; periode yang ditutup hanya dibuka Risk Admin dengan alasan tercatat.
class RiskPeriodController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskPeriod::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $filters = ['type' => $request->string('type')->toString(), 'status' => $request->string('status')->toString()];

        $periods = RiskPeriod::query()
            ->with(['closedBy', 'logs.user'])
            ->when(PeriodType::tryFrom($filters['type']), fn (Builder $query, PeriodType $type) => $query->where('type', $type))
            ->when(PeriodStatus::tryFrom($filters['status']), fn (Builder $query, PeriodStatus $status) => $query->where('status', $status))
            ->orderByDesc('start_date')
            ->orderBy('type')
            ->paginate(20)
            ->withQueryString();

        $january = CarbonImmutable::create(2000, 1, 1);

        return Inertia::render('master-data/periods', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'filters' => $filters,
            'options' => [
                'types' => Present::options(PeriodType::cases()),
                'statuses' => Present::options(PeriodStatus::cases()),
            ],
            // Nama bulan dikirim dalam bahasa aplikasi untuk saran nama periode bulanan di form.
            'monthNames' => array_map(
                fn (int $month): string => $january->addMonths($month)->locale(app()->getLocale())->translatedFormat('F'),
                range(0, 11),
            ),
            'periods' => [
                'data' => $periods->getCollection()->map(fn (RiskPeriod $period): array => [
                    'id' => $period->id,
                    'name' => $period->name,
                    'type' => $period->type->value,
                    'typeLabel' => $period->type->label(),
                    'startDate' => $period->start_date->toDateString(),
                    'endDate' => $period->end_date->toDateString(),
                    'range' => Present::date($period->start_date).' – '.Present::date($period->end_date),
                    'status' => Present::status($period->status),
                    'closedMeta' => $period->isClosed() && $period->closed_at !== null
                        ? __('master-data.periods.closed_meta', ['time' => Present::dateTime($period->closed_at), 'user' => $period->closedBy->name ?? '–'])
                        : null,
                    'history' => $period->logs->map(fn (RiskPeriodLog $log): array => [
                        'id' => $log->id,
                        'action' => $log->action->label(),
                        'at' => Present::dateTime($log->created_at),
                        'user' => $log->user->name ?? '–',
                        'reason' => $log->reason,
                    ])->all(),
                    'can' => [
                        'update' => $user->can('update', $period),
                        'delete' => $user->can('delete', $period),
                        'close' => $user->can('close', $period),
                        'reopen' => $user->can('reopen', $period),
                    ],
                    'urls' => [
                        'update' => route('master-data.periods.update', $period),
                        'destroy' => route('master-data.periods.destroy', $period),
                        'close' => route('master-data.periods.close', $period),
                        'reopen' => route('master-data.periods.reopen', $period),
                    ],
                ])->all(),
                'meta' => Present::pagination($periods),
            ],
            'can' => ['create' => $user->can('create', RiskPeriod::class)],
            'urls' => ['index' => route('master-data.periods'), 'store' => route('master-data.periods.store')],
        ]);
    }

    public function store(RiskPeriodRequest $request, CreateRiskPeriodAction $createPeriod): RedirectResponse
    {
        try {
            $createPeriod->execute($request->toData());
        } catch (PeriodOverlapException $exception) {
            return back()->withErrors(['start_date' => __('master-data.periods.overlap', ['name' => $exception->conflict->name])]);
        }

        return back()->with('status', __('master-data.periods.flash.created'));
    }

    public function update(RiskPeriodRequest $request, RiskPeriod $period, UpdateRiskPeriodAction $updatePeriod): RedirectResponse
    {
        try {
            $updatePeriod->execute($period, $request->toData());
        } catch (PeriodOverlapException $exception) {
            return back()->withErrors(['start_date' => __('master-data.periods.overlap', ['name' => $exception->conflict->name])]);
        }

        return back()->with('status', __('master-data.periods.flash.updated'));
    }

    public function close(ClosePeriodRequest $request, RiskPeriod $period, CloseRiskPeriodAction $closePeriod): RedirectResponse
    {
        $closePeriod->execute($period, $this->actor($request), $request->note(), $request->ip());

        return back()->with('status', __('master-data.periods.flash.closed', ['name' => $period->name]));
    }

    public function reopen(ReopenPeriodRequest $request, RiskPeriod $period, ReopenRiskPeriodAction $reopenPeriod): RedirectResponse
    {
        $reopenPeriod->execute($period, $this->actor($request), $request->reason(), $request->ip());

        return back()->with('status', __('master-data.periods.flash.reopened', ['name' => $period->name]));
    }

    public function destroy(RiskPeriod $period, DeleteRiskPeriodAction $deletePeriod): RedirectResponse
    {
        Gate::authorize('delete', $period);

        try {
            $deletePeriod->execute($period);
        } catch (MasterDataInUseException) {
            return back()->with('error', __('master-data.periods.in_use', ['name' => $period->name]));
        }

        return back()->with('status', __('master-data.periods.flash.deleted', ['name' => $period->name]));
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
