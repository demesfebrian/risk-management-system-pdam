<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Risks\Models\Risk;
use LogicException;

// FR-LE-04: risiko yang diusulkan dari insiden langsung ditautkan. Hanya mengisi tautan yang masih kosong,
// sehingga isi laporan yang sudah diverifikasi tidak berubah.
class LinkIncidentRiskAction
{
    public function execute(Incident $incident, Risk $risk): Incident
    {
        if ($incident->risk_id !== null || in_array($incident->status, [IncidentStatus::Rejected, IncidentStatus::Closed], true)) {
            throw new LogicException("Insiden {$incident->code} tidak dapat ditautkan ke risiko baru.");
        }

        if ($risk->org_unit_id !== $incident->org_unit_id) {
            throw new LogicException('Risiko terkait harus berasal dari unit insiden yang sama.');
        }

        $incident->risk_id = $risk->id;
        $incident->save();

        return $incident;
    }
}
