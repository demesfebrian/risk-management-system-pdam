<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Enums;

// Status persetujuan rencana mitigasi, update progres, dan perpanjangan tenggat (FR-WF-02).
enum TreatmentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('treatments.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'info',
            self::Returned => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }

    public function isPending(): bool
    {
        return $this->isEditable() || $this === self::Submitted;
    }
}
