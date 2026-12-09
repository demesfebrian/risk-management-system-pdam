<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use Illuminate\Support\Facades\DB;
use LogicException;

// INS-KODEUNIT-TAHUN-URUT, mis. INS-DST-2027-001, dibedakan dari kode risiko dengan awalan INS.
class GenerateIncidentCodeAction
{
    public function execute(OrgUnit $unit, int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Kode insiden harus dibuat di dalam transaksi yang sama dengan penyimpanan insidennya.');
        }

        // Baris penghitung dikunci agar dua pelapor yang menyimpan bersamaan tidak mendapat nomor yang sama.
        $current = DB::table('incident_code_sequences')
            ->where('org_unit_id', $unit->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');

        $next = ((int) $current) + 1;

        if ($current === null) {
            DB::table('incident_code_sequences')->insert(['org_unit_id' => $unit->id, 'year' => $year, 'last_number' => $next]);
        } else {
            DB::table('incident_code_sequences')->where('org_unit_id', $unit->id)->where('year', $year)->update(['last_number' => $next]);
        }

        return sprintf('INS-%s-%d-%03d', $unit->code, $year, $next);
    }
}
