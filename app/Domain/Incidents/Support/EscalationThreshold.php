<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Support;

use App\Domain\MasterData\Models\AppSetting;

// FR-LE-06: ambang kerugian aktual untuk eskalasi; kosong berarti eskalasi tidak aktif.
final class EscalationThreshold
{
    public const string KEY = 'incidents.escalation_threshold';

    public static function current(): ?string
    {
        $value = AppSetting::valueOf(self::KEY);

        return filled($value) ? $value : null;
    }
}
