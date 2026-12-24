<?php

declare(strict_types=1);

return [
    'title' => 'Konteks Risiko',
    'subtitle' => 'Sasaran, pemangku kepentingan, serta peraturan tiap unit sebelum risiko diidentifikasi (Formulir D.1).',
    'form_subtitle' => 'Disimpan sebagai Draft sampai diajukan ke Risk Owner.',
    'copied_from' => 'Isi disalin dari konteks :period. Periksa dan sesuaikan sebelum disimpan sebagai Draft baru.',
    'empty' => 'Belum ada konteks risiko.',
    'confirm_delete' => 'Hapus konteks :name?',

    'sections' => [
        'identity' => 'Identitas',
        'objectives' => 'Sasaran unit',
        'stakeholders' => 'Pemangku kepentingan',
        'regulations' => 'Peraturan dan SOP',
    ],

    'fields' => [
        'number' => 'No',
        'unit' => 'Unit kerja',
        'period' => 'Periode',
        'owner' => 'Risk Owner',
        'officer' => 'Risk Officer',
        'status' => 'Status',
        'updated_at' => 'Diperbarui',
        'objectives' => 'Sasaran',
        'stakeholders' => 'Pemangku kepentingan',
        'regulations' => 'Peraturan dan SOP',
        'objective' => 'Uraian sasaran',
        'target' => 'Target',
        'measure_unit' => 'Satuan',
        'target_unit' => 'Target dan satuan',
        'source' => 'Sumber',
        'stakeholder' => 'Nama',
        'stakeholder_type' => 'Internal atau eksternal',
        'relationship' => 'Hubungan dengan unit',
        'regulation' => 'Nama atau nomor',
        'provision' => 'Ketentuan yang terkait dengan unit',
    ],

    'help' => [
        'period' => 'Periode terbuka. Satu unit hanya punya satu konteks per periode.',
        'no_period' => 'Belum ada periode terbuka. Minta Risk Admin membukanya di Data Master.',
        'owner' => 'Risk Owner unit ini atau unit induknya; menjadi approver konteks ini.',
        'no_owner' => 'Belum ada Risk Owner aktif untuk unit ini. Minta Super Admin menetapkannya.',
        'objectives' => 'Turunkan dari Renbis dan RKAP. Sasaran ini menjadi pilihan pada formulir risiko.',
        'stakeholders' => 'Pihak yang memengaruhi atau dipengaruhi pekerjaan unit.',
        'regulations' => 'Peraturan dan SOP yang berlaku bagi unit.',
    ],

    'sources' => [
        'renbis' => 'Renbis',
        'rkap' => 'RKAP',
        'other' => 'Lainnya',
    ],

    'stakeholder_types' => [
        'internal' => 'Internal',
        'external' => 'Eksternal',
    ],

    'filters' => [
        'search' => 'Cari unit',
        'all_units' => 'Semua unit',
        'all_periods' => 'Semua periode',
        'all_status' => 'Semua status',
    ],

    'actions' => [
        'create' => 'Buat konteks',
        'edit' => 'Ubah konteks',
        'copy' => 'Salin ke periode lain',
        'print' => 'Unduh PDF',
        'save_draft' => 'Simpan Draft',
        'add_objective' => 'Tambah sasaran',
        'add_stakeholder' => 'Tambah pemangku kepentingan',
        'add_regulation' => 'Tambah peraturan atau SOP',
    ],

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'returned' => 'Dikembalikan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],

    'flash' => [
        'saved' => 'Konteks risiko disimpan.',
        'deleted' => 'Konteks :name dihapus.',
    ],

    'errors' => [
        'exists' => 'Unit ini sudah memiliki konteks pada periode tersebut.',
        'period_closed' => 'Periode sudah ditutup sehingga konteks tidak dapat diubah.',
        'objective_in_use' => 'Sasaran yang dihapus masih dipakai risiko :codes. Pindahkan dulu tautan sasaran pada risiko itu.',
    ],

    'pdf' => [
        'title' => 'Penetapan Konteks (Formulir D.1)',
        'draft' => 'DRAFT - belum disetujui (status: :status)',
        'matrix' => 'Matriks aktif saat dicetak',
        'printed_at' => 'Waktu cetak',
        'decision' => 'Keputusan',
        'account' => 'Akun',
        'role' => 'Peran',
        'time' => 'Waktu',
        'electronic' => 'Disetujui secara elektronik melalui aplikasi.',
    ],
];
