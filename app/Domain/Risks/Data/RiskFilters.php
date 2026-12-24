<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

use App\Domain\Risks\Enums\RiskStatus;

final readonly class RiskFilters
{
    public function __construct(
        public ?string $search = null,
        public ?int $unitId = null,
        public ?int $categoryId = null,
        public ?RiskStatus $status = null,
        public ?int $processAreaId = null,
        public bool $needsReassessment = false,
    ) {
    }

    // Nilai berasal dari query string, jadi nilai yang tidak dikenal diabaikan, bukan ditolak.
    public static function fromInput(string $search, string $unit, string $category, string $status, string $processArea = '', string $reassessment = ''): self
    {
        $search = trim($search);

        return new self(
            search: $search === '' ? null : $search,
            unitId: ctype_digit($unit) ? (int) $unit : null,
            categoryId: ctype_digit($category) ? (int) $category : null,
            status: RiskStatus::tryFrom($status),
            processAreaId: ctype_digit($processArea) ? (int) $processArea : null,
            needsReassessment: $reassessment === '1',
        );
    }
}
