<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

final readonly class RiskImportResult
{
    /**
     * @param  list<array{row: int, data: RiskData, assessment: ?RiskImportAssessment}>  $rows
     * @param  list<RiskImportError>  $errors
     */
    public function __construct(
        public array $rows,
        public array $errors,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
