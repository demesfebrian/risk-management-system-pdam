<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Data\KriData;
use App\Domain\Kri\Models\Kri;

class CreateKriAction
{
    public function execute(KriData $data): Kri
    {
        $kri = new Kri($data->toAttributes());
        $kri->save();

        return $kri;
    }
}
