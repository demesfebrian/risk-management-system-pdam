<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Support;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Treatments\Enums\OpinionCapacity;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

// FR-RT-08: Ketua Tim MR memberi pendapat, kecuali atas risiko unitnya sendiri; untuk itu berlaku anggota yang ditunjuk di pengaturan.
final class OpinionGivers
{
    public const string ALTERNATE_KEY = 'risk_team.alternate_opinion_user_id';

    /**
     * @return Collection<int, User>
     */
    public static function for(RiskTreatment $treatment): Collection
    {
        $independent = fn (User $user): bool => ! self::isConflicted($user, $treatment);
        $chairs = self::chairs()->filter($independent)->values();

        if ($chairs->isNotEmpty()) {
            return $chairs;
        }

        $alternate = self::alternate();

        return (new Collection($alternate !== null ? [$alternate] : []))->filter($independent)->values();
    }

    public static function allows(User $user, RiskTreatment $treatment): bool
    {
        return self::mayBeAsked($user) && self::for($treatment)->contains('id', $user->id);
    }

    // Pemeriksaan murah sebelum menelusuri dokumen satu per satu.
    public static function mayBeAsked(User $user): bool
    {
        return $user->can(Permission::RisksGiveOpinion->value) || self::alternateId() === $user->id;
    }

    public static function capacityOf(User $user): OpinionCapacity
    {
        return $user->can(Permission::RisksGiveOpinion->value) ? OpinionCapacity::Chair : OpinionCapacity::Alternate;
    }

    /**
     * @return Collection<int, User>
     */
    public static function chairs(): Collection
    {
        return User::permission(Permission::RisksGiveOpinion->value)->where('status', UserStatus::Active)->orderBy('name')->get();
    }

    public static function alternateId(): ?int
    {
        $value = AppSetting::valueOf(self::ALTERNATE_KEY);

        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }

    public static function alternate(): ?User
    {
        $id = self::alternateId();

        return $id !== null ? self::alternateCandidates()->firstWhere('id', $id) : null;
    }

    /**
     * Pedoman 3.2.5: pegawai SPI tidak boleh menjadi anggota Tim MR; Direksi dan Dewan Pengawas memutuskan dan mengawasi.
     *
     * @return Collection<int, User>
     */
    public static function alternateCandidates(): Collection
    {
        return User::permission(Permission::RisksView->value)
            ->where('status', UserStatus::Active)
            ->whereDoesntHave('roles', fn (Builder $roles) => $roles->whereIn('name', [
                Role::KetuaTimMr->value, Role::Direksi->value, Role::DewanPengawas->value, Role::Spi->value,
            ]))
            ->with('orgUnits')
            ->orderBy('name')
            ->get();
    }

    private static function isConflicted(User $user, RiskTreatment $treatment): bool
    {
        return $user->canAccessOrgUnit($treatment->risk->org_unit_id)
            || $treatment->risk->owner_id === $user->id
            || $treatment->makerId() === $user->id
            // Termasuk yang menyetujui tahap pertama sebagai penerima delegasi.
            || $treatment->approvals()->where('user_id', $user->id)->exists()
            || $user->can(Permission::RisksApproveAcceptance->value);
    }
}
