<?php

declare(strict_types=1);

namespace App\Domain\Kri\Data;

final readonly class KriImportResult
{
    /**
     * @param  list<KriImportRow>  $rows
     * @param  list<KriImportError>  $errors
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
