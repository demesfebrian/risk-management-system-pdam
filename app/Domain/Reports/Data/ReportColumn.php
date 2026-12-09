<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Reports\Enums\ColumnType;

final readonly class ReportColumn
{
    public function __construct(
        public string $label,
        public ColumnType $type = ColumnType::Text,
        public int $width = 14,
    ) {
    }
}
