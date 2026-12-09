<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Exceptions;

use RuntimeException;

class AppetiteExceedsMatrixException extends RuntimeException
{
    /**
     * @param  list<string>  $categoryNames
     */
    public function __construct(public readonly array $categoryNames)
    {
        parent::__construct('Risk appetite/tolerance melebihi skor maksimum matriks.');
    }
}
