<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

// Matriks 5x5 sesuai Buku Pedoman MR v8 (Tabel 13 sampai 16 dan Tabel 63) yang mengikuti Template 03 BPKP.
// Batas persentase dan rupiah berstatus usulan sampai ditetapkan Direktur; semuanya disimpan sebagai
// data matriks sehingga dapat diubah di Data Master tanpa mengubah kode.
final class BpkpRiskMatrixTemplate
{
    public const string NAME = 'Matriks BPKP 5x5';

    /** Baris kemungkinan 1..5, kolom dampak 1..5. */
    public const array CELLS = [
        1 => [1, 3, 5, 8, 20],
        2 => [2, 7, 11, 13, 21],
        3 => [4, 10, 14, 17, 22],
        4 => [6, 12, 16, 19, 24],
        5 => [9, 15, 18, 23, 25],
    ];

    /** @var array<int, array{label: string, description: string}> */
    public const array LIKELIHOOD = [
        1 => ['label' => 'Sangat Jarang', 'description' => 'Hanya terjadi pada kondisi khusus. Frekuensi: kurang dari 1 kali dalam 5 tahun. Persentase: di bawah 5%.'],
        2 => ['label' => 'Jarang', 'description' => 'Dapat terjadi pada beberapa keadaan. Frekuensi: 1 kali dalam 2 sampai 5 tahun. Persentase: 5% sampai di bawah 10%.'],
        3 => ['label' => 'Cukup Sering', 'description' => 'Cenderung terjadi pada berbagai keadaan. Frekuensi: 1 sampai 2 kali setahun. Persentase: 10% sampai di bawah 20%.'],
        4 => ['label' => 'Sering', 'description' => 'Terjadi pada sebagian besar keadaan. Frekuensi: 3 sampai 11 kali setahun. Persentase: 20% sampai 50%.'],
        5 => ['label' => 'Sangat Sering', 'description' => 'Sangat mudah terjadi. Frekuensi: 12 kali setahun atau lebih. Persentase: di atas 50%.'],
    ];

    /** @var array<int, array{label: string, description: string, financial_criteria: string}> */
    public const array IMPACT = [
        1 => [
            'label' => 'Tidak Signifikan',
            'description' => 'Gangguan kecil pada tujuan operasi. Layanan: di bawah 6 jam, setempat. Mutu air dan keselamatan: penyimpangan kecil, segera pulih; tidak ada cedera. Reputasi dan hukum: keluhan perorangan; teguran lisan.',
            'financial_criteria' => 'Di bawah Rp10 juta',
        ],
        2 => [
            'label' => 'Minor',
            'description' => 'Proses kerja unit tertentu terganggu. Layanan: 6 sampai 12 jam, atau di bawah 1% pelanggan. Mutu air dan keselamatan: parameter nonkesehatan menyimpang; cedera ringan. Reputasi dan hukum: keluhan berulang; teguran tertulis.',
            'financial_criteria' => 'Rp10 juta sampai Rp50 juta',
        ],
        3 => [
            'label' => 'Moderat',
            'description' => 'Proses kerja perlu diperbaiki. Layanan: di atas 12 sampai 24 jam, atau 1% sampai 5% pelanggan. Mutu air dan keselamatan: penyimpangan lebih dari 1 hari; cedera perlu perawatan. Reputasi dan hukum: pemberitaan lokal; sanksi administratif.',
            'financial_criteria' => 'Di atas Rp50 juta sampai Rp250 juta',
        ],
        4 => [
            'label' => 'Signifikan',
            'description' => 'Strategi atau investasi perlu diubah. Layanan: di atas 1 sampai 3 hari, atau di atas 5% sampai 20% pelanggan. Mutu air dan keselamatan: parameter kesehatan tidak memenuhi syarat; cedera berat. Reputasi dan hukum: perhatian DPRD atau Pemerintah Kabupaten; gugatan atau denda.',
            'financial_criteria' => 'Di atas Rp250 juta sampai Rp1 miliar',
        ],
        5 => [
            'label' => 'Sangat Signifikan',
            'description' => 'Beberapa tujuan strategis gagal; pemilik perlu turun tangan. Layanan: lebih dari 3 hari, atau di atas 20% pelanggan. Mutu air dan keselamatan: membahayakan kesehatan masyarakat; korban jiwa. Reputasi dan hukum: pemberitaan nasional; pidana atau pencabutan izin.',
            'financial_criteria' => 'Di atas Rp1 miliar',
        ],
    ];

