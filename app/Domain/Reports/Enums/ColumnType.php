<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

// Menentukan format tampilan di PDF dan tipe sel di Excel, agar angka tetap dapat dihitung di spreadsheet.
enum ColumnType: string
{
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Money = 'money';
    case Date = 'date';

    public function isNumeric(): bool
    {
        return $this === self::Integer || $this === self::Decimal || $this === self::Money;
    }
}
