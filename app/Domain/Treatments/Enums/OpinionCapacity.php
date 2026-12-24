<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Enums;

enum OpinionCapacity: string
{
    case Chair = 'chair';
    case Alternate = 'alternate';

    public function label(): string
    {
        return __('treatments.opinion.capacity.'.$this->value);
    }
}
