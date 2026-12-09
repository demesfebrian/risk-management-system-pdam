<?php

declare(strict_types=1);

namespace App\Http\Controllers\MasterData;

use App\Domain\Incidents\Actions\UpdateEscalationThresholdAction;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\EscalationThreshold;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Translations;
use App\Http\Presenters\MasterDataTabs;
use App\Http\Presenters\Present;
use App\Http\Requests\MasterData\EscalationThresholdRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-LE-06: ambang kerugian untuk eskalasi insiden.
class EscalationController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('viewAny', AppSetting::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $current = EscalationThreshold::current();
        $setting = AppSetting::query()->where('key', EscalationThreshold::KEY)->first();

        return Inertia::render('master-data/incident-escalation', [
            'pageTranslations' => Translations::groups(['master-data', 'incidents']),
            'masterDataTabs' => MasterDataTabs::for($request),
            'current' => $current !== null ? Rupiah::format($current) : null,
            'threshold' => Rupiah::forInput($current),
            'updatedAt' => Present::dateTime($setting?->updated_at),
            'escalatedCount' => Incident::query()->whereNotNull('escalated_at')->count(),
            'can' => ['update' => $user->can('update', AppSetting::class)],
            'urls' => ['update' => route('master-data.incident-escalation.update')],
        ]);
    }

    public function update(EscalationThresholdRequest $request, UpdateEscalationThresholdAction $updateThreshold): RedirectResponse
    {
        $amount = $request->amount();
        $updateThreshold->execute($amount);

        return back()->with('status', __($amount === null ? 'incidents.escalation.flash.disabled' : 'incidents.escalation.flash.saved'));
    }
}
