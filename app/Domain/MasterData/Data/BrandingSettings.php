<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

final readonly class BrandingSettings
{
    public function __construct(
        public string $name,
        public string $shortName,
        public ?string $primaryColor,
        public ?string $logoPath,
        public int $logoVersion,
    ) {
    }
}
