<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exceptions;

use RuntimeException;

class TeamReportIncompleteException extends RuntimeException
{
    /**
     * @param  list<string>  $fields
     */
    public function __construct(public readonly array $fields)
    {
        parent::__construct('Isian laporan belum lengkap: '.implode(', ', $fields));
    }
}
