<?php

declare(strict_types=1);

namespace App\Domain\Kri\Exceptions;

use RuntimeException;

// Pesan sudah diterjemahkan karena langsung ditampilkan ke pengguna.
class InvalidKriImportFileException extends RuntimeException
{
}
