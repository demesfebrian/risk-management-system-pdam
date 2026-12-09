<?php

declare(strict_types=1);

namespace App\Domain\Risks\Exceptions;

use RuntimeException;

// Pesan sudah diterjemahkan karena disimpan sebagai alasan kegagalan impor yang dilihat pengguna.
class RiskImportFailedException extends RuntimeException
{
}
