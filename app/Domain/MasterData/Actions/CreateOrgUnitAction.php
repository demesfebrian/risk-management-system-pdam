<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;

class CreateOrgUnitAction
{
    public function execute(string $code, string $name, OrgUnitLevel $level, ?int $parentId, bool $isActive): OrgUnit
    {
        return OrgUnit::create([
            'code' => $code,
            'name' => $name,
            'level' => $level,
            'parent_id' => $parentId,
            'is_active' => $isActive,
        ]);
    }
}
