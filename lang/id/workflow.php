<?php

declare(strict_types=1);

return [
    'title' => 'Persetujuan',
    'approver' => 'Approver: :name',
    'no_actions' => 'Tidak ada aksi persetujuan yang dapat Anda lakukan pada status ini.',
    'self_approval' => 'Anda membuat atau mengajukan data ini sehingga tidak dapat menyetujui, mengembalikan, atau menolaknya.',

    'actions' => [
        'submit' => 'Ajukan',
        'approve' => 'Setujui',
        'return' => 'Kembalikan',
        'reject' => 'Tolak',
        'revise' => 'Revisi',
    ],

    'comment' => 'Komentar',
    'comment_help' => 'Wajib untuk Kembalikan, Tolak, dan Revisi. Maksimal 2.000 karakter.',

    'confirm' => [
        'submit' => 'Ajukan data ini ke approver? Data tidak dapat diubah selama menunggu persetujuan.',
        'approve' => 'Setujui data ini?',
        'return' => 'Kembalikan data ini ke maker untuk diperbaiki?',
        'reject' => 'Tolak data ini? Penolakan bersifat final dan data tidak dapat diajukan lagi.',
        'revise' => 'Buka revisi atas data yang sudah disetujui? Data kembali menjadi Draft dan harus disetujui ulang.',
    ],

    'history' => [
        'title' => 'Riwayat persetujuan',
        'empty' => 'Belum pernah diajukan.',
    ],

    'flash' => [
        'submit' => 'Data diajukan ke approver.',
        'approve' => 'Data disetujui.',
        'forwarded' => 'Disetujui dan diteruskan ke approver tahap berikutnya.',
        'return' => 'Data dikembalikan ke maker.',
        'reject' => 'Data ditolak.',
        'revise' => 'Revisi dibuka. Data kembali menjadi Draft.',
    ],

    'errors' => [
        'comment_required' => 'Isi komentar untuk aksi ini.',
        'stale' => 'Status data sudah berubah. Muat ulang halaman lalu coba lagi.',
        'period_closed' => 'Periode penilaian sudah ditutup sehingga data tidak dapat diproses.',
        'self_approval' => 'Maker tidak dapat memproses persetujuan atas data yang ia buat atau ajukan sendiri.',
    ],

    'inbox' => [
        'title' => 'Kotak Tugas',
        'subtitle' => 'Data yang menunggu tindakan Anda.',
        'awaiting' => 'Menunggu persetujuan Anda',
        'opinions' => 'Menunggu pendapat Anda',
        'returned' => 'Dikembalikan untuk diperbaiki',
        'empty' => 'Tidak ada data yang menunggu tindakan Anda.',
        'type' => 'Jenis',
        'item' => 'Data',
        'unit' => 'Unit kerja',
        'since' => 'Sejak',
        'types' => [
            'risk_context' => 'Konteks Risiko',
            'risk' => 'Risiko',
            'risk_assessment' => 'Penilaian',
            'risk_treatment' => 'Rencana mitigasi',
            'treatment_progress_update' => 'Progres mitigasi',
            'treatment_extension' => 'Perpanjangan tenggat',
            'risk_kri' => 'KRI risiko',
            'incident' => 'Insiden',
        ],
    ],
];
