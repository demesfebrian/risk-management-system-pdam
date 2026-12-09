<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Exceptions\KriInUseException;
use App\Domain\Kri\Models\Kri;

// KRI yang sudah dipasang ke risiko cukup dinonaktifkan agar riwayat nilainya tetap utuh.
class DeleteKriAction
{
    public function execute(Kri $kri): void
    {
        if ($kri->riskKris()->exists()) {
            throw new KriInUseException();
        }

        $kri->delete();
    }
}
