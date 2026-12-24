<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

// Kategori dan Area Proses menurut Buku Pedoman MR v8 (Tabel 64 dan 65; kategori mengikuti Template 03 BPKP).
// Kode, selera 11, dan toleransi berstatus usulan sampai ditetapkan Direktur; semuanya dapat diubah di Data Master.
final class BpkpTaxonomyTemplate
{
    public const int APPETITE = 11;

    /** Kategori yang tidak boleh memakai respons Terima (Tabel 64). */
    public const array NO_ACCEPTANCE = ['KPT', 'HKM', 'FRD', 'K3'];

    /** @var list<array{code: string, name: string, description: string, tolerance: string}> */
    public const array CATEGORIES = [
        ['code' => 'STR', 'name' => 'Strategis', 'description' => 'Rencana strategis dan bisnis yang memengaruhi keberlangsungan Perusahaan, termasuk perubahan struktur organisasi', 'tolerance' => 'Capaian sasaran strategis paling rendah 90% dari target tahunan'],
        ['code' => 'KBJ', 'name' => 'Kebijakan', 'description' => 'Penetapan kebijakan internal atau eksternal yang berdampak langsung pada Perusahaan', 'tolerance' => 'Dampak kebijakan baru dikaji paling lambat 30 hari sejak terbit'],
        ['code' => 'KPT', 'name' => 'Kepatuhan', 'description' => 'Peraturan perundang-undangan atau ketentuan lain tidak dipatuhi', 'tolerance' => 'Nol pelanggaran yang berakibat sanksi; nol laporan wajib yang terlambat'],
        ['code' => 'HKM', 'name' => 'Legal/Hukum', 'description' => 'Tuntutan hukum kepada Perusahaan', 'tolerance' => 'Nol gugatan akibat kelalaian Perusahaan'],
        ['code' => 'FRD', 'name' => 'Fraud/Korupsi', 'description' => 'Kecurangan yang disengaja pihak internal dan merugikan keuangan Perusahaan', 'tolerance' => 'Nol kejadian; setiap dugaan ditindaklanjuti'],
        ['code' => 'REP', 'name' => 'Reputasi', 'description' => 'Kepercayaan pemangku kepentingan menurun karena persepsi atau pemberitaan negatif', 'tolerance' => 'Paling sedikit 95% pengaduan selesai sesuai batas waktu'],
        ['code' => 'OPR', 'name' => 'Operasional', 'description' => 'Proses internal, manusia, atau sistem gagal, atau ada kejadian dari luar', 'tolerance' => 'NRW paling tinggi 2 poin persen di atas target RKAP; gangguan aliran paling lama 24 jam per kejadian; nol sampel yang melanggar parameter kesehatan'],
        ['code' => 'KEU', 'name' => 'Keuangan', 'description' => 'Perencanaan, pertanggungjawaban, atau pelaporan keuangan menyimpang dari ketentuan', 'tolerance' => 'Pendapatan paling rendah 95% dari anggaran; biaya paling tinggi 105% dari anggaran'],
        ['code' => 'SDM', 'name' => 'SDM', 'description' => 'Kesalahan pegawai atau kecakapan tidak memadai', 'tolerance' => 'Paling sedikit 90% pelatihan wajib terlaksana'],
        ['code' => 'K3', 'name' => 'Keselamatan Kerja', 'description' => 'Kesehatan, keselamatan pegawai, dan keamanan lingkungan hidup', 'tolerance' => 'Nol kecelakaan berat; seluruh kejadian hampir celaka dicatat'],
        ['code' => 'AST', 'name' => 'Aset', 'description' => 'Kehilangan nilai aset berwujud dan tidak berwujud', 'tolerance' => 'Selisih persediaan paling tinggi 1% dari nilai persediaan'],
        ['code' => 'KIN', 'name' => 'Kinerja', 'description' => 'Sasaran unit tidak tercapai secara efektif, efisien, dan ekonomis', 'tolerance' => 'Capaian target unit paling rendah 90%'],
    ];

    /** @var list<array{name: string, scope: string}> */
    public const array PROCESS_AREAS = [
        ['name' => 'Air baku dan produksi', 'scope' => 'Sumber air, pengolahan, bahan kimia, mutu air di instalasi'],
        ['name' => 'Distribusi', 'scope' => 'Jaringan pipa, tekanan, kebocoran, kehilangan air'],
        ['name' => 'Pelayanan pelanggan', 'scope' => 'Sambungan baru, pembacaan meter, penagihan, pengaduan'],
        ['name' => 'Keuangan dan anggaran', 'scope' => 'Kas, akuntansi, pajak, anggaran'],
        ['name' => 'Pengadaan dan gudang', 'scope' => 'Pemilihan penyedia, kontrak, persediaan'],
        ['name' => 'SDM dan administrasi', 'scope' => 'Kepegawaian, gaji, surat, arsip, kendaraan'],
        ['name' => 'Teknologi informasi', 'scope' => 'Aplikasi, jaringan komputer, keamanan data'],
        ['name' => 'Perencanaan dan investasi', 'scope' => 'Perencanaan teknik, pembangunan, pengawasan pekerjaan, kerja sama'],
        ['name' => 'AMDK', 'scope' => 'Produksi, mutu, dan penjualan air minum dalam kemasan'],
    ];
}
