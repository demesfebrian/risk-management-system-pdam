<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Data;

// Rincian Formulir D.5; boleh kosong karena update lama tidak memilikinya.
final readonly class ProgressDetails
{
    public function __construct(
        public ?string $realization = null,
        public ?string $obstacles = null,
        public ?string $followUp = null,
    ) {
    }

    /**
     * @return array{realization: ?string, obstacles: ?string, follow_up: ?string}
     */
    public function toArray(): array
    {
        return ['realization' => $this->realization, 'obstacles' => $this->obstacles, 'follow_up' => $this->followUp];
    }
}
