<?php

declare(strict_types=1);

namespace App\Domain\Kri\Data;

final readonly class KriImportError
{
    public function __construct(
        public int $row,
        public string $column,
        public string $message,
    ) {
    }
}
