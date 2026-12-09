<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Exceptions;

use InvalidArgumentException;

// BR-02: skor residual lebih tinggi dari inheren hanya boleh disimpan dengan alasan tertulis.
class ResidualIncreaseNotJustifiedException extends InvalidArgumentException
{
    public function __construct(public readonly int $inherent, public readonly int $residual)
    {
        parent::__construct("Skor residual ({$residual}) lebih tinggi dari inheren ({$inherent}) tanpa alasan.");
    }
}
