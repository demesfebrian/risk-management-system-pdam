<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Enums;

// FR-RT-01. Terima (risk acceptance) tidak memerlukan rencana aksi.
enum TreatmentResponse: string
{
    case Avoid = 'avoid';
    case Reduce = 'reduce';
    case Transfer = 'transfer';
    case Accept = 'accept';

    public function label(): string
    {
        return __('treatments.responses.'.$this->value);
    }

    public function requiresActionPlan(): bool
    {
        return $this !== self::Accept;
    }

    /**
     * @return list<self>
     */
    public static function actionPlanCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $case): bool => $case->requiresActionPlan()));
    }
}
