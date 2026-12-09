<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Support;

use Illuminate\Support\Number;

final class Rupiah
{
    public const string MAX = '9999999999999.99';

    // Diterima: 1500000, 1.500.000 (titik ribuan), 1500000,50 atau 1.500.000,50 (koma desimal), 1500000.50.
    public static function parse(string $value): ?string
    {
        $value = str_replace([' ', 'Rp', 'rp'], '', trim($value));

        if ($value === '') {
            return '0.00';
        }

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $value) === 1) {
            $value = str_replace('.', '', $value);
        }

        if (preg_match('/^\d+(\.\d{1,2})?$/', $value) !== 1) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');
        $whole = ltrim($whole, '0') ?: '0';

        if (strlen($whole) > 13) {
            return null;
        }

        return $whole.'.'.str_pad($fraction, 2, '0');
    }

    public static function format(?string $amount): string
    {
        return 'Rp '.Number::format((float) ($amount ?? 0), maxPrecision: 2, locale: 'id');
    }

    // Untuk isian form: tanpa desimal nol dan tanpa pemisah ribuan.
    public static function forInput(?string $amount): string
    {
        if ($amount === null || (float) $amount === 0.0) {
            return '';
        }

        return str_ends_with($amount, '.00') ? substr($amount, 0, -3) : $amount;
    }
}
