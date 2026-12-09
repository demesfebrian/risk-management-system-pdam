<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Incidents\Actions\AddIncidentActionAction;
use App\Domain\Incidents\Actions\CompleteIncidentActionAction;
use App\Domain\Incidents\Actions\DeleteIncidentActionAction;
use App\Domain\Incidents\Actions\UpdateIncidentActionAction;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Users\Models\User;
use App\Http\Requests\Incidents\CompleteIncidentActionRequest;
use App\Http\Requests\Incidents\IncidentActionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use LogicException;

// FR-LE-05: tindakan korektif setelah insiden disetujui.
class IncidentActionController extends Controller
{
    public function store(IncidentActionRequest $request, Incident $incident, AddIncidentActionAction $addAction): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $addAction->execute($incident, $request->description(), $request->picId(), $request->dueDate(), $user);
        } catch (LogicException) {
            return back()->with('error', __('incidents.errors.stale'));
        }

        return back()->with('status', __('incidents.flash.action_added'));
    }

    public function update(IncidentActionRequest $request, Incident $incident, IncidentAction $action, UpdateIncidentActionAction $updateAction): RedirectResponse
    {
        try {
            $updateAction->execute($action, $request->description(), $request->picId(), $request->dueDate());
        } catch (LogicException) {
            return back()->with('error', __('incidents.errors.stale'));
        }

        return back()->with('status', __('incidents.flash.action_updated'));
    }

    public function destroy(Incident $incident, IncidentAction $action, DeleteIncidentActionAction $deleteAction): RedirectResponse
    {
        Gate::authorize('delete', $action);

        $deleteAction->execute($action);

        return back()->with('status', __('incidents.flash.action_deleted'));
    }

    public function complete(CompleteIncidentActionRequest $request, Incident $incident, IncidentAction $action, CompleteIncidentActionAction $completeAction): RedirectResponse
    {
        $completeAction->execute($action, $request->note());

        return back()->with('status', __('incidents.flash.action_completed'));
    }
}
