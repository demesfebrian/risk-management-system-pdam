<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Enums;

enum MatrixAxis: string
{
    case Likelihood = 'likelihood';
    case Impact = 'impact';

    public function label(): string
    {
        return __('master-data.matrix.axis.'.$this->value);
    }
}
