<?php

declare(strict_types=1);

return [
    'choose' => 'Pilih...',

    'status' => [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
    ],

    'org_unit_levels' => [
        'direksi' => 'Direksi',
        'bagian' => 'Departemen',
        'sub_bagian' => 'Divisi',
        'cabang' => 'Cabang / Unit Pelayanan',
        'ipa' => 'IPA',
    ],

    'org_units' => [
        'title' => 'Unit Kerja',
        'subtitle' => 'Struktur organisasi bertingkat untuk pembatasan data per unit.',
        'empty' => 'Belum ada unit kerja.',
        'no_parent' => 'Tanpa induk (tingkat teratas)',
        'parent_cycle' => 'Induk tidak boleh unit itu sendiri atau turunannya.',
        'in_use' => 'Unit :name masih memiliki sub-unit atau pengguna. Nonaktifkan unit ini sebagai gantinya.',
        'confirm_delete' => 'Hapus unit :name?',

        'fields' => [
            'code' => 'Kode',
            'name' => 'Nama unit',
            'level' => 'Tingkat',
            'parent' => 'Induk',
            'users' => 'Pengguna',
            'status' => 'Status',
        ],

        'filters' => [
            'search' => 'Cari nama atau kode',
            'all_levels' => 'Semua tingkat',
            'all_status' => 'Semua status',
        ],

        'help' => [
            'code' => 'Huruf kapital, angka, titik, garis bawah, atau tanda hubung.',
            'inactive' => 'Unit nonaktif tidak bisa dipilih untuk pengguna atau data baru, tetapi riwayatnya tetap tersimpan.',
        ],

        'actions' => [
            'create' => 'Tambah unit',
            'edit' => 'Ubah unit',
        ],

        'flash' => [
            'created' => 'Unit kerja ditambahkan.',
            'updated' => 'Unit kerja disimpan.',
            'deleted' => 'Unit :name dihapus.',
        ],
    ],

    'process_areas' => [
        'title' => 'Area Proses',
        'subtitle' => 'Area proses bisnis tempat risiko berada; terpisah dari kategori risiko dan wajib diisi pada risiko baru.',
        'search' => 'Cari nama atau cakupan',
        'empty' => 'Belum ada area proses.',
        'used' => 'Dipakai',
        'confirm_delete' => 'Hapus area proses :name?',
        'in_use' => 'Area proses :name sudah dipakai risiko. Nonaktifkan saja.',
        'help_inactive' => 'Area nonaktif tidak bisa dipilih pada risiko baru.',
        'fields' => [
            'name' => 'Area proses',
            'scope' => 'Cakupan',
        ],
        'actions' => [
            'create' => 'Tambah area proses',
            'edit' => 'Ubah area proses',
        ],
        'flash' => [
            'created' => 'Area proses ditambahkan.',
            'updated' => 'Area proses diperbarui.',
            'deleted' => 'Area proses :name dihapus.',
        ],
    ],

    'categories' => [
        'title' => 'Taksonomi Risiko',
        'subtitle' => 'Kategori risiko beserta selera risiko (batas skor) dan toleransi (uraian) per kategori.',
        'empty' => 'Belum ada kategori risiko.',
        'no_parent' => 'Tanpa induk (kategori level 1)',
        'inherited' => 'Diwarisi dari kategori induk',
        'parent_not_top_level' => 'Induk harus kategori level 1 dan bukan kategori itu sendiri.',
        'has_children' => 'Kategori ini memiliki sub-kategori sehingga harus tetap di level 1.',
        'in_use' => 'Kategori :name masih memiliki sub-kategori. Nonaktifkan kategori ini sebagai gantinya.',
        'confirm_delete' => 'Hapus kategori :name?',

        'fields' => [
            'code' => 'Kode',
            'name' => 'Nama kategori',
            'description' => 'Deskripsi',
            'parent' => 'Kategori induk',
            'appetite' => 'Selera risiko',
            'tolerance' => 'Toleransi',
            'allows_acceptance' => 'Respons Terima diizinkan',
            'status' => 'Status',
        ],

        'filters' => [
            'search' => 'Cari nama atau kode',
        ],

        'help' => [
            'parent' => 'Kosongkan untuk kategori level 1; pilih kategori level 1 untuk membuat sub-kategori.',
            'appetite' => 'Selera risiko berupa batas skor risiko residual. Toleransi berupa uraian penyimpangan sasaran yang masih dapat diterima.',
            'appetite_field' => 'Skor residual di atas nilai ini wajib punya rencana mitigasi atau persetujuan penerimaan risiko.',
            'tolerance_field' => 'Tulis dalam satuan sasarannya, misalnya persentase capaian atau jumlah jam gangguan. Bukan batas skor kedua.',
            'allows_acceptance' => 'Bila dimatikan, risiko kategori ini tidak boleh diterima dan wajib punya rencana mitigasi berapa pun besarannya.',
            'child_inherits' => 'Sub-kategori memakai selera risiko dan toleransi kategori induknya.',
        ],

        'actions' => [
            'create' => 'Tambah kategori',
            'edit' => 'Ubah kategori',
            'add_child' => 'Tambah sub',
        ],

        'flash' => [
            'created' => 'Kategori risiko ditambahkan.',
            'updated' => 'Kategori risiko disimpan.',
            'deleted' => 'Kategori :name dihapus.',
        ],
    ],

    'matrix' => [
        'title' => 'Matriks Risiko',
        'subtitle' => 'Skala kemungkinan dan dampak, level risiko, serta rentang skornya. Besaran dibaca dari nilai sel matriks.',
        'empty' => 'Belum ada matriks risiko.',
        'active' => 'Aktif',
        'not_set' => 'Belum diisi',
        'levels_title' => 'Level risiko',
        'scale_title' => 'Skala :axis',
        'cells_title' => 'Nilai sel matriks',
        'cell_label' => 'Besaran untuk kemungkinan :likelihood dan dampak :impact',
        'category_criteria_title' => 'Ukuran dampak per kategori',
        'heat_map_caption' => 'Baris: kemungkinan, kolom: dampak, isi sel: skor.',
        'cell_title' => 'Skor :score: :level',
        'ranges_invalid' => 'Rentang skor level harus berurutan tanpa celah atau tumpang tindih, mulai 1 sampai :max.',
        'appetite_conflict' => 'Matriks tidak bisa diaktifkan karena skor maksimumnya :max lebih kecil dari selera risiko kategori: :categories. Sesuaikan kategori tersebut terlebih dahulu.',
        'in_use' => 'Matriks :name sudah dipakai penilaian risiko sehingga tidak dapat dihapus.',
        'confirm_activate' => 'Aktifkan :name? Matriks yang aktif saat ini akan dinonaktifkan.',
        'confirm_delete' => 'Hapus matriks :name?',

        'axis' => [
            'likelihood' => 'Kemungkinan',
            'impact' => 'Dampak',
        ],

        'fields' => [
            'name' => 'Nama matriks',
            'likelihood_size' => 'Jumlah skala kemungkinan',
            'impact_size' => 'Jumlah skala dampak',
            'value' => 'Nilai',
            'label' => 'Label',
            'likelihood_criteria' => 'Kriteria',
            'non_financial' => 'Kriteria non-keuangan',
            'financial' => 'Kriteria keuangan',
            'level_name' => 'Nama level',
            'min_score' => 'Skor min',
            'max_score' => 'Skor maks',
            'score_range' => 'Rentang skor',
            'color' => 'Warna',
        ],

        'help' => [
            'levels' => 'Rentang skor harus mencakup 1 sampai :max tanpa celah atau tumpang tindih.',
            'cells' => 'Isi seluruh sel dengan bilangan bulat positif. Besaran tertinggi menentukan batas atas rentang level.',
            'create' => 'Matriks baru dibuat dengan label dan level bawaan yang dapat diubah setelahnya. Matriks pertama otomatis aktif.',
        ],

        'actions' => [
            'create' => 'Tambah matriks',
            'edit' => 'Ubah matriks',
            'activate' => 'Aktifkan',
            'add_level' => 'Tambah level',
        ],

        'flash' => [
            'created' => 'Matriks risiko ditambahkan.',
            'updated' => 'Matriks risiko disimpan.',
            'activated' => 'Matriks :name sekarang aktif.',
            'deleted' => 'Matriks :name dihapus.',
        ],
    ],

    'periods' => [
        'title' => 'Periode Penilaian',
        'subtitle' => 'Periode penilaian bulanan, kuartalan, atau tahunan. Periode yang ditutup terkunci dari perubahan.',
        'empty' => 'Belum ada periode penilaian.',
        'overlap' => 'Rentang tanggal bertumpang tindih dengan periode :name yang bertipe sama.',
        'in_use' => 'Periode :name sudah dipakai penilaian atau konteks risiko sehingga tidak dapat dihapus.',
        'closed_meta' => 'Ditutup :time oleh :user',
        'confirm_delete' => 'Hapus periode :name?',
        'close_title' => 'Tutup periode :name',
        'reopen_title' => 'Buka kembali periode :name',
        'history_title' => 'Riwayat periode :name',
        'history_empty' => 'Periode ini belum pernah ditutup.',

        'types' => [
            'monthly' => 'Bulanan',
            'quarterly' => 'Kuartalan',
            'annual' => 'Tahunan',
        ],

        'status' => [
            'open' => 'Terbuka',
            'closed' => 'Ditutup',
        ],

        'log_actions' => [
            'closed' => 'Periode ditutup',
            'reopened' => 'Periode dibuka kembali',
        ],

        'names' => [
            'quarterly' => 'Triwulan :quarter :year',
            'annual' => 'Tahun :year',
        ],

        'fields' => [
            'name' => 'Nama periode',
            'type' => 'Tipe',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'range' => 'Rentang tanggal',
            'status' => 'Status',
            'note' => 'Catatan (opsional)',
            'reason' => 'Alasan pembukaan',
        ],

        'filters' => [
            'all_types' => 'Semua tipe',
        ],

        'help' => [
            'lock' => 'Data pada periode yang ditutup tidak dapat diubah. Hanya Risk Admin yang dapat membukanya kembali dengan alasan tercatat.',
            'suggestion' => 'Tanggal selesai dan nama diisi otomatis dari tipe dan tanggal mulai, dan masih dapat diubah.',
            'close' => 'Setelah ditutup, periode dan data yang terkait dengannya terkunci dari perubahan.',
            'reopen' => 'Alasan pembukaan kembali dicatat dalam riwayat periode dan tidak dapat dihapus.',
        ],

        'actions' => [
            'create' => 'Tambah periode',
            'edit' => 'Ubah periode',
            'close' => 'Tutup periode',
            'reopen' => 'Buka kembali',
            'history' => 'Riwayat',
        ],

        'flash' => [
            'created' => 'Periode penilaian ditambahkan.',
            'updated' => 'Periode penilaian disimpan.',
            'closed' => 'Periode :name ditutup.',
            'reopened' => 'Periode :name dibuka kembali.',
            'deleted' => 'Periode :name dihapus.',
        ],
    ],

    'branding' => [
        'title' => 'Identitas',
        'subtitle' => 'Nama organisasi, logo, dan warna utama yang tampil di aplikasi, laporan PDF dan Excel, serta email.',
        'preview' => 'Pratinjau',
        'errors' => [
            'low_contrast' => 'Warna terlalu terang untuk latar putih. Pilih warna yang lebih gelap agar tombol dan teks tetap terbaca.',
        ],
        'fields' => [
            'name' => 'Nama organisasi',
            'short_name' => 'Nama singkat',
            'primary_color' => 'Warna utama',
            'logo' => 'Logo',
            'remove_logo' => 'Hapus logo',
        ],
        'help' => [
            'name' => 'Tampil di kop laporan dan sidebar.',
            'short_name' => 'Tampil di judul tab, sidebar, dan salam penutup email (maksimal 20 karakter).',
            'primary_color' => 'Dipakai untuk tombol utama dan penanda menu. Warna teks di atasnya dipilih otomatis. Kosongkan untuk memakai warna bawaan.',
            'logo' => 'PNG atau JPG, maksimal :max KB. SVG tidak didukung. Logo belum dipakai di PDF.',
        ],
        'actions' => [
            'save' => 'Simpan identitas',
            'reset' => 'Kembalikan ke bawaan',
            'default_color' => 'Warna bawaan',
        ],
        'confirm_reset' => 'Kembalikan nama, logo, dan warna ke nilai bawaan? Logo yang diunggah akan dihapus.',
        'flash' => [
            'saved' => 'Identitas organisasi disimpan.',
            'reset' => 'Identitas organisasi dikembalikan ke bawaan.',
        ],
    ],

    'risk_team' => [
        'title' => 'Tim MR',
        'subtitle' => 'Pemberi pendapat atas penerimaan risiko sebelum keputusan Direksi.',
        'chairs' => 'Ketua Tim MR',
        'no_chair' => 'Belum ada. Super Admin memberikan peran Ketua Tim MR dari menu Pengguna.',
        'alternate' => 'Anggota pengganti',
        'alternate_help' => 'Anggota Tim MR yang memberi pendapat bila risikonya berada di unit Ketua Tim MR. Pilih anggota dari unit lain.',
        'none' => 'Belum ditunjuk',
        'how_title' => 'Cara kerja',
        'how' => 'Penerimaan risiko di atas selera risiko disetujui Risk Owner, diberi pendapat oleh Ketua Tim MR, lalu diputuskan Direksi. Pendapat bukan persetujuan. Tanpa pendapat, Direksi belum dapat memutuskan.',
        'due_day' => 'Batas penerbitan laporan bulanan',
        'due_day_help' => 'Tanggal pada bulan berikutnya, 1 sampai :max. Nilai awal 15.',
        'saved' => 'Pengaturan Tim MR disimpan.',
    ],

    'notifications' => [
        'title' => 'Notifikasi',
        'subtitle' => 'Batas eskalasi approval dan teks notifikasi yang dikirim aplikasi.',
        'escalation' => [
            'title' => 'Eskalasi approval',
            'description' => 'Data yang belum diputuskan approver melebihi batas ini diteruskan ke Risk Owner unit induk, atau ke Risk Admin bila tidak ada. Hari kerja dihitung Senin sampai Jumat; hari libur nasional belum diperhitungkan.',
            'days' => 'Batas hari kerja',
            'help' => 'Isi 0 untuk menonaktifkan eskalasi. Maksimal :max hari kerja.',
            'save' => 'Simpan batas',
        ],
        'templates' => [
            'title' => 'Templat notifikasi',
            'description' => 'Ubah judul dan isi notifikasi. Kosongkan kolom untuk memakai teks bawaan. Placeholder (mis. :type) diganti otomatis saat notifikasi dikirim.',
            'title_field' => 'Judul',
            'body_field' => 'Isi',
            'placeholders' => 'Placeholder',
            'default' => 'Bawaan',
            'use_default' => 'Pakai bawaan',
            'save' => 'Simpan templat',
            'names' => [
                'workflow_awaiting' => 'Data menunggu persetujuan',
                'workflow_approved' => 'Data disetujui',
                'workflow_returned' => 'Data dikembalikan',
                'workflow_rejected' => 'Data ditolak',
                'workflow_escalated' => 'Eskalasi approval',
                'kri_breach' => 'KRI memasuki zona Kuning atau Merah',
                'kri_missing' => 'Nilai KRI belum dicatat',
                'incident_escalated' => 'Eskalasi insiden',
                'report_ready' => 'Laporan siap diunduh',
                'report_scheduled' => 'Laporan terjadwal terkirim',
            ],
            'note' => 'Pengingat tenggat mitigasi memakai teks bawaan karena bentuknya bergantung pada sisa hari.',
        ],
        'errors' => [
            'unknown_placeholder' => ':attribute memuat placeholder yang tidak tersedia: :placeholders.',
        ],
        'flash' => [
            'escalation_saved' => 'Batas eskalasi disimpan.',
            'templates_saved' => 'Templat notifikasi disimpan.',
        ],
    ],

    'library' => [
        'title' => 'Pustaka',
        'subtitle' => 'Templat risiko dan kontrol yang dapat dipakai Risk Officer saat mengisi form. Isinya disalin, sehingga mengubah templat tidak mengubah data yang sudah dibuat.',
        'risks' => ['title' => 'Pustaka risiko', 'empty' => 'Belum ada templat risiko.', 'confirm_delete' => 'Hapus templat risiko :name?'],
        'controls' => ['title' => 'Pustaka kontrol', 'empty' => 'Belum ada templat kontrol.', 'confirm_delete' => 'Hapus templat kontrol :name?'],
        'fields' => [
            'code' => 'Kode',
            'title' => 'Judul risiko',
            'name' => 'Nama kontrol',
            'type' => 'Jenis',
            'category' => 'Kategori',
            'description' => 'Deskripsi',
            'status' => 'Status',
        ],
        'help' => ['inactive' => 'Templat nonaktif tidak muncul saat input, tetapi tetap tersimpan.', 'no_category' => 'Tanpa kategori'],
        'actions' => [
            'add' => 'Tambah',
            'create_risk' => 'Tambah templat risiko',
            'edit_risk' => 'Ubah templat risiko',
            'create_control' => 'Tambah templat kontrol',
            'edit_control' => 'Ubah templat kontrol',
        ],
        'flash' => [
            'created' => 'Templat disimpan.',
            'updated' => 'Templat diperbarui.',
            'deleted' => 'Templat :name dihapus.',
        ],
    ],
];
