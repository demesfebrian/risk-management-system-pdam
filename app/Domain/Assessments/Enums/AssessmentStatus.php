<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Enums;

// Transisi Submit/Approve/Return/Reject diatur modul Workflow (FR-WF-01, FR-WF-02).
enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Reviewed = 'reviewed';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('assessments.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted, self::Reviewed => 'info',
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
