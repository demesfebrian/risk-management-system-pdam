<?php

declare(strict_types=1);

namespace App\Domain\Kri\Data;

use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;

final readonly class KriData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public string $unit,
        public KriFrequency $frequency,
        public KriDirection $direction,
        public ?string $source,
        public bool $isActive,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'unit' => $this->unit,
            'frequency' => $this->frequency,
            'direction' => $this->direction,
            'source' => $this->source,
            'is_active' => $this->isActive,
        ];
    }
}
