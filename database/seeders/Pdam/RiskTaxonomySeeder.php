<?php

declare(strict_types=1);

namespace Database\Seeders\Pdam;

use App\Domain\MasterData\Models\RiskCategory;
use Illuminate\Database\Seeder;

// Taksonomi risiko default Perumda Air Minum (BRD 7.11). Appetite dan tolerance sengaja
// dikosongkan; tiap PDAM menetapkannya sendiri. Kategori yang sudah ada (berdasarkan kode)
// tidak ditimpa agar perubahan Risk Admin tetap aman saat seeder dijalankan ulang.
class RiskTaxonomySeeder extends Seeder
{
    /** @var array<string, array{name: string, children: list<string>}> */
    private const array TAXONOMY = [
        'AB' => [
            'name' => 'Air baku dan produksi',
            'children' => [
                'Penurunan debit air baku',
                'Gangguan IPA',
                'Kualitas air olahan tidak memenuhi baku mutu',
            ],
        ],
        'DS' => [
            'name' => 'Distribusi',
            'children' => [
                'Kebocoran dan pipa pecah',
                'Tekanan rendah',
                'Kehilangan air (NRW) tinggi',
            ],
        ],
        'PL' => [
            'name' => 'Pelayanan pelanggan',
            'children' => [
                'Gangguan kontinuitas 24 jam',
                'Pengaduan tidak tertangani',
                'Kesalahan baca meter',
            ],
        ],
        'KU' => [
            'name' => 'Keuangan',
            'children' => [
                'Tunggakan rekening air',
                'Tarif belum full cost recovery',
                'Kenaikan biaya listrik dan bahan kimia',
            ],
        ],
        'AS' => [
            'name' => 'Aset dan infrastruktur',
            'children' => [
                'Pipa dan meter air berumur',
                'Kerusakan pompa dan genset',
            ],
        ],
        'KH' => [
            'name' => 'Kepatuhan dan hukum',
            'children' => [
                'Pelanggaran baku mutu air minum',
                'Izin pengambilan air baku',
                'Sengketa lahan',
            ],
        ],
        'LB' => [
            'name' => 'Lingkungan dan bencana',
            'children' => [
                'Kekeringan',
                'Banjir',
                'Pencemaran sumber air baku',
                'Gempa',
            ],
        ],
        'TI' => [
            'name' => 'Teknologi informasi',
            'children' => [
                'Gangguan sistem billing',
                'Kebocoran data pelanggan',
            ],
        ],
        'SD' => [
            'name' => 'SDM',
            'children' => [
                'Kekurangan tenaga teknis bersertifikat',
                'Kecelakaan kerja',
            ],
        ],
        'SR' => [
            'name' => 'Strategis dan reputasi',
            'children' => [
                'Perubahan kebijakan pemerintah daerah',
                'Keluhan pelanggan viral di media sosial',
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::TAXONOMY as $code => $category) {
            $parent = RiskCategory::firstOrCreate(['code' => $code], ['name' => $category['name']]);

            foreach ($category['children'] as $index => $name) {
                RiskCategory::firstOrCreate(
                    ['code' => sprintf('%s.%02d', $code, $index + 1)],
                    ['name' => $name, 'parent_id' => $parent->id],
                );
            }
        }
    }
}
