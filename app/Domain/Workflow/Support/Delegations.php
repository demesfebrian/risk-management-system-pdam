<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Support;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Models\ApprovalDelegation;
use Illuminate\Database\Eloquent\Collection;

// FR-UM-08: pemegang delegasi yang berlaku bertindak sebagai approver pemberi delegasi. Delegasi tidak berantai.
final class Delegations
{
    /**
     * @return list<int>
     */
    public static function delegatorIds(User $delegate): array
    {
        return ApprovalDelegation::query()->active()->where('delegate_id', $delegate->id)->pluck('delegator_id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Id approver yang wewenangnya dipegang pengguna: dirinya sendiri dan pemberi delegasi.
     *
     * @return list<int>
     */
    public static function approverIds(User $user): array
    {
        return [$user->id, ...self::delegatorIds($user)];
    }

    public static function actsFor(User $user, int $approverId): bool
    {
        return $approverId === $user->id || in_array($approverId, self::delegatorIds($user), true);
    }

    /**
     * Approver beserta pemegang delegasinya yang berlaku, untuk notifikasi.
     *
     * @param  Collection<int, User>  $approvers
     * @return Collection<int, User>
     */
    public static function withDelegates(Collection $approvers): Collection
    {
        if ($approvers->isEmpty()) {
            return $approvers;
        }

        $delegateIds = ApprovalDelegation::query()->active()->whereIn('delegator_id', $approvers->modelKeys())->pluck('delegate_id')->all();
        $extra = User::query()->whereKey($delegateIds)->where('status', UserStatus::Active)->get();

        return $approvers->merge($extra)->unique('id')->values();
    }

    /**
     * Unit kerja pemberi delegasi yang berlaku, agar pemegang delegasi dapat membuka datanya.
     *
     * @return list<int>
     */
    public static function delegatedUnitIds(User $delegate): array
    {
        $delegators = self::delegatorIds($delegate);

        if ($delegators === []) {
            return [];
        }

        return User::query()->whereKey($delegators)->with('orgUnits:id')->get()
            ->flatMap(fn (User $user) => $user->orgUnits->pluck('id'))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
