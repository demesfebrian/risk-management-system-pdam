<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Enums;

// FR-RA-01 inheren, FR-RA-03 residual, FR-RA-04 target (opsional).
enum ScoreType: string
{
    case Inherent = 'inherent';
    case Residual = 'residual';
    case Target = 'target';

    public function label(): string
    {
        return __('assessments.types.'.$this->value);
    }

    public function isRequired(): bool
    {
        return $this !== self::Target;
    }
}
