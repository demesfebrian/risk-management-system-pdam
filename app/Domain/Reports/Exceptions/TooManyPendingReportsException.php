<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exceptions;

use RuntimeException;

class TooManyPendingReportsException extends RuntimeException
{
    public static function limit(int $max): self
    {
        return new self(__('reports.errors.too_many_pending', ['max' => $max]));
    }
}
