<?php

declare(strict_types=1);

namespace App\Domain\Kri\Data;

use App\Domain\Kri\Models\RiskKri;
use Carbon\CarbonImmutable;

final readonly class KriImportRow
{
    public function __construct(
        public int $row,
        public RiskKri $riskKri,
        public CarbonImmutable $date,
        public string $value,
        public ?string $note,
    ) {
    }
}
