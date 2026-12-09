<?php

declare(strict_types=1);

namespace Database\Seeders\Pdam;

use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use Illuminate\Database\Seeder;

// KRI default Perumda Air Minum (BRD 7.11). Ambang batas ditetapkan per risiko oleh tiap PDAM, sehingga
// pustaka hanya berisi definisi. KRI yang sudah ada (berdasarkan kode) tidak ditimpa.
class KriLibrarySeeder extends Seeder
{
    /** @var list<array{code: string, name: string, unit: string, frequency: KriFrequency, direction: KriDirection, source: string}> */
    private const array KRIS = [
        ['code' => 'NRW', 'name' => 'Tingkat kehilangan air (NRW)', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse, 'source' => 'Data produksi dan billing'],
        ['code' => 'KONT', 'name' => 'Kontinuitas pengaliran', 'unit' => 'jam/hari', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::LowerWorse, 'source' => 'Laporan distribusi, SCADA'],
        ['code' => 'KUAL', 'name' => 'Sampel kualitas air memenuhi baku mutu', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::LowerWorse, 'source' => 'Laboratorium'],
        ['code' => 'TEKN', 'name' => 'Tekanan air di titik kritis', 'unit' => 'bar', 'frequency' => KriFrequency::Daily, 'direction' => KriDirection::LowerWorse, 'source' => 'SCADA / pengukuran lapangan'],
        ['code' => 'MTTR', 'name' => 'Waktu rata-rata perbaikan kebocoran', 'unit' => 'jam', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse, 'source' => 'Sistem pengaduan / work order'],
        ['code' => 'SLA', 'name' => 'Pengaduan selesai sesuai SLA', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::LowerWorse, 'source' => 'Sistem pengaduan'],
        ['code' => 'TAGIH', 'name' => 'Efektivitas penagihan rekening air', 'unit' => '%', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::LowerWorse, 'source' => 'Sistem billing'],
        ['code' => 'ENERGI', 'name' => 'Biaya energi per m³ air terproduksi', 'unit' => 'Rp/m³', 'frequency' => KriFrequency::Monthly, 'direction' => KriDirection::HigherWorse, 'source' => 'Data keuangan dan produksi'],
        ['code' => 'CAKUP', 'name' => 'Cakupan pelayanan', 'unit' => '%', 'frequency' => KriFrequency::Annual, 'direction' => KriDirection::LowerWorse, 'source' => 'Data pelanggan dan penduduk'],
    ];

    public function run(): void
    {
        foreach (self::KRIS as $kri) {
            Kri::firstOrCreate(['code' => $kri['code']], [
                'name' => $kri['name'],
                'unit' => $kri['unit'],
                'frequency' => $kri['frequency'],
                'direction' => $kri['direction'],
                'source' => $kri['source'],
                'is_active' => true,
            ]);
        }
    }
}
