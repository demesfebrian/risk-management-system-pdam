<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

final readonly class RiskImportError
{
    public function __construct(
        public int $row,
        public string $column,
        public string $message,
    ) {
    }
}
