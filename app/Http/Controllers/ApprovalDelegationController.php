<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\CreateApprovalDelegationAction;
use App\Domain\Workflow\Actions\RevokeApprovalDelegationAction;
use App\Domain\Workflow\Models\ApprovalDelegation;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Workflow\ApprovalDelegationRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-UM-08: delegasi wewenang approval sementara (cuti atau dinas) dengan periode berlaku.
class ApprovalDelegationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ApprovalDelegation::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $all = $user->can('viewAll', ApprovalDelegation::class);

        $delegations = ApprovalDelegation::query()
            ->with(['delegator', 'delegate'])
            ->when(! $all, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('delegator_id', $user->id)->orWhere('delegate_id', $user->id)))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return Inertia::render('delegations/index', [
            'pageTranslations' => Translations::groups(['delegations']),
            'delegations' => $delegations->map(fn (ApprovalDelegation $delegation): array => [
                'id' => $delegation->id,
                'delegator' => $delegation->delegator->name,
                'delegate' => $delegation->delegate->name,
                'startsOn' => Present::date($delegation->starts_on),
                'endsOn' => Present::date($delegation->ends_on),
                'reason' => $delegation->reason,
                'status' => $delegation->status(),
                'statusLabel' => __('delegations.status.'.$delegation->status()),
                'isMine' => $delegation->delegator_id === $user->id,
                'can' => ['revoke' => $user->can('revoke', $delegation)],
                'urls' => ['revoke' => route('delegations.revoke', $delegation)],
            ])->all(),
            'delegates' => User::permission(Permission::RisksApprove->value)
                ->where('status', UserStatus::Active)
                ->whereKeyNot($user->id)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $candidate): array => ['value' => (string) $candidate->id, 'label' => $candidate->name])
                ->all(),
            'today' => ApprovalDelegation::today()->toDateString(),
            'can' => ['create' => $user->can('create', ApprovalDelegation::class)],
            'urls' => ['store' => route('delegations.store')],
        ]);
    }

    public function store(ApprovalDelegationRequest $request, CreateApprovalDelegationAction $create): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $create->execute($user, $request->delegate(), $request->startsOn(), $request->endsOn(), $request->reason());

        return back()->with('status', __('delegations.flash.created'));
    }

    public function revoke(Request $request, ApprovalDelegation $delegation, RevokeApprovalDelegationAction $revoke): RedirectResponse
    {
        Gate::authorize('revoke', $delegation);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $revoke->execute($delegation, $user);

        return back()->with('status', __('delegations.flash.revoked'));
    }
}