    /** @var list<array{name: string, min_score: int, max_score: int, color: string}> */
    public const array LEVELS = [
        ['name' => 'Sangat Rendah', 'min_score' => 1, 'max_score' => 5, 'color' => '#5B9BD5'],
        ['name' => 'Rendah', 'min_score' => 6, 'max_score' => 11, 'color' => '#70AD47'],
        ['name' => 'Sedang', 'min_score' => 12, 'max_score' => 15, 'color' => '#FFE14D'],
        ['name' => 'Tinggi', 'min_score' => 16, 'max_score' => 19, 'color' => '#F4A340'],
        ['name' => 'Sangat Tinggi', 'min_score' => 20, 'max_score' => 25, 'color' => '#E05A4F'],
    ];

    /** @var array<string, list<string>> Ukuran dampak 1..5 per kode kategori (Tabel 63). */
    public const array CATEGORY_CRITERIA = [
        'STR' => ['Capaian sasaran strategis kurang sampai 2% dari target', 'Kurang di atas 2% sampai 5%', 'Kurang di atas 5% sampai 10%', 'Kurang di atas 10% sampai 20%', 'Kurang di atas 20%'],
        'KBJ' => ['Satu kegiatan perlu disesuaikan', 'Kegiatan satu divisi perlu disesuaikan', 'Kegiatan beberapa divisi perlu disesuaikan', 'Program RKAP perlu diubah', 'Rencana Bisnis perlu diubah'],
        'KPT' => ['Teguran lisan', 'Teguran tertulis', 'Sanksi administratif', 'Denda atau pembatasan kegiatan', 'Pencabutan izin atau pidana'],
        'HKM' => ['Keberatan selesai secara internal', 'Somasi', 'Sengketa selesai lewat perundingan atau mediasi', 'Gugatan di pengadilan', 'Putusan yang mengganggu kelangsungan usaha'],
        'FRD' => ['Percobaan digagalkan, tanpa kerugian', 'Kerugian sampai Rp10 juta', 'Kerugian di atas Rp10 juta sampai Rp50 juta', 'Kerugian di atas Rp50 juta sampai Rp250 juta', 'Kerugian di atas Rp250 juta, atau melibatkan pimpinan'],
        'REP' => ['Keluhan perorangan', 'Keluhan berulang di satu wilayah', 'Pemberitaan lokal', 'Perhatian DPRD atau Pemerintah Kabupaten', 'Pemberitaan nasional'],
        'OPR' => ['Gangguan di bawah 6 jam, setempat', '6 sampai 12 jam, atau di bawah 1% pelanggan', 'Di atas 12 sampai 24 jam, atau 1% sampai 5% pelanggan', 'Di atas 1 sampai 3 hari, atau di atas 5% sampai 20% pelanggan', 'Lebih dari 3 hari, atau di atas 20% pelanggan'],
        'KEU' => ['Di bawah Rp10 juta', 'Rp10 juta sampai Rp50 juta', 'Di atas Rp50 juta sampai Rp250 juta', 'Di atas Rp250 juta sampai Rp1 miliar', 'Di atas Rp1 miliar'],
        'SDM' => ['Satu tugas tertunda', 'Pekerjaan satu unit terganggu', 'Target unit tidak tercapai', 'Satu layanan utama terganggu', 'Beberapa layanan utama terhenti'],
        'K3' => ['Tanpa cedera', 'Cedera ringan, cukup pertolongan pertama', 'Cedera yang perlu perawatan medis', 'Cedera berat atau cacat', 'Kematian'],
        'AST' => ['Nilai hilang di bawah Rp10 juta', 'Rp10 juta sampai Rp50 juta', 'Di atas Rp50 juta sampai Rp250 juta', 'Di atas Rp250 juta sampai Rp1 miliar', 'Di atas Rp1 miliar'],
        'KIN' => ['Capaian unit kurang sampai 5% dari target', 'Kurang di atas 5% sampai 10%', 'Kurang di atas 10% sampai 20%', 'Kurang di atas 20% sampai 30%', 'Kurang di atas 30%'],
    ];
}
