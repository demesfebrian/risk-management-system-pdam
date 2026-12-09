<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Exceptions\IncidentTypeInUseException;
use App\Domain\Incidents\Models\IncidentType;

// Jenis yang sudah dipakai insiden cukup dinonaktifkan agar klasifikasi insiden lama tetap utuh.
class DeleteIncidentTypeAction
{
    public function execute(IncidentType $type): void
    {
        if ($type->incidents()->exists()) {
            throw new IncidentTypeInUseException();
        }

        $type->delete();
    }
}
