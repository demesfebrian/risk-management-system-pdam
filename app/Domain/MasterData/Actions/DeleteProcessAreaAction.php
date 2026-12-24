<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Exceptions\ProcessAreaInUseException;
use App\Domain\MasterData\Models\ProcessArea;

// Area yang sudah dipakai risiko cukup dinonaktifkan agar riwayat risiko tetap utuh.
class DeleteProcessAreaAction
{
    public function execute(ProcessArea $area): void
    {
        if ($area->risks()->exists()) {
            throw new ProcessAreaInUseException();
        }

        $area->delete();
    }
}
