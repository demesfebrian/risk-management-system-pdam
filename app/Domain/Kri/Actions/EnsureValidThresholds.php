<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Enums\KriDirection;
use InvalidArgumentException;

// Penjaga terakhir FR-KRI-02 di luar validasi UI.
final class EnsureValidThresholds
{
    public static function check(KriDirection $direction, ?string $yellow, ?string $red): void
    {
        if (($yellow === null) !== ($red === null)) {
            throw new InvalidArgumentException('Batas Kuning dan Merah diisi keduanya atau dikosongkan keduanya.');
        }

        if ($yellow === null || $red === null) {
            return;
        }

        $valid = $direction === KriDirection::HigherWorse
            ? (float) $red > (float) $yellow
            : (float) $red < (float) $yellow;

        if (! $valid) {
            throw new InvalidArgumentException('Batas Merah harus lebih buruk dari batas Kuning sesuai arah KRI.');
        }
    }
}
