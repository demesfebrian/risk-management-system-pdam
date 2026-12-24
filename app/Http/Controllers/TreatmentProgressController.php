<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Treatments\Actions\CreateProgressUpdateAction;
use App\Domain\Treatments\Actions\DeleteProgressUpdateAction;
use App\Domain\Treatments\Actions\UpdateProgressUpdateAction;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Treatments\ProgressUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

// FR-RT-03: update progres dengan bukti, diverifikasi Risk Owner.
class TreatmentProgressController extends Controller
{
    // Update dibuat sebagai Draft lalu dilengkapi bukti di halamannya sendiri.
    public function store(ProgressUpdateRequest $request, RiskTreatment $treatment, CreateProgressUpdateAction $createProgress): RedirectResponse
    {
        try {
            $update = $createProgress->execute($treatment, $request->progress(), $request->note(), $this->actor($request), $request->details());
        } catch (LogicException) {
            return back()->with('error', __('treatments.errors.pending_progress'));
        }

        return to_route('treatments.progress.show', $update)->with('status', __('treatments.progress.created'));
    }

    public function show(Request $request, TreatmentProgressUpdate $progressUpdate): Response
    {
        Gate::authorize('view', $progressUpdate);
        $user = $this->actor($request);

        $progressUpdate->load(['treatment.risk.owner', 'creator']);
        $treatment = $progressUpdate->treatment;

        return Inertia::render('treatments/progress-show', [
            'pageTranslations' => Translations::groups(['treatments', 'workflow', 'risks']),
            'update' => [
                'id' => $progressUpdate->id,
                'progress' => $progressUpdate->progress,
                'note' => $progressUpdate->note,
                'realization' => $progressUpdate->realization,
                'obstacles' => $progressUpdate->obstacles,
                'followUp' => $progressUpdate->follow_up,
                'creator' => $progressUpdate->creator->name,
                'createdAt' => Present::dateTime($progressUpdate->created_at),
                'status' => Present::status($progressUpdate->status),
            ],
            'treatment' => ['label' => Str::limit($treatment->action_plan, 60), 'href' => route('treatments.show', $treatment)],
            'risk' => ['code' => $treatment->risk->code, 'href' => route('risks.show', $treatment->risk)],
            'attachments' => RowPresenter::attachments($progressUpdate, $user, __('treatments.fields.evidence'), __('treatments.help.evidence')),
            'workflow' => Present::workflow($progressUpdate, $user, $treatment->risk->owner->name),
            'can' => [
                'update' => $user->can('update', $progressUpdate),
                'delete' => $user->can('delete', $progressUpdate),
            ],
            'urls' => [
                'update' => route('treatments.progress.update', $progressUpdate),
                'destroy' => route('treatments.progress.destroy', $progressUpdate),
            ],
        ]);
    }

    public function update(ProgressUpdateRequest $request, TreatmentProgressUpdate $progressUpdate, UpdateProgressUpdateAction $updateProgress): RedirectResponse
    {
        $updateProgress->execute($progressUpdate, $request->progress(), $request->note(), $request->details());

        return back()->with('status', __('treatments.progress.saved'));
    }

    public function destroy(TreatmentProgressUpdate $progressUpdate, DeleteProgressUpdateAction $deleteProgress): RedirectResponse
    {
        Gate::authorize('delete', $progressUpdate);

        $treatment = $progressUpdate->treatment;
        $deleteProgress->execute($progressUpdate);

        return to_route('treatments.show', $treatment)->with('status', __('treatments.progress.deleted'));
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
