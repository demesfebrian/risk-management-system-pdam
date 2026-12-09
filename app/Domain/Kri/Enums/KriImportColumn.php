<?php

declare(strict_types=1);

namespace App\Domain\Kri\Enums;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Urutan case = urutan kolom pada template impor nilai KRI (FR-KRI-03).
enum KriImportColumn: string
{
    case RiskCode = 'risk_code';
    case KriCode = 'kri_code';
    case PeriodDate = 'period_date';
    case Value = 'value';
    case Note = 'note';

    public function label(): string
    {
        return __('kri.import.columns.'.$this->value);
    }

    public function letter(): string
    {
        return Coordinate::stringFromColumnIndex(array_search($this, self::cases(), true) + 1);
    }

    public function isRequired(): bool
    {
        return $this !== self::Note;
    }

    public static function last(): self
    {
        $cases = self::cases();

        return $cases[array_key_last($cases)];
    }
}
