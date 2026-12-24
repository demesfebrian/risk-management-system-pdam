<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Enums;

enum StakeholderType: string
{
    case Internal = 'internal';
    case External = 'external';

    public function label(): string
    {
        return __('contexts.stakeholder_types.'.$this->value);
    }
}
