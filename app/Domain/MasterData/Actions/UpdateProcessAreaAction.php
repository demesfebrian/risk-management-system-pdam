<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\ProcessAreaData;
use App\Domain\MasterData\Models\ProcessArea;

class UpdateProcessAreaAction
{
    public function execute(ProcessArea $area, ProcessAreaData $data): ProcessArea
    {
        $area->fill($data->toAttributes())->save();

        return $area;
    }
}
