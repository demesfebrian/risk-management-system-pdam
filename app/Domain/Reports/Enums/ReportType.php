<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

// FR-RP-05: laporan standar, termasuk Formulir D.10 (peta risiko) dan D.5 (pemantauan) Buku Pedoman.
enum ReportType: string
{
    case RiskRegister = 'risk_register';
    case RiskProfile = 'risk_profile';
    case RiskMap = 'risk_map';
    case RiskMonitoring = 'risk_monitoring';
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
        return in_array($this, [self::RiskRegister, self::RiskProfile, self::RiskMap], true);
    }

    public function usesDateRange(): bool
    {
        return $this === self::LossEvents || $this === self::RiskMonitoring;
    }

    public function usesScores(): bool
    {
        return $this->usesPeriod() || $this === self::RiskMonitoring;
    }

    public function fileSlug(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
