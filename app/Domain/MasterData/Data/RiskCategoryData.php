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
        public ?string $toleranceDescription,
        public bool $isActive,
        public bool $allowsAcceptance = true,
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
            // Sub-kategori mewarisi selera dan toleransi induknya. Kolom angka `tolerance` tidak disentuh lagi.
            'appetite' => $isTopLevel ? $this->appetite : null,
            'tolerance_description' => $isTopLevel ? $this->toleranceDescription : null,
            'allows_acceptance' => $isTopLevel ? $this->allowsAcceptance : true,
            'is_active' => $this->isActive,
        ];
    }
}
