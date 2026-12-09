<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Models\Risk;
use InvalidArgumentException;

// Risk Owner menjadi approver data unitnya (FR-WF-01), sehingga harus Risk Owner aktif di unit tersebut atau induknya.
final class EnsureValidRiskOwner
{
    public static function check(int $ownerId, OrgUnit $unit): void
    {
        if (! Risk::ownerCandidatesFor($unit)->contains('id', $ownerId)) {
            throw new InvalidArgumentException('Risk owner harus Risk Owner aktif pada unit risiko atau unit induknya.');
        }
    }
}
