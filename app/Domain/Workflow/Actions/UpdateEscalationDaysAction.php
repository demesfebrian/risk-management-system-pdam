<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Workflow\Support\EscalationSettings;
use InvalidArgumentException;

class UpdateEscalationDaysAction
{
    public function execute(int $days): void
    {
        if ($days < 0 || $days > EscalationSettings::MAX_DAYS) {
            throw new InvalidArgumentException('Batas hari kerja eskalasi harus 0 sampai '.EscalationSettings::MAX_DAYS.'.');
        }

        $setting = AppSetting::query()->firstOrNew(['key' => EscalationSettings::KEY]);
        $setting->value = (string) $days;
        $setting->save();
    }
}
