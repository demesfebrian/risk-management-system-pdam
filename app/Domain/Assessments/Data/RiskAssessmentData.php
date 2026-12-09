<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Data;

use App\Domain\Assessments\Enums\ScoreType;

final readonly class RiskAssessmentData
{
    /**
     * @param  list<ControlData>  $controls
     */
    public function __construct(
        public ScoreInput $inherent,
        public ScoreInput $residual,
        public ?ScoreInput $target,
        public array $controls,
        public ?string $residualIncreaseReason = null,
    ) {
    }

    /**
     * @return array<string, ?ScoreInput>
     */
    public function scores(): array
    {
        return [
            ScoreType::Inherent->value => $this->inherent,
            ScoreType::Residual->value => $this->residual,
            ScoreType::Target->value => $this->target,
        ];
    }
}
