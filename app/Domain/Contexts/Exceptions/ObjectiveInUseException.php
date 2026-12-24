<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Exceptions;

use RuntimeException;

class ObjectiveInUseException extends RuntimeException
{
    /**
     * @param  list<string>  $riskCodes
     */
    public function __construct(public readonly array $riskCodes)
    {
        parent::__construct('Sasaran masih dipakai risiko: '.implode(', ', $riskCodes));
    }
}
