<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Data;

final readonly class RiskContextData
{
    /**
     * @param  list<array{id: ?int, description: string, target: string, measure_unit: ?string, source: string}>  $objectives
     * @param  list<array{id: ?int, name: string, type: string, relationship: string}>  $stakeholders
     * @param  list<array{id: ?int, name: string, provision: string}>  $regulations
     */
    public function __construct(
        public int $ownerId,
        public array $objectives,
        public array $stakeholders,
        public array $regulations,
    ) {
    }
}
