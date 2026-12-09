<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use Illuminate\Support\Facades\DB;
use LogicException;

// FR-RR-01: KODEUNIT-TAHUN-URUT, mis. DST-2027-001.
class GenerateRiskCodeAction
{
    public function execute(OrgUnit $unit, int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Kode risiko harus dibuat di dalam transaksi yang sama dengan penyimpanan risikonya.');
        }

        // Baris penghitung dikunci agar dua pengguna yang menyimpan bersamaan tidak mendapat nomor yang sama.
        $current = DB::table('risk_code_sequences')
            ->where('org_unit_id', $unit->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');

        $next = ((int) $current) + 1;

        if ($current === null) {
            DB::table('risk_code_sequences')->insert(['org_unit_id' => $unit->id, 'year' => $year, 'last_number' => $next]);
        } else {
            DB::table('risk_code_sequences')->where('org_unit_id', $unit->id)->where('year', $year)->update(['last_number' => $next]);
        }

        return sprintf('%s-%d-%03d', $unit->code, $year, $next);
    }
}
