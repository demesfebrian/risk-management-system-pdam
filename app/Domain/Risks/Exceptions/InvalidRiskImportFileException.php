<?php

declare(strict_types=1);

namespace App\Domain\Risks\Exceptions;

use RuntimeException;

// Pesan sudah diterjemahkan karena langsung ditampilkan ke pengguna.
class InvalidRiskImportFileException extends RuntimeException
{
}
