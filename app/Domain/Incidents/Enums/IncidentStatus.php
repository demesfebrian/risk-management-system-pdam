<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Enums;

// Laporan diverifikasi Risk Owner (FR-WF-02); Closed setelah semua tindakan korektif selesai (FR-LE-05).
enum IncidentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return __('incidents.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'info',
            self::Returned => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Closed => 'dark',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }
}
