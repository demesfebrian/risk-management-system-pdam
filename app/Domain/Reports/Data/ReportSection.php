<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use Carbon\CarbonInterface;

final readonly class ReportSection
{
    /**
     * @param  list<ReportColumn>  $columns
     * @param  list<list<string|int|null|CarbonInterface|ReportCell>>  $rows
     * @param  ?list<string|int|null|CarbonInterface|ReportCell>  $footer
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public ?array $footer = null,
        public ?string $note = null,
    ) {
    }
}
