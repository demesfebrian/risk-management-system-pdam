<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Enums;

// Transisi Submit/Approve/Return/Reject diatur modul Workflow (FR-WF-01, FR-WF-02).
enum RiskContextStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('contexts.status.'.$this->value);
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
}
