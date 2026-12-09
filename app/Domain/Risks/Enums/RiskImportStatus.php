<?php

declare(strict_types=1);

namespace App\Domain\Risks\Enums;

enum RiskImportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return __('risks.import.status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending, self::Processing => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }

    public function isFinished(): bool
    {
        return $this === self::Completed || $this === self::Failed;
    }
}
