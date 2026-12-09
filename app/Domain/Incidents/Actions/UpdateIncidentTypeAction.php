<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentTypeData;
use App\Domain\Incidents\Models\IncidentType;

class UpdateIncidentTypeAction
{
    public function execute(IncidentType $type, IncidentTypeData $data): IncidentType
    {
        $type->fill($data->toAttributes())->save();

        return $type;
    }
}
