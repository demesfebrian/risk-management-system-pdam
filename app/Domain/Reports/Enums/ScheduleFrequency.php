<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

enum ScheduleFrequency: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return __('reports.schedules.frequencies.'.$this->value);
    }

    // Mingguan memakai hari ISO (1 Senin sampai 7 Minggu); bulanan dibatasi sampai 28 agar ada di setiap bulan.
    public function maxDay(): int
    {
        return match ($this) {
            self::Weekly => 7,
            self::Monthly => 28,
        };
    }
}
