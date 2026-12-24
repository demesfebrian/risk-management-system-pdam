<?php

declare(strict_types=1);

return [
    'title' => 'Audit Trail',
    'subtitle' => 'Jejak perubahan data dan aktivitas keamanan. Log tidak dapat diubah atau dihapus.',
    'empty' => 'Tidak ada log yang cocok.',
    'system' => 'Sistem',

    'tabs' => [
        'data' => 'Perubahan data',
        'security' => 'Aktivitas keamanan',
    ],

    'events' => [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
    ],

    'entities' => [
        'user' => 'Pengguna',
        'org_unit' => 'Unit kerja',
        'risk_category' => 'Kategori risiko',
        'risk_matrix' => 'Matriks risiko',
        'risk_matrix_scale' => 'Skala matriks',
        'risk_level' => 'Level risiko',
        'risk_period' => 'Periode penilaian',
        'risk_context' => 'Konteks risiko',
        'risk_context_objective' => 'Sasaran pada konteks risiko',
        'risk_context_stakeholder' => 'Pemangku kepentingan konteks',
        'risk_context_regulation' => 'Peraturan atau SOP konteks',
        'risk' => 'Risiko',
        'risk_cause' => 'Penyebab risiko',
        'risk_impact' => 'Dampak risiko',
        'attachment' => 'Lampiran',
        'risk_assessment' => 'Penilaian risiko',
        'risk_assessment_score' => 'Skor penilaian',
        'risk_control' => 'Kontrol risiko',
        'risk_treatment' => 'Rencana mitigasi',
        'risk_acceptance_opinion' => 'Pendapat atas penerimaan risiko',
        'treatment_progress_update' => 'Progres mitigasi',
        'treatment_extension' => 'Perpanjangan tenggat',
        'kri' => 'Pustaka KRI',
        'risk_kri' => 'KRI risiko',
        'kri_value' => 'Nilai KRI',
        'incident' => 'Insiden',
        'incident_type' => 'Jenis kejadian',
        'incident_action' => 'Tindakan korektif insiden',
        'team_report' => 'Laporan Tim MR',
        'app_setting' => 'Pengaturan aplikasi',
    ],

    'fields' => [
        'time' => 'Waktu',
        'user' => 'Pengguna',
        'event' => 'Aksi',
        'entity' => 'Data',
        'fields' => 'Field',
        'ip' => 'Alamat IP',
        'user_agent' => 'Perangkat',
        'field' => 'Field',
        'old_value' => 'Nilai lama',
        'new_value' => 'Nilai baru',
    ],

    'filters' => [
        'search' => 'Cari pengguna atau nama data',
        'search_user' => 'Cari username',
        'all_entities' => 'Semua data',
        'all_events' => 'Semua aksi',
        'from' => 'Dari tanggal',
        'to' => 'Sampai tanggal',
        'reset' => 'Reset filter',
    ],

    'actions' => [
        'detail' => 'Detail',
    ],

    'security_events' => [
        'login_succeeded' => 'Login berhasil',
        'login_failed' => 'Login gagal',
        'login_blocked' => 'Login ditolak (akun terkunci/nonaktif)',
        'account_locked_out' => 'Akun terkunci otomatis',
        'logout' => 'Logout',
        'password_changed' => 'Password diganti',
        'password_reset' => 'Password di-reset',
        'account_created' => 'Akun dibuat',
        'account_locked' => 'Akun dikunci',
        'account_unlocked' => 'Akun dibuka',
        'account_deactivated' => 'Akun dinonaktifkan',
        'account_activated' => 'Akun diaktifkan',
    ],
];
