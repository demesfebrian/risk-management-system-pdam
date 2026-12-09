<?php

declare(strict_types=1);

namespace App\Domain\Risks\Enums;

// FR-RR-04, FR-WF-02. Reviewed hanya dipakai bila jenjang approval tambahan dikonfigurasi (FR-WF-01).
enum RiskStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Reviewed = 'reviewed';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return __('risks.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted, self::Reviewed => 'info',
            self::Returned => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Closed => 'dark',
        };
    }

    // Data yang dikembalikan approver dapat diperbaiki maker sebelum diajukan ulang.
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }
}
