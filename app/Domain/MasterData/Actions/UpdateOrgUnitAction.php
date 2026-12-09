<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use InvalidArgumentException;

class UpdateOrgUnitAction
{
    public function execute(
        OrgUnit $orgUnit,
        string $code,
        string $name,
        OrgUnitLevel $level,
        ?int $parentId,
        bool $isActive,
    ): OrgUnit {
        // Penjaga terakhir; pesan ramah pengguna datang dari validasi di lapisan UI.
        if ($parentId !== null && ($parentId === $orgUnit->id || in_array($parentId, $orgUnit->descendantIds(), true))) {
            throw new InvalidArgumentException('Induk unit tidak boleh unit itu sendiri atau turunannya.');
        }

        $orgUnit->update([
            'code' => $code,
            'name' => $name,
            'level' => $level,
            'parent_id' => $parentId,
            'is_active' => $isActive,
        ]);

        return $orgUnit;
    }
}
