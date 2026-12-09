<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Enums;

enum ControlType: string
{
    case Preventive = 'preventive';
    case Detective = 'detective';
    case Corrective = 'corrective';

    public function label(): string
    {
        return __('assessments.control_types.'.$this->value);
    }
}
