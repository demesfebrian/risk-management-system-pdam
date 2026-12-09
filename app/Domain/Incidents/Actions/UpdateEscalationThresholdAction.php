<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Support\EscalationThreshold;
use App\Domain\MasterData\Models\AppSetting;
use InvalidArgumentException;

class UpdateEscalationThresholdAction
{
    public function execute(?string $amount): void
    {
        if ($amount !== null && IncidentData::cents($amount) <= 0) {
            throw new InvalidArgumentException('Ambang eskalasi harus lebih dari nol atau dikosongkan.');
        }

        $setting = AppSetting::query()->firstOrNew(['key' => EscalationThreshold::KEY]);
        $setting->value = $amount;
        $setting->save();
    }
}
