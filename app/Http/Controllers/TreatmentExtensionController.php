<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Treatments\Actions\CreateExtensionAction;
use App\Domain\Treatments\Actions\DeleteExtensionAction;
use App\Domain\Treatments\Actions\UpdateExtensionAction;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Treatments\ExtensionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

// FR-RT-06: perpanjangan tenggat dengan persetujuan Risk Owner.
class TreatmentExtensionController extends Controller
{
    public function store(ExtensionRequest $request, RiskTreatment $treatment, CreateExtensionAction $createExtension): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $extension = $createExtension->execute($treatment, $request->requestedDueDate(), $request->reason(), $user);
        } catch (LogicException) {
            return back()->with('error', __('treatments.errors.pending_extension'));
        }

        return to_route('treatments.extensions.show', $extension)->with('status', __('treatments.extensions.created'));
    }

    public function show(Request $request, TreatmentExtension $extension): Response
    {
        Gate::authorize('view', $extension);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $extension->load(['treatment.risk.owner', 'creator']);
        $treatment = $extension->treatment;

        return Inertia::render('treatments/extension-show', [
            'pageTranslations' => Translations::groups(['treatments', 'workflow']),
            'extension' => [
                'id' => $extension->id,
                'title' => __('treatments.extensions.title_for', ['date' => $extension->requested_due_date->format('d/m/Y')]),
                'currentDueDate' => Present::date($treatment->due_date),
                'previousDueDate' => Present::date($extension->previous_due_date),
                'requestedDueDate' => Present::date($extension->requested_due_date),
                'reason' => $extension->reason,
                'creator' => $extension->creator->name,
                'createdAt' => Present::dateTime($extension->created_at),
                'status' => Present::status($extension->status),
            ],
            'values' => [
                'requested_due_date' => $extension->requested_due_date->toDateString(),
                'reason' => $extension->reason,
            ],
            'treatment' => ['label' => Str::limit($treatment->action_plan, 60), 'href' => route('treatments.show', $treatment)],
            'risk' => ['code' => $treatment->risk->code, 'href' => route('risks.show', $treatment->risk)],
            'workflow' => Present::workflow($extension, $user, $treatment->risk->owner->name),
            'can' => [
                'update' => $user->can('update', $extension),
                'delete' => $user->can('delete', $extension),
            ],
            'urls' => [
                'update' => route('treatments.extensions.update', $extension),
                'destroy' => route('treatments.extensions.destroy', $extension),
            ],
        ]);
    }

    public function update(ExtensionRequest $request, TreatmentExtension $extension, UpdateExtensionAction $updateExtension): RedirectResponse
    {
        $updateExtension->execute($extension, $request->requestedDueDate(), $request->reason());

        return back()->with('status', __('treatments.extensions.saved'));
    }

    public function destroy(TreatmentExtension $extension, DeleteExtensionAction $deleteExtension): RedirectResponse
    {
        Gate::authorize('delete', $extension);

        $treatment = $extension->treatment;
        $deleteExtension->execute($extension);

        return to_route('treatments.show', $treatment)->with('status', __('treatments.extensions.deleted'));
    }
}
