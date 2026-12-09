<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Incidents\Support\Rupiah;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Enums\ColumnType;
use Carbon\CarbonInterface;
use Illuminate\Support\Number;

// Teks tampilan sel untuk PDF; Excel menulis nilai mentahnya agar tetap dapat dihitung.
final class ReportValue
{
    public static function text(string|int|null|CarbonInterface|ReportCell $value, ColumnType $type): string
    {
        if ($value instanceof ReportCell) {
            $value = $value->value;
        }

        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('d/m/Y');
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        return match ($type) {
            ColumnType::Money => Rupiah::format((string) $value),
            ColumnType::Decimal => KriNumber::format((string) $value),
            ColumnType::Integer => (string) Number::format((int) $value, locale: 'id'),
            default => (string) $value,
        };
    }
}
