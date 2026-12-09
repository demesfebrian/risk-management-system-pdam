<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

final readonly class RiskCategoryData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public ?int $parentId,
        public ?int $appetite,
        public ?int $tolerance,
        public bool $isActive,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        $isTopLevel = $this->parentId === null;

        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'parent_id' => $this->parentId,
            // Sub-kategori mewarisi appetite dan tolerance induknya.
            'appetite' => $isTopLevel ? $this->appetite : null,
            'tolerance' => $isTopLevel ? $this->tolerance : null,
            'is_active' => $this->isActive,
        ];
    }
}
