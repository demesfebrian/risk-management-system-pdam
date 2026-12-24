<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\ProcessAreaData;
use App\Domain\MasterData\Models\ProcessArea;

class CreateProcessAreaAction
{
    public function execute(ProcessAreaData $data): ProcessArea
    {
        return ProcessArea::create($data->toAttributes());
    }
}
