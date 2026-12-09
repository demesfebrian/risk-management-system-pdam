<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Data;

final readonly class IncidentTypeData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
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
            'is_active' => $this->isActive,
        ];
    }
}
