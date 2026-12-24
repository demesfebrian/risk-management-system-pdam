<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Enums;

enum ObjectiveSource: string
{
    case Renbis = 'renbis';
    case Rkap = 'rkap';
    case Other = 'other';

    public function label(): string
    {
        return __('contexts.sources.'.$this->value);
    }
}
