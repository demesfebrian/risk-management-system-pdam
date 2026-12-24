<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;

// Penilaian awal yang dibawa satu baris impor; skor residual yang kosong di file disamakan dengan inheren.
final readonly class RiskImportAssessment
{
    /**
     * @param  list<array{name: string, design: ControlDesign, effectiveness: ControlEffectiveness}>  $controls
     */
    public function __construct(
        public int $periodId,
        public int $inherentLikelihood,
        public int $inherentImpact,
        public int $residualLikelihood,
        public int $residualImpact,
        public bool $residualFromInherent,
        public array $controls,
    ) {
    }

    /**
     * @return array{period_id: int, inherent: array{int, int}, residual: array{int, int}, residual_from_inherent: bool, controls: list<array{name: string, design: string, effectiveness: string}>}
     */
    public function toPayload(): array
    {
        return [
            'period_id' => $this->periodId,
            'inherent' => [$this->inherentLikelihood, $this->inherentImpact],
            'residual' => [$this->residualLikelihood, $this->residualImpact],
            'residual_from_inherent' => $this->residualFromInherent,
            'controls' => array_map(fn (array $control): array => [
                'name' => $control['name'],
                'design' => $control['design']->value,
                'effectiveness' => $control['effectiveness']->value,
            ], $this->controls),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload): self
    {
        $inherent = (array) $payload['inherent'];
        $residual = (array) $payload['residual'];

        return new self(
            periodId: (int) $payload['period_id'],
            inherentLikelihood: (int) $inherent[0],
            inherentImpact: (int) $inherent[1],
            residualLikelihood: (int) $residual[0],
            residualImpact: (int) $residual[1],
            residualFromInherent: (bool) $payload['residual_from_inherent'],
            controls: array_values(array_map(fn (array $control): array => [
                'name' => (string) $control['name'],
                'design' => ControlDesign::from((string) $control['design']),
                'effectiveness' => ControlEffectiveness::from((string) $control['effectiveness']),
            ], (array) $payload['controls'])),
        );
    }
}
