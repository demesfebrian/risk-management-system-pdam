<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Reports\Actions\UpdateMonthlyDueDayAction;
use App\Domain\Reports\Support\TeamReportSchedule;
use App\Domain\Treatments\Actions\UpdateAlternateOpinionGiverAction;
use App\Domain\Treatments\Support\OpinionGivers;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Requests\MasterData\RiskTeamRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-RT-08: pemberi pendapat atas penerimaan risiko; FR-RP-08: batas penerbitan laporan bulanan.
class RiskTeamController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('viewAny', AppSetting::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('master-data/risk-team', [
            'pageTranslations' => Translations::groups(['master-data']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'chairs' => OpinionGivers::chairs()->load('orgUnits')->map(fn (User $chair): array => ['name' => $chair->name, 'units' => $chair->orgUnits->pluck('name')->implode(', ')])->values()->all(),
            'alternateId' => (string) OpinionGivers::alternate()?->id,
            'candidates' => OpinionGivers::alternateCandidates()->map(fn (User $candidate): array => [
                'value' => (string) $candidate->id,
                'label' => implode(' · ', array_filter([$candidate->name, $candidate->orgUnits->pluck('name')->implode(', ')])),
            ])->values()->all(),
            'monthlyDueDay' => TeamReportSchedule::monthlyDueDay(),
            'maxDueDay' => TeamReportSchedule::MAX_DUE_DAY,
            'can' => ['update' => $user->can('update', AppSetting::class)],
            'urls' => ['update' => route('master-data.risk-team.update')],
        ]);
    }

    public function update(RiskTeamRequest $request, UpdateAlternateOpinionGiverAction $updateAlternate, UpdateMonthlyDueDayAction $updateDueDay): RedirectResponse
    {
        $updateAlternate->execute($request->alternateId());
        if ($request->monthlyDueDay() !== null) {
            $updateDueDay->execute($request->monthlyDueDay());
        }

        return back()->with('status', __('master-data.risk_team.saved'));
    }
}
