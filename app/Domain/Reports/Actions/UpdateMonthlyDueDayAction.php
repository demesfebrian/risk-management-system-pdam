<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Reports\Support\TeamReportSchedule;
use InvalidArgumentException;

class UpdateMonthlyDueDayAction
{
    public function execute(int $day): void
    {
        if ($day < 1 || $day > TeamReportSchedule::MAX_DUE_DAY) {
            throw new InvalidArgumentException('Batas penerbitan harus tanggal 1 sampai '.TeamReportSchedule::MAX_DUE_DAY.'.');
        }

        $setting = AppSetting::query()->firstOrNew(['key' => TeamReportSchedule::DUE_DAY_KEY]);
        $setting->value = (string) $day;
        $setting->save();
    }
}
