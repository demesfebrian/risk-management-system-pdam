<?php

declare(strict_types=1);

namespace App\Domain\Audit\Enums;

enum AuditEvent: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';

    public function label(): string
    {
        return __('audit.events.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Created => 'success',
            self::Updated => 'info',
            self::Deleted => 'danger',
        };
    }
}
