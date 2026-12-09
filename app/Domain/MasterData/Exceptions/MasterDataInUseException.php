<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Exceptions;

use RuntimeException;

// Matriks dan periode yang sudah dipakai penilaian harus dipertahankan agar riwayat skor tetap utuh (FR-RR-08).
class MasterDataInUseException extends RuntimeException
{
}
