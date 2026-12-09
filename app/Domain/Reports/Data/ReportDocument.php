<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Reports\Enums\ReportType;

final readonly class ReportDocument
{
    /**
     * @param  list<array{label: string, value: string}>  $meta
     * @param  list<ReportSection>  $sections
     */
    public function __construct(
        public ReportType $type,
        public string $title,
        public array $meta,
        public array $sections,
    ) {
    }
}
