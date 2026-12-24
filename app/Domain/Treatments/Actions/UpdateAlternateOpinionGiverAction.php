<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Treatments\Support\OpinionGivers;
use InvalidArgumentException;

class UpdateAlternateOpinionGiverAction
{
    public function execute(?int $userId): void
    {
        if ($userId !== null && ! OpinionGivers::alternateCandidates()->contains('id', $userId)) {
            throw new InvalidArgumentException('Anggota pengganti harus pengguna aktif selain Ketua Tim MR, Direksi, Dewan Pengawas, dan SPI.');
        }

        $setting = AppSetting::query()->firstOrNew(['key' => OpinionGivers::ALTERNATE_KEY]);
        $setting->value = $userId !== null ? (string) $userId : null;
        $setting->save();
    }
}
