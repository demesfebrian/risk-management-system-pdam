<?php

declare(strict_types=1);

return [
    'title' => 'Key Risk Indicator',
    'subtitle' => 'KRI yang dipasang pada risiko beserta status nilai terbarunya.',
    'form_subtitle' => 'Pilih KRI dari pustaka. KRI baru diajukan ke Risk Owner bersama ambang batasnya.',
    'empty' => 'Belum ada KRI yang sesuai filter.',
    'empty_for_risk' => 'Belum ada KRI untuk risiko ini.',
    'no_value' => 'Belum ada nilai',
    'definition' => 'Definisi dan ambang batas',
    'thresholds' => 'Ambang batas',
    'quarter' => 'Triwulan :quarter :year',
    'confirm_delete' => 'Hapus KRI ini dari risiko?',

    'frequencies' => [
        'daily' => 'Harian',
        'monthly' => 'Bulanan',
        'quarterly' => 'Triwulanan',
        'annual' => 'Tahunan',
    ],

    'directions' => [
        'higher_worse' => 'Naik lebih buruk',
        'lower_worse' => 'Turun lebih buruk',
    ],

    'statuses' => [
        'green' => 'Hijau',
        'yellow' => 'Kuning',
        'red' => 'Merah',
        'no_threshold' => 'Belum ada ambang',
    ],

    'approval_status' => [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'returned' => 'Dikembalikan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],

    'responsible_owner' => 'Risk Owner (:name)',

    'fields' => [
        'code' => 'Kode',
        'name' => 'Nama KRI',
        'kri' => 'KRI',
        'risk' => 'Risiko',
        'description' => 'Rumus / deskripsi',
        'unit' => 'Satuan',
        'frequency' => 'Frekuensi',
        'direction' => 'Arah',
        'source' => 'Sumber data',
        'status' => 'Status',
        'approval_status' => 'Status persetujuan',
        'signal' => 'Status nilai',
        'yellow_threshold' => 'Batas Kuning',
        'responsible' => 'Penanggung jawab',
        'red_threshold' => 'Batas Merah',
        'latest_value' => 'Nilai terbaru',
        'period' => 'Periode',
        'value' => 'Nilai',
        'note' => 'Catatan',
        'recorded_by' => 'Dicatat oleh',
    ],

    'help' => [
        'responsible' => 'Orang yang mengumpulkan dan mengisi nilai KRI ini. Bila kosong, Risk Owner yang bertanggung jawab.',
        'description' => 'Cara menghitung atau penjelasan singkat indikator.',
        'inactive' => 'KRI nonaktif tidak dapat dipasang ke risiko baru; KRI yang sudah terpasang tetap berjalan.',
        'kri' => 'Hanya KRI aktif yang belum dipasang pada risiko ini.',
        'no_kri' => 'Semua KRI aktif sudah dipasang. Minta Risk Admin menambah KRI di pustaka.',
        'thresholds' => [
            'higher_worse' => 'Makin tinggi makin buruk: status Kuning mulai dari batas Kuning, Merah mulai dari batas Merah. Batas Merah harus lebih besar dari batas Kuning.',
            'lower_worse' => 'Makin rendah makin buruk: status Kuning mulai dari batas Kuning ke bawah, Merah mulai dari batas Merah ke bawah. Batas Merah harus lebih kecil dari batas Kuning.',
        ],
        'thresholds_generic' => 'Pilih KRI terlebih dahulu untuk melihat aturan ambang batasnya.',
        'threshold_blank' => 'Boleh dikosongkan keduanya bila ambang belum ditetapkan; nilai akan berstatus "Belum ada ambang". Gunakan titik atau koma untuk desimal, tanpa pemisah ribuan.',
        'no_threshold_status' => 'Ambang batas belum ditetapkan, sehingga nilai berstatus "Belum ada ambang". Buka revisi untuk menetapkannya.',
        'period' => 'Frekuensi KRI ini :frequency. Pilih tanggal mana pun di dalam periode; nilai yang sudah ada pada periode itu akan dikoreksi.',
    ],

    'filters' => [
        'search' => 'Cari kode risiko atau nama KRI',
        'all_units' => 'Semua unit',
        'all_signals' => 'Semua status nilai',
        'all_status' => 'Semua status persetujuan',
    ],

    'actions' => [
        'assign' => 'Pasang KRI',
        'edit' => 'Ubah KRI risiko',
        'record' => 'Simpan nilai',
    ],

    'trend' => [
        'title' => 'Tren nilai (:unit)',
        'empty' => 'Belum ada nilai untuk ditampilkan.',
        'aria' => 'Grafik tren nilai :name per periode. Rincian lengkap ada di tabel nilai.',
        'table_hint' => 'Nilai setiap periode juga tersedia di tabel di bawah.',
    ],

    'values' => [
        'title' => 'Nilai per periode',
        'empty' => 'Belum ada nilai.',
        'not_approved' => 'Nilai dapat dicatat setelah KRI dan ambang batasnya disetujui Risk Owner.',
        'new' => 'Catat nilai',
        'correct' => 'Koreksi nilai',
    ],

    'errors' => [
        'thresholds_pair' => 'Isi batas Kuning dan Merah keduanya, atau kosongkan keduanya.',
        'threshold_order' => [
            'higher_worse' => 'Batas Merah harus lebih besar dari batas Kuning.',
            'lower_worse' => 'Batas Merah harus lebih kecil dari batas Kuning.',
        ],
        'future_period' => 'Periode tersebut belum dimulai.',
    ],

    'flash' => [
        'assigned' => 'KRI dipasang sebagai Draft. Ajukan ke Risk Owner untuk mulai mencatat nilai.',
        'updated' => 'KRI risiko disimpan.',
        'deleted' => 'KRI dihapus dari risiko.',
        'value_recorded' => 'Nilai :period disimpan dengan status :status.',
        'value_corrected' => 'Nilai :period dikoreksi; status sekarang :status.',
    ],

    'library' => [
        'title' => 'Pustaka KRI',
        'subtitle' => 'Definisi KRI yang dapat dipasang ke risiko oleh unit kerja.',
        'search' => 'Cari kode atau nama KRI',
        'used' => 'Dipakai',
        'empty' => 'Belum ada KRI di pustaka.',
        'confirm_delete' => 'Hapus KRI :name dari pustaka?',
        'in_use' => 'KRI :name sudah dipakai risiko dan tidak dapat dihapus. Nonaktifkan saja.',
        'direction_locked' => 'Arah KRI yang sudah dipakai risiko tidak dapat diubah karena menentukan arti ambang batasnya.',
        'actions' => [
            'create' => 'Tambah KRI',
            'edit' => 'Ubah KRI',
        ],
        'flash' => [
            'created' => 'KRI ditambahkan ke pustaka.',
            'updated' => 'KRI diperbarui.',
            'deleted' => 'KRI :name dihapus.',
        ],
    ],

    'import' => [
        'title' => 'Impor nilai KRI',
        'subtitle' => 'Catat nilai banyak KRI sekaligus dari template Excel, maksimal :max baris per file.',
        'file' => 'File Excel',
        'file_help' => 'Format .xlsx dari template di samping, maksimal 5 MB.',
        'checking' => 'Memeriksa dan menyimpan...',
        'steps' => [
            'template_title' => '1. Unduh template',
            'template_help' => 'Template sudah berisi satu baris untuk setiap KRI risiko yang disetujui di unit Anda. Isi tanggal periode dan nilai pada baris yang ingin dilaporkan.',
            'upload_title' => '2. Unggah file',
        ],
        'actions' => [
            'open' => 'Impor nilai',
            'template' => 'Unduh template',
            'import' => 'Periksa dan simpan',
        ],
        'columns' => [
            'risk_code' => 'Kode Risiko',
            'kri_code' => 'Kode KRI',
            'period_date' => 'Tanggal Periode',
            'value' => 'Nilai',
            'note' => 'Catatan',
        ],
        'rules' => [
            'title' => 'Aturan impor',
            'items' => [
                'Hanya KRI yang ambang batasnya sudah disetujui Risk Owner yang dapat diisi.',
                'Tanggal boleh tanggal mana pun di dalam periode; nilai yang sudah ada pada periode itu dikoreksi.',
                'Satu periode hanya boleh muncul sekali per KRI risiko dalam satu file.',
                'Bila ada satu baris yang salah, tidak ada nilai yang disimpan. Perbaiki lalu unggah ulang.',
            ],
        ],
        'template' => [
            'data_sheet' => 'Nilai KRI',
            'instructions_sheet' => 'Petunjuk',
            'reference_sheet' => 'KRI Risiko',
            'reference_headers' => ['Kode Risiko', 'Judul Risiko', 'Kode KRI', 'Nama KRI', 'Satuan', 'Frekuensi', 'Arah', 'Batas Kuning', 'Batas Merah', 'Periode terakhir'],
            'instructions' => [
                'Petunjuk impor nilai KRI',
                'Isi data di sheet ":sheet". Jangan mengubah judul kolom di baris pertama.',
                'Setiap baris sudah berisi Kode Risiko dan Kode KRI yang boleh Anda isi. Rinciannya (satuan, frekuensi, ambang) ada di sheet ":reference".',
                'Tanggal Periode: tanggal mana pun di dalam periode KRI, format tanggal Excel atau DD/MM/YYYY. Contoh untuk KRI bulanan Maret 2027: 01/03/2027.',
                'Nilai: angka dengan titik atau koma sebagai pemisah desimal, tanpa pemisah ribuan.',
                'Catatan boleh dikosongkan.',
                'Baris yang Tanggal Periode, Nilai, dan Catatannya kosong dilewati. Hapus atau biarkan baris KRI yang tidak dilaporkan.',
                'Untuk periode yang sudah memiliki nilai, nilai lama dikoreksi dan tetap tercatat di audit trail.',
                'Maksimal :max baris terisi per file. Bila ada satu baris yang salah, tidak ada nilai yang disimpan.',
            ],
        ],
        'report' => [
            'title' => 'File belum dapat disimpan',
            'summary' => 'Ditemukan :errors kesalahan pada :rows baris. Tidak ada nilai yang disimpan.',
            'truncated' => 'Hanya :shown kesalahan pertama yang ditampilkan.',
            'row' => 'Baris',
            'column' => 'Kolom',
            'message' => 'Keterangan',
        ],
        'result' => [
            'title' => 'Impor selesai',
            'completed' => ':count nilai disimpan: :created baru, :corrected koreksi.',
            'failed' => 'Impor gagal',
            'open_list' => 'Lihat daftar KRI',
        ],
        'errors' => [
            'file_required' => 'Pilih file Excel terlebih dahulu.',
            'file_too_large' => 'Ukuran file maksimal :max MB.',
            'file_type' => 'File harus berformat .xlsx.',
            'unreadable' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx dan tidak rusak.',
            'wrong_template' => 'Judul kolom tidak sesuai template. Unduh template terbaru lalu salin data ke dalamnya.',
            'empty' => 'Tidak ada baris yang berisi tanggal atau nilai.',
            'too_many_rows' => 'File berisi lebih dari :max baris. Pecah menjadi beberapa file.',
            'required' => 'Wajib diisi.',
            'unknown_risk_kri' => 'KRI :kri tidak terpasang pada risiko :risk, belum disetujui, atau di luar unit Anda.',
            'invalid_date' => 'Tanggal tidak valid. Gunakan format tanggal Excel atau DD/MM/YYYY.',
            'invalid_value' => 'Nilai harus berupa angka, tanpa pemisah ribuan.',
            'duplicate_period' => 'Periode :period sudah diisi di baris :row.',
            'too_long' => 'Maksimal :max karakter.',
            'not_allowed' => 'Anda tidak lagi berhak mencatat nilai KRI ini.',
            'row_failed' => 'Baris :row: :message',
        ],
    ],
];
