<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentTypeData;
use App\Domain\Incidents\Models\IncidentType;

class CreateIncidentTypeAction
{
    public function execute(IncidentTypeData $data): IncidentType
    {
        $type = new IncidentType($data->toAttributes());
        $type->save();

        return $type;
    }
}
