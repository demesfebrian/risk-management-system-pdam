<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Data\KriData;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use LogicException;

class UpdateKriAction
{
    public function execute(Kri $kri, KriData $data): Kri
    {
        // Arah menentukan arti ambang yang sudah disetujui, jadi tidak boleh berubah setelah KRI dipakai.
        if ($data->direction !== $kri->direction && RiskKri::query()->where('kri_id', $kri->id)->exists()) {
            throw new LogicException('Arah KRI yang sudah dipakai risiko tidak dapat diubah.');
        }

        $kri->fill($data->toAttributes())->save();

        return $kri;
    }
}
