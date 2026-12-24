<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Exceptions;

use RuntimeException;

class RiskContextExistsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Unit ini sudah memiliki konteks risiko pada periode tersebut.');
    }
}
