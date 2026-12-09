<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Exceptions\OrgUnitInUseException;
use App\Domain\MasterData\Models\OrgUnit;

// Unit yang sudah dipakai cukup dinonaktifkan agar riwayat data tetap utuh.
class DeleteOrgUnitAction
{
    public function execute(OrgUnit $orgUnit): void
    {
        if ($orgUnit->children()->exists() || $orgUnit->users()->exists()) {
            throw new OrgUnitInUseException();
        }

        $orgUnit->delete();
    }
}
