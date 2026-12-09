<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Enums;

// FR-RT-04: dihitung dari tenggat dan progres terverifikasi saat ditampilkan, bukan disimpan.
enum TreatmentProgressStatus: string
{
    case OnTrack = 'on_track';
    case AtRisk = 'at_risk';
    case Overdue = 'overdue';
    case Completed = 'completed';

    public const int AT_RISK_DAYS = 7;

    public function label(): string
    {
        return __('treatments.progress_status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::OnTrack => 'info',
            self::AtRisk => 'warning',
            self::Overdue => 'danger',
            self::Completed => 'success',
        };
    }
}
