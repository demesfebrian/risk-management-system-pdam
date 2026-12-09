<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

final readonly class DashboardFilters
{
    public function __construct(
        public ?int $periodId = null,
        public ?int $unitId = null,
        public ?int $categoryId = null,
    ) {
    }

    // Nilai berasal dari query string, jadi nilai yang tidak dikenal diabaikan, bukan ditolak.
    public static function fromInput(string $period, string $unit, string $category): self
    {
        return new self(
            periodId: ctype_digit($period) ? (int) $period : null,
            unitId: ctype_digit($unit) ? (int) $unit : null,
            categoryId: ctype_digit($category) ? (int) $category : null,
        );
    }
}
