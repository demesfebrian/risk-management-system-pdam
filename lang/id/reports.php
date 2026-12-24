<?php

declare(strict_types=1);

return [
    'title' => 'Laporan',
    'subtitle' => 'Laporan standar dalam PDF atau Excel. Laporan dibuat di latar belakang lalu dapat diunduh dari daftar di samping.',
    'data_scope' => 'Hanya data yang sudah disetujui, sesuai unit kerja Anda.',
    'queued' => 'Permintaan laporan diterima. Laporan akan muncul di daftar setelah selesai dibuat.',
    'empty' => 'Tidak ada data.',
    'yes' => 'Ya',
    'no' => 'Tidak',

    'types' => [
        'risk_register' => [
            'label' => 'Register Risiko',
            'description' => 'Risiko yang disetujui beserta skor inheren dan residual pada periode terpilih.',
        ],
        'risk_profile' => [
            'label' => 'Profil Risiko',
            'description' => 'Ringkasan, heat map, sebaran level dan kategori, serta 10 risiko teratas.',
        ],
        'risk_map' => [
            'label' => 'Peta Risiko (Formulir D.10)',
            'description' => 'Peta inheren, residual, dan target dengan kode risiko di setiap sel, untuk satu unit atau perusahaan.',
        ],
        'risk_monitoring' => [
            'label' => 'Pemantauan Risiko (Formulir D.5)',
            'description' => 'Pemantauan triwulan, semester, atau tahunan: realisasi rencana aksi serta perubahan level risiko.',
        ],
        'treatment_status' => [
            'label' => 'Status Mitigasi',
            'description' => 'Rencana aksi yang disetujui dengan progres dan status pemantauan per hari ini.',
        ],
        'kri' => [
            'label' => 'Key Risk Indicator',
            'description' => 'KRI yang disetujui, nilai terakhir, warna, dan tren beberapa periode terakhir.',
        ],
        'loss_events' => [
            'label' => 'Loss Event',
            'description' => 'Insiden terverifikasi menurut tanggal kejadian beserta nilai kerugiannya.',
        ],
    ],

    'formats' => [
        'pdf' => 'PDF',
        'xlsx' => 'Excel (.xlsx)',
    ],

    'status' => [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'completed' => 'Selesai',
        'failed' => 'Gagal',
    ],

    'form' => [
        'title' => 'Buat laporan',
    ],

    'fields' => [
        'type' => 'Jenis laporan',
        'format' => 'Format',
        'period' => 'Periode',
        'unit' => 'Unit kerja',
        'category' => 'Kategori',
        'from' => 'Dari tanggal',
        'to' => 'Sampai tanggal',
        'process_area' => 'Area proses',
        'matrix' => 'Matriks',
        'monitoring_range' => 'Rentang pemantauan',
        'date_range' => 'Rentang tanggal kejadian',
        'as_of' => 'Posisi data',
        'data_scope' => 'Status data',
        'generated_by' => 'Dibuat oleh',
        'generated_at' => 'Dibuat pada',
    ],

    'filters' => [
        'all_units' => 'Semua unit',
        'all_categories' => 'Semua kategori',
        'all_process_areas' => 'Semua area proses',
        'choose_period' => 'Pilih periode',
    ],

    'actions' => [
        'generate' => 'Buat laporan',
        'download' => 'Unduh',
        'download_named' => 'Unduh :name',
    ],

    'tabs' => [
        'generate' => 'Buat laporan',
        'schedules' => 'Jadwal pengiriman',
    ],

    'history' => [
        'title' => 'Laporan saya',
        'empty' => 'Belum ada laporan yang dibuat.',
        'time' => 'Waktu',
        'status' => 'Status',
        'actions' => 'Aksi',
        'retention' => 'File laporan dihapus otomatis setelah :days hari.',
    ],

    'columns' => [
        'number' => 'No',
        'code' => 'Kode',
        'risk_code' => 'Kode risiko',
        'risk' => 'Risiko',
        'inherent' => 'Skor inheren',
        'inherent_level' => 'Level inheren',
        'residual' => 'Skor residual',
        'residual_level' => 'Level residual',
        'appetite' => 'Appetite',
        'above_appetite' => 'Di atas appetite',
        'inherent_position' => 'K / D inheren',
        'causes' => 'Penyebab (C/UC)',
        'control_design' => 'Desain pengendalian (A/T)',
        'residual_position' => 'K / D residual',
        'target' => 'Skor target',
        'target_level' => 'Level target',
        'target_position' => 'K / D target',
        'output' => 'Keluaran',
        'plan_target' => 'Target',
        'realization' => 'Realisasi',
        'schedule' => 'Waktu pelaksanaan',
        'previous_level' => 'Level sebelumnya',
        'current_level' => 'Level sekarang',
        'movement' => 'Arah',
        'indicator' => 'Indikator',
        'value' => 'Nilai',
        'status' => 'Status',
        'count' => 'Jumlah',
        'total' => 'Total',
        'progress' => 'Progres (%)',
        'completed_at' => 'Tanggal selesai',
        'kri' => 'KRI',
        'unit_of_measure' => 'Satuan',
        'frequency' => 'Frekuensi',
        'direction' => 'Arah',
        'yellow' => 'Ambang kuning',
        'red' => 'Ambang merah',
        'latest_value' => 'Nilai terakhir',
        'period' => 'Periode',
    ],

    'register' => [
        'section' => 'Daftar risiko',
        'note' => 'Risiko tanpa penilaian yang disetujui pada periode ini ditampilkan tanpa skor.',
    ],

    'profile' => [
        'summary' => 'Ringkasan',
        'heat_map' => 'Heat map :type',
    ],

    'mixed_matrices' => 'Besaran dari matriks yang berbeda tidak sebanding dan tidak boleh dibandingkan.',
    'unapproved' => ':count penilaian belum disetujui sehingga tidak dimuat.',
    'electronic' => 'Disetujui secara elektronik melalui aplikasi.',
    'no_approval_record' => ':count data yang dimuat tidak memiliki catatan persetujuan di aplikasi.',
    'no_scores' => 'Tidak memakai besaran risiko',
    'signature_date' => 'Tanggal',

    'signatures' => [
        'prepared_team' => 'Disusun: Ketua Tim MR',
        'received_director' => 'Diterima: Direktur',
    ],

    'presets' => [
        'label' => 'Rentang cepat',
        'quarter_1' => 'Triwulan I :year',
        'quarter_2' => 'Triwulan II :year',
        'quarter_3' => 'Triwulan III :year',
        'quarter_4' => 'Triwulan IV :year',
        'first_semester' => 'Semester I :year',
        'second_semester' => 'Semester II :year',
        'annual' => 'Tahun :year',
    ],

    'map' => [
        'inherent' => 'Inheren (sebelum pengendalian)',
        'crowded' => 'Kode pada sel padat: :map',
        'position' => 'K / D',
        'magnitude' => 'Besaran',
        'total' => ':count risiko',
        'residual' => 'Residual saat ini',
        'target' => 'Target setelah mitigasi',
        'list' => 'Daftar risiko pada peta',
        'note' => 'Angka pada sel adalah besaran risiko menurut :name.',
        'missing_target' => ':count risiko belum memiliki target.',
    ],

    'monitoring' => [
        'section' => 'Pemantauan risiko',
        'no_previous' => 'Belum ada',
        'no_plan' => 'Belum ada rencana aksi yang disetujui.',
        'target' => '100% pada :date',
        'note' => 'Level sekarang adalah penilaian residual terakhir pada rentang laporan. Level sebelumnya adalah penilaian terakhir sebelum rentang itu, yaitu akhir triwulan, semester, atau tahun sebelumnya; bila tidak ada ditulis "Belum ada". Arah dibandingkan dari besaran pada matriks yang sama.',
        'directions' => [
            'up' => 'Naik',
            'same' => 'Tetap',
            'down' => 'Turun',
            'different_matrix' => 'Tidak dibandingkan (matriks berbeda)',
        ],
    ],

    'treatments' => [
        'summary' => 'Rekap per unit',
        'section' => 'Daftar rencana aksi',
        'note' => 'Status pemantauan dihitung per :date.',
    ],

    'kri' => [
        'section' => 'Daftar KRI',
        'trend' => 'Tren nilai (:count periode terakhir)',
    ],

    'loss' => [
        'by_type' => 'Rekap per jenis kejadian',
        'section' => 'Daftar loss event',
    ],

    'xlsx' => [
        'info' => 'Keterangan',
    ],

    'pdf' => [
        'printed_at' => 'Dicetak :time',
        'page' => 'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
    ],

    'errors' => [
        'too_many_pending' => 'Masih ada :max laporan yang sedang dibuat. Tunggu hingga selesai sebelum meminta laporan baru.',
        'forbidden' => 'Anda tidak lagi memiliki akses untuk membuat laporan.',
        'unexpected' => 'Laporan gagal dibuat karena kesalahan sistem. Silakan coba lagi atau hubungi administrator.',
    ],

    'schedules' => [
        'title' => 'Jadwal pengiriman',
        'subtitle' => 'Laporan dikirim ke email akun Anda sebagai lampiran pada hari terjadwal, pagi hari. Isinya tetap dibatasi unit kerja Anda.',
        'empty' => 'Belum ada jadwal.',
        'no_email' => 'Akun Anda belum memiliki alamat email, sehingga laporan terjadwal tidak dapat dikirim. Hubungi Super Admin untuk melengkapinya.',
        'period_note' => 'Laporan berbasis periode memakai periode penilaian terbaru, dan laporan berbasis tanggal memakai awal tahun sampai tanggal kirim.',
        'fields' => ['frequency' => 'Frekuensi', 'day' => 'Hari', 'last_run' => 'Terakhir dibuat', 'scope' => 'Cakupan', 'active' => 'Aktif'],
        'frequencies' => ['weekly' => 'Mingguan', 'monthly' => 'Bulanan'],
        'weekdays' => ['1' => 'Senin', '2' => 'Selasa', '3' => 'Rabu', '4' => 'Kamis', '5' => 'Jumat', '6' => 'Sabtu', '7' => 'Minggu'],
        'every_weekday' => 'Setiap :day',
        'every_date' => 'Setiap tanggal :day',
        'day_of_month' => 'Tanggal :day',
        'actions' => ['create' => 'Tambah jadwal', 'save' => 'Simpan jadwal', 'pause' => 'Jeda', 'resume' => 'Aktifkan', 'delete' => 'Hapus'],
        'status' => ['active' => 'Aktif', 'paused' => 'Dijeda'],
        'confirm_delete' => 'Hapus jadwal ini?',
        'errors' => ['limit' => 'Maksimal :max jadwal per pengguna.'],
        'flash' => ['created' => 'Jadwal disimpan.', 'updated' => 'Jadwal diperbarui.', 'deleted' => 'Jadwal dihapus.'],
    ],
];
