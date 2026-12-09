<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

// FR-RP-05: lima laporan standar.
enum ReportType: string
{
    case RiskRegister = 'risk_register';
    case RiskProfile = 'risk_profile';
    case TreatmentStatus = 'treatment_status';
    case Kri = 'kri';
    case LossEvents = 'loss_events';

    public function label(): string
    {
        return __('reports.types.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('reports.types.'.$this->value.'.description');
    }

    public function usesPeriod(): bool
    {
        return $this === self::RiskRegister || $this === self::RiskProfile;
    }

    public function usesDateRange(): bool
    {
        return $this === self::LossEvents;
    }

    public function fileSlug(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
