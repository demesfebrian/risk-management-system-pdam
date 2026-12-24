<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

final readonly class ProcessAreaData
{
    public function __construct(
        public string $name,
        public ?string $scope,
        public bool $isActive,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return ['name' => $this->name, 'scope' => $this->scope, 'is_active' => $this->isActive];
    }
}
