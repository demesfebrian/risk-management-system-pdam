<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Data;

use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;

final readonly class ControlData
{
    public function __construct(
        public string $name,
        public ControlType $type,
        public ControlEffectiveness $effectiveness,
        public ?string $description,
        public ?ControlDesign $design = null,
    ) {
    }
}
