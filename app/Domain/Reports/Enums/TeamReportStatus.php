<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

enum TeamReportStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return __('team-reports.status.'.$this->value);
    }

    public function badge(): string
    {
        return $this === self::Draft ? 'neutral' : 'success';
    }
}
