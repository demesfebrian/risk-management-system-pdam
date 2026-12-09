<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Support;

// Warna yang diatur pengguna (level risiko, warna utama) harus tetap terbaca, jadi teks dipilih otomatis.
final class ColorContrast
{
    public const string DARK = '#171717';

    public const string LIGHT = '#FFFFFF';

    // WCAG 1.4.11: komponen antarmuka perlu kontras minimal 3:1 terhadap latar putih.
    public const float MIN_AGAINST_WHITE = 3.0;

    public static function foregroundFor(string $hex): string
    {
        return self::luminance($hex) > 0.179 ? self::DARK : self::LIGHT;
    }

    public static function againstWhite(string $hex): float
    {
        return 1.05 / (self::luminance($hex) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(
            fn (string $part): float => hexdec($part) / 255,
            str_split(ltrim($hex, '#'), 2),
        );
        $linear = fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    }
}
