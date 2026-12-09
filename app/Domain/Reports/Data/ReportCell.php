<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\MasterData\Models\RiskLevel;

// Sel berwarna, misalnya level risiko dan sel heat map.
final readonly class ReportCell
{
    public string $textColor;

    public function __construct(
        public string|int|null $value,
        public string $background,
    ) {
        $this->textColor = RiskLevel::textColorFor($background);
    }
}
