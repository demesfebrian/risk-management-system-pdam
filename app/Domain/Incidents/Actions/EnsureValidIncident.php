<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Models\Incident;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Models\User;
use InvalidArgumentException;

// Penjaga terakhir aturan yang juga divalidasi di form, karena Action bisa dipanggil dari tempat lain.
final class EnsureValidIncident
{
    public static function check(IncidentData $data, User $reporter): void
    {
        if ($data->discoveredAt->lessThan($data->occurredAt)) {
            throw new InvalidArgumentException('Tanggal ditemukan tidak boleh sebelum tanggal kejadian.');
        }

        // Dibandingkan sebagai tanggal: tengah malam UTC jatuh sesudah tengah malam WIB, sehingga tanggal hari ini akan ikut tertolak.
        if ($data->discoveredAt->toDateString() > Incident::today()->toDateString()) {
            throw new InvalidArgumentException('Tanggal ditemukan tidak boleh di masa depan.');
        }

        foreach ([$data->potentialLoss, $data->actualLoss, $data->recoveryAmount] as $amount) {
            if (IncidentData::cents($amount) < 0) {
                throw new InvalidArgumentException('Nilai kerugian tidak boleh negatif.');
            }
        }

        if (IncidentData::cents($data->recoveryAmount) > IncidentData::cents($data->actualLoss)) {
            throw new InvalidArgumentException('Pemulihan tidak boleh melebihi kerugian aktual.');
        }

        $unit = OrgUnit::findOrFail($data->orgUnitId);

        // BR-06: pelapor tidak memverifikasi laporannya sendiri.
        if (! Incident::verifierCandidatesFor($unit, $reporter)->contains('id', $data->verifierId)) {
            throw new InvalidArgumentException('Verifikator harus Risk Owner unit insiden selain pelapor.');
        }

        if ($data->riskId !== null && ! Incident::linkableRisksFor($unit->id)->contains('id', $data->riskId)) {
            throw new InvalidArgumentException('Risiko terkait harus berasal dari register unit yang sama.');
        }
    }
}
