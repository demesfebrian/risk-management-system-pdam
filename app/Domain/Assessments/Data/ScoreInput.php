<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Data;

final readonly class ScoreInput
{
    public function __construct(
        public int $likelihood,
        public int $impact,
        public string $justification,
    ) {
    }
}
