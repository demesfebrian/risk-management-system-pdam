<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Support;

use App\Domain\MasterData\Models\AppSetting;

// FR-WF-05: batas hari kerja; 0 menonaktifkan eskalasi approval.
final class EscalationSettings
{
    public const string KEY = 'workflow.escalation_days';

    public const int MAX_DAYS = 30;

    public static function days(): int
    {
        $value = AppSetting::valueOf(self::KEY);

        return $value !== null && ctype_digit($value) ? min((int) $value, self::MAX_DAYS) : (int) config('rms.workflow.escalation_days');
    }
}
