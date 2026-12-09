<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

use Carbon\CarbonImmutable;

final readonly class RiskData
{
    /**
     * @param  list<string>  $causes
     * @param  list<string>  $impacts
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public int $orgUnitId,
        public int $categoryId,
        public ?string $objective,
        public int $ownerId,
        public CarbonImmutable $identifiedAt,
        public array $causes,
        public array $impacts,
        public ?string $sopCode = null,
        public ?string $sopReference = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'org_unit_id' => $this->orgUnitId,
            'risk_category_id' => $this->categoryId,
            'objective' => $this->objective,
            'sop_code' => $this->sopCode,
            'sop_reference' => $this->sopReference,
            'owner_id' => $this->ownerId,
            'identified_at' => $this->identifiedAt->toDateString(),
        ];
    }

    /**
     * @return array{title: string, description: ?string, org_unit_id: int, risk_category_id: int, objective: ?string, sop_code: ?string, sop_reference: ?string, owner_id: int, identified_at: string, causes: list<string>, impacts: list<string>}
     */
    public function toPayload(): array
    {
        return [
            ...$this->toAttributes(),
            'causes' => $this->causes,
            'impacts' => $this->impacts,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            title: (string) $payload['title'],
            description: isset($payload['description']) ? (string) $payload['description'] : null,
            orgUnitId: (int) $payload['org_unit_id'],
            categoryId: (int) $payload['risk_category_id'],
            objective: isset($payload['objective']) ? (string) $payload['objective'] : null,
            ownerId: (int) $payload['owner_id'],
            identifiedAt: CarbonImmutable::createFromFormat('Y-m-d', (string) $payload['identified_at'])->startOfDay(),
            causes: array_values(array_map('strval', (array) $payload['causes'])),
            impacts: array_values(array_map('strval', (array) $payload['impacts'])),
            sopCode: isset($payload['sop_code']) ? (string) $payload['sop_code'] : null,
            sopReference: isset($payload['sop_reference']) ? (string) $payload['sop_reference'] : null,
        );
    }
}
