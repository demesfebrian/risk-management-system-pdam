<?php

declare(strict_types=1);

return [
    'scope_note' => 'Hanya data yang sudah disetujui. Data dibatasi sesuai unit kerja Anda.',
    'empty_period' => 'Belum ada penilaian yang disetujui pada periode ini.',
    'no_access' => 'Anda tidak memiliki akses ke data dashboard.',
    'reset' => 'Atur ulang',
    'show_table' => 'Tampilkan sebagai tabel',

    'filters' => [
        'period' => 'Periode',
        'unit' => 'Unit kerja',
        'category' => 'Kategori',
        'process_area' => 'Area proses',
        'all_process_areas' => 'Semua area proses',
        'all_units' => 'Semua unit',
        'all_categories' => 'Semua kategori',
        'no_period' => 'Belum ada periode',
    ],

    'tiles' => [
        'assessed' => 'Risiko dinilai',
        'above_appetite' => 'Di atas risk appetite',
        'above_appetite_note' => 'Berdasarkan skor residual',
        'overdue' => 'Mitigasi terlambat',
        'overdue_note' => 'Melewati target, belum selesai',
        'red_kri' => 'KRI merah',
        'red_kri_note' => 'Nilai terakhir melewati ambang merah',
        'net_loss' => 'Kerugian bersih',
        'net_loss_note' => '12 bulan terakhir',
    ],

    'heat_map' => [
        'title' => 'Peta risiko',
        'inherent' => 'Inheren',
        'residual' => 'Residual',
        'target' => 'Target',
        'previous_matrix' => 'Periode ini dinilai dengan matriks sebelumnya. Besarannya tidak sebanding dengan periode yang memakai matriks aktif.',
        'matrix' => 'Matriks: :name',
        'no_matrix' => 'Belum ada matriks aktif.',
        'caption' => 'Baris: kemungkinan, kolom: dampak. Angka adalah jumlah risiko.',
        'cell' => 'Skor :score (:level): :count risiko',
        'other_matrix' => ':count penilaian memakai matriks lain dan tidak dihitung dalam peta, sebaran level, dan peringkat.',
    ],

    'top' => [
        'title' => '10 risiko teratas',
        'inherent' => 'Inheren',
        'residual' => 'Residual',
        'above_appetite' => 'Di atas appetite',
    ],

    'levels' => [
        'title' => 'Profil level risiko',
        'aria' => 'Jumlah risiko per level residual',
        'level' => 'Level',
        'series' => 'Jumlah risiko',
    ],

    'categories' => [
        'title' => 'Risiko per kategori',
        'aria' => 'Jumlah risiko per kategori',
        'series' => 'Jumlah risiko',
        'above' => 'Di atas appetite',
        'above_note' => ':count di atas appetite',
    ],

    'process_areas' => [
        'title' => 'Risiko per area proses',
        'unset' => 'Belum diisi',
    ],

    'mitigation' => [
        'title' => 'Status mitigasi per unit',
        'empty' => 'Belum ada rencana mitigasi yang disetujui.',
        'link' => ':count mitigasi :status di :unit',
    ],

    'kri' => [
        'title' => 'Status KRI',
        'red_list' => 'KRI merah',
        'risk' => 'Risiko',
        'latest' => 'Nilai terakhir',
        'status' => [
            'red' => 'Merah',
            'yellow' => 'Kuning',
            'green' => 'Hijau',
            'no_threshold' => 'Tanpa ambang',
            'no_value' => 'Belum ada nilai',
        ],
    ],

    'kri_trend' => [
        'title' => 'Tren KRI',
        'note' => 'Jumlah KRI per warna, 12 bulan terakhir. Tidak terpengaruh filter periode.',
        'aria' => 'Jumlah KRI per warna tiap bulan',
        'empty' => 'Belum ada nilai KRI dalam 12 bulan terakhir.',
    ],

    'loss' => [
        'title' => 'Tren kerugian insiden',
        'aria' => 'Kerugian bersih insiden per bulan',
        'month' => 'Bulan',
        'count' => 'Jumlah insiden',
        'series' => 'Kerugian bersih',
        'count_note' => ':count insiden',
        'note' => 'Berdasarkan tanggal kejadian, insiden berstatus Disetujui atau Ditutup. Tidak terpengaruh filter periode; filter area proses hanya menghitung insiden yang tertaut ke risiko.',
    ],

    'accounts' => [
        'title' => 'Ringkasan akun',
        'active' => 'Aktif',
        'locked' => 'Terkunci',
        'inactive' => 'Nonaktif',
        'password_expired' => 'Password kedaluwarsa',
        'note' => 'Super Admin tidak mengakses data risiko.',
    ],
];
