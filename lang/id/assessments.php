<?php

declare(strict_types=1);

return [
    'title' => 'Penilaian Risiko',
    'title_for' => 'Penilaian :period',
    'not_set' => 'Tidak diisi.',
    'empty_controls' => 'Belum ada kontrol yang dicatat.',
    'confirm_delete' => 'Hapus penilaian periode :period? Hanya penilaian berstatus Draft yang dapat dihapus.',

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'returned' => 'Dikembalikan',
        'reviewed' => 'Ditinjau',
        'rejected' => 'Ditolak',
        'approved' => 'Disetujui',
    ],

    'types' => [
        'inherent' => 'Inheren',
        'residual' => 'Residual',
        'target' => 'Target',
    ],

    'control_types' => [
        'preventive' => 'Preventif',
        'detective' => 'Detektif',
        'corrective' => 'Korektif',
    ],

    'design' => [
        'A' => 'A - Ada',
        'T' => 'T - Tidak ada',
        'unset' => 'Desain belum diisi',
    ],

    'effectiveness' => [
        'effective' => 'Efektif',
        'partially_effective' => 'Kurang Efektif',
        'ineffective' => 'Tidak Efektif',
    ],

    'sections' => [
        'inherent' => 'Risiko inheren',
        'controls' => 'Kontrol yang ada',
        'residual' => 'Risiko residual',
        'target' => 'Risiko target',
        'heat_map' => 'Posisi pada matriks',
    ],

    'fields' => [
        'period' => 'Periode penilaian',
        'likelihood' => 'Kemungkinan',
        'impact' => 'Dampak',
        'justification' => 'Justifikasi',
        'residual_increase_reason' => 'Alasan residual lebih tinggi dari inheren',
        'control_name' => 'Nama kontrol',
        'control_type' => 'Jenis kontrol',
        'control_design' => 'Desain',
        'effectiveness' => 'Efektivitas',
        'control_description' => 'Keterangan kontrol (opsional)',
        'with_target' => 'Tetapkan risk target setelah mitigasi',
        'matrix' => 'Matriks',
        'appetite' => 'Risk appetite kategori',
    ],

    'help' => [
        'design_unset' => 'Pilih A bila pengendalian sudah ada dan berjalan, T bila belum ada. Desain T mengunci efektivitas menjadi Tidak Efektif.',
        'period' => 'Hanya periode terbuka yang belum memiliki penilaian untuk risiko ini.',
        'inherent' => 'Tingkat risiko sebelum memperhitungkan kontrol yang ada.',
        'controls' => 'Kontrol yang sudah berjalan beserta efektivitasnya; menjadi dasar penilaian residual.',
        'residual' => 'Tingkat risiko setelah memperhitungkan efektivitas kontrol yang ada.',
        'target' => 'Tingkat risiko yang ingin dicapai setelah rencana mitigasi dijalankan.',
        'residual_increase' => 'Skor residual lebih tinggi dari inheren hanya dapat disimpan dengan alasan tertulis.',
    ],

    'warnings' => [
        'exceeds_appetite' => 'Skor residual melebihi risk appetite kategori (:appetite). Risiko ini wajib memiliki rencana mitigasi atau persetujuan penerimaan risiko oleh Direksi.',
    ],

    'actions' => [
        'create' => 'Nilai risiko',
        'edit' => 'Ubah penilaian',
        'add_control' => 'Tambah kontrol',
    ],

    'history' => [
        'title' => 'Riwayat penilaian',
        'empty' => 'Risiko ini belum pernah dinilai.',
        'exceeds' => 'Melebihi appetite',
    ],

    'markers' => [
        'inherent' => 'I',
        'residual' => 'R',
        'target' => 'T',
        'legend' => 'I = inheren, R = residual, T = target.',
    ],

    'errors' => [
        'design_missing_effective' => 'Pengendalian dengan desain T (tidak ada) hanya boleh berefektivitas Tidak Efektif.',
        'mitigation_required' => 'Risiko ini tidak boleh diterima (kategori atau menyangkut kesehatan masyarakat), sehingga wajib memiliki rencana mitigasi berapa pun besarannya (BR-03).',
        'mitigation_approval_required' => 'Risiko ini tidak boleh diterima, sehingga rencana mitigasinya harus disetujui dulu sebelum penilaian ini disetujui (BR-03).',
        'residual_increase' => 'Isi alasan karena skor residual lebih tinggi dari inheren.',
        'already_assessed' => 'Risiko ini sudah dinilai pada periode tersebut.',
        'period_closed' => 'Periode :name sudah ditutup.',
        'no_matrix' => 'Belum ada matriks risiko aktif. Minta Risk Admin mengaktifkan matriks terlebih dahulu.',
        'treatment_required' => 'Residual melebihi risk appetite. Ajukan rencana mitigasi atau dapatkan persetujuan Direksi atas penerimaan risiko sebelum mengajukan penilaian ini (BR-03).',
        'treatment_approval_required' => 'Residual melebihi risk appetite. Setujui dulu rencana mitigasinya, atau pastikan penerimaan risiko sudah disetujui Direksi, sebelum menyetujui penilaian ini (BR-03).',
        'no_open_period' => 'Tidak ada periode terbuka yang belum dinilai untuk risiko ini. Minta Risk Admin membuka atau membuat periode penilaian.',
    ],

    'flash' => [
        'saved' => 'Penilaian disimpan sebagai Draft.',
        'deleted' => 'Penilaian periode :period dihapus.',
    ],

    'library' => ['pick' => 'Tambah dari pustaka kontrol', 'choose' => 'Pilih templat kontrol'],
];
