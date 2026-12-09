<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Enums;

// FR-RA-02: Efektif, Kurang Efektif, Tidak Efektif.
enum ControlEffectiveness: string
{
    case Effective = 'effective';
    case PartiallyEffective = 'partially_effective';
    case Ineffective = 'ineffective';

    public function label(): string
    {
        return __('assessments.effectiveness.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Effective => 'success',
            self::PartiallyEffective => 'warning',
            self::Ineffective => 'danger',
        };
    }
}
