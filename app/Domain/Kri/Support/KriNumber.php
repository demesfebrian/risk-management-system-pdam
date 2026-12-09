<?php

declare(strict_types=1);

namespace App\Domain\Kri\Support;

use Illuminate\Support\Number;

// Nilai disimpan dengan 4 desimal; nol di belakang koma tidak ditampilkan.
final class KriNumber
{
    public static function format(?string $value): string
    {
        if ($value === null) {
            return '–';
        }

        return (string) Number::format((float) $value, maxPrecision: 4, locale: app()->getLocale());
    }

    // Untuk isian form: titik sebagai pemisah desimal, tanpa nol berlebih.
    public static function forInput(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
