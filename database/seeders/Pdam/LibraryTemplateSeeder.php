<?php

declare(strict_types=1);

namespace Database\Seeders\Pdam;

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\MasterData\Models\ControlTemplate;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskTemplate;
use Illuminate\Database\Seeder;

// Contoh generik pustaka risiko dan kontrol PDAM (FR-MD-06). Templat yang sudah ada (berdasarkan kode) tidak ditimpa.
class LibraryTemplateSeeder extends Seeder
{
    /** Kode kategori lama pada contoh templat => kode kategori BPKP. */
    private const array CATEGORY_MAP = ['AB' => 'OPR', 'DS' => 'OPR', 'PL' => 'OPR', 'KU' => 'KEU', 'AS' => 'AST', 'KH' => 'KPT', 'LB' => 'OPR', 'TI' => 'OPR'];

    /** @var list<array{code: string, category: string, title: string, causes: list<string>, impacts: list<string>}> */
    private const array RISKS = [
        ['code' => 'RT-AB-01', 'category' => 'AB', 'title' => 'Debit air baku menurun', 'causes' => ['Musim kemarau panjang', 'Sedimentasi pada intake'], 'impacts' => ['Produksi air turun', 'Pelayanan pelanggan terganggu']],
        ['code' => 'RT-AB-02', 'category' => 'AB', 'title' => 'Gangguan instalasi pengolahan air', 'causes' => ['Kerusakan peralatan IPA', 'Kekurangan bahan kimia'], 'impacts' => ['Produksi terhenti', 'Kualitas air menurun']],
        ['code' => 'RT-DS-01', 'category' => 'DS', 'title' => 'Kehilangan air (NRW) tinggi', 'causes' => ['Kebocoran pipa distribusi', 'Meter pelanggan tidak akurat'], 'impacts' => ['Pendapatan air berkurang', 'Biaya produksi meningkat']],
        ['code' => 'RT-DS-02', 'category' => 'DS', 'title' => 'Tekanan air tidak memenuhi standar', 'causes' => ['Pipa berukuran kurang', 'Pompa distribusi tidak optimal'], 'impacts' => ['Pelanggan tidak terlayani merata', 'Keluhan pelanggan meningkat']],
        ['code' => 'RT-PL-01', 'category' => 'PL', 'title' => 'Keluhan pelanggan tidak tertangani tepat waktu', 'causes' => ['Pencatatan keluhan tidak terpusat', 'Petugas lapangan terbatas'], 'impacts' => ['Kepuasan pelanggan menurun', 'Citra perusahaan menurun']],
        ['code' => 'RT-KU-01', 'category' => 'KU', 'title' => 'Efektivitas penagihan rendah', 'causes' => ['Tunggakan pelanggan tidak ditindaklanjuti', 'Data pelanggan tidak mutakhir'], 'impacts' => ['Arus kas terganggu', 'Piutang usaha meningkat']],
        ['code' => 'RT-AS-01', 'category' => 'AS', 'title' => 'Aset kritis tidak terpelihara', 'causes' => ['Jadwal pemeliharaan tidak dijalankan', 'Anggaran pemeliharaan terbatas'], 'impacts' => ['Umur aset berkurang', 'Gangguan layanan']],
        ['code' => 'RT-KH-01', 'category' => 'KH', 'title' => 'Kualitas air tidak memenuhi baku mutu', 'causes' => ['Pengujian kualitas tidak berkala', 'Pencemaran pada jaringan'], 'impacts' => ['Sanksi regulator', 'Risiko kesehatan pelanggan']],
        ['code' => 'RT-LB-01', 'category' => 'LB', 'title' => 'Banjir atau bencana pada instalasi', 'causes' => ['Lokasi instalasi rawan bencana', 'Mitigasi bencana belum memadai'], 'impacts' => ['Kerusakan instalasi', 'Layanan terhenti']],
        ['code' => 'RT-TI-01', 'category' => 'TI', 'title' => 'Gangguan sistem informasi pelanggan', 'causes' => ['Perangkat server tidak andal', 'Cadangan data tidak diuji'], 'impacts' => ['Penagihan tertunda', 'Data pelanggan hilang']],
    ];

    /** @var list<array{code: string, name: string, type: ControlType, description: string}> */
    private const array CONTROLS = [
        ['code' => 'CT-01', 'name' => 'Pemeliharaan preventif pompa dan genset', 'type' => ControlType::Preventive, 'description' => 'Servis terjadwal sesuai jam operasi.'],
        ['code' => 'CT-02', 'name' => 'Pemantauan kualitas air berkala', 'type' => ControlType::Detective, 'description' => 'Pengujian sampel pada titik produksi dan distribusi.'],
        ['code' => 'CT-03', 'name' => 'Survei dan deteksi kebocoran rutin', 'type' => ControlType::Detective, 'description' => 'Pemeriksaan zona distribusi secara berkala.'],
        ['code' => 'CT-04', 'name' => 'Penanganan keluhan sesuai batas waktu layanan', 'type' => ControlType::Corrective, 'description' => 'Keluhan dicatat, ditugaskan, dan dipantau sampai selesai.'],
        ['code' => 'CT-05', 'name' => 'Rekonsiliasi tagihan dan penerimaan', 'type' => ControlType::Detective, 'description' => 'Pencocokan tagihan dengan setoran secara berkala.'],
        ['code' => 'CT-06', 'name' => 'Pencadangan dan uji pemulihan data', 'type' => ControlType::Corrective, 'description' => 'Backup terjadwal dan simulasi pemulihan.'],
        ['code' => 'CT-07', 'name' => 'Pemisahan tugas dan persetujuan berjenjang', 'type' => ControlType::Preventive, 'description' => 'Pembuat dan pemberi persetujuan dipegang orang berbeda.'],
        ['code' => 'CT-08', 'name' => 'Prosedur tanggap darurat', 'type' => ControlType::Corrective, 'description' => 'Rencana pemulihan layanan saat bencana atau gangguan besar.'],
    ];

    public function run(): void
    {
        foreach (self::RISKS as $risk) {
            RiskTemplate::query()->firstOrCreate(['code' => $risk['code']], [
                'title' => $risk['title'],
                'risk_category_id' => RiskCategory::query()->where('code', self::CATEGORY_MAP[$risk['category']])->value('id'),
                'causes' => $risk['causes'],
                'impacts' => $risk['impacts'],
            ]);
        }

        foreach (self::CONTROLS as $control) {
            ControlTemplate::query()->firstOrCreate(['code' => $control['code']], [
                'name' => $control['name'],
                'type' => $control['type'],
                'description' => $control['description'],
            ]);
        }
    }
}
