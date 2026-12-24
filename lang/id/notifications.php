<?php

declare(strict_types=1);

return [
    'title' => 'Notifikasi',
    'subtitle' => 'Tugas, tenggat, dan peringatan KRI untuk Anda.',
    'empty' => 'Belum ada notifikasi.',
    'unread_marker' => '(belum dibaca)',

    'bell' => [
        'none' => 'Notifikasi',
        'unread' => '{1} Notifikasi, :count belum dibaca|[2,*] Notifikasi, :count belum dibaca',
    ],

    'filters' => [
        'label' => 'Tampilkan',
        'all' => 'Semua notifikasi',
        'unread' => 'Belum dibaca (:count)',
    ],

    'actions' => [
        'mark_read' => 'Tandai dibaca',
        'mark_all' => 'Tandai semua dibaca',
    ],

    'mail' => [
        'greeting' => 'Yth. :name,',
        'open' => 'Buka di aplikasi',
        'salutation' => 'Salam, :app',
    ],

    'workflow' => [
        'comment' => 'Komentar: ":comment"',
        'awaiting' => [
            'title' => ':type menunggu persetujuan Anda',
            'body' => ':actor mengajukan :type ":title" untuk Anda setujui.',
        ],
        'approved' => [
            'title' => ':type disetujui',
            'body' => ':actor menyetujui :type ":title".',
        ],
        'returned' => [
            'title' => ':type dikembalikan',
            'body' => ':actor mengembalikan :type ":title" untuk diperbaiki.',
        ],
        'escalated' => [
            'title' => ':type menunggu lebih dari :days hari kerja',
            'body' => ':type ":title" di :unit belum diputuskan lebih dari :days hari kerja. Approver saat ini: :approvers.',
        ],
        'rejected' => [
            'title' => ':type ditolak',
            'body' => ':actor menolak :type ":title".',
        ],
    ],

    'kri_breach' => [
        'title' => 'KRI :kri pada :risk berstatus :status',
        'body' => ':kri pada risiko :risk periode :period bernilai :value (:status). Batas Kuning :yellow, batas Merah :red.',
    ],

    'kri_missing' => [
        'title' => 'Nilai KRI :kri pada :risk belum dicatat',
        'body' => 'Nilai :kri pada risiko :risk untuk periode :period belum dicatat.',
    ],

    'treatment_due' => [
        'due_title' => '{0} Rencana mitigasi :risk jatuh tempo hari ini|{1} Rencana mitigasi :risk jatuh tempo besok|[2,*] Rencana mitigasi :risk jatuh tempo :days hari lagi',
        'due_body' => '{0} Rencana mitigasi ":title" jatuh tempo hari ini (:date). Progres terverifikasi :progress%.|{1} Rencana mitigasi ":title" jatuh tempo besok (:date). Progres terverifikasi :progress%.|[2,*] Rencana mitigasi ":title" jatuh tempo :date, :days hari lagi. Progres terverifikasi :progress%.',
        'overdue_title' => 'Rencana mitigasi :risk melewati tenggat',
        'overdue_body' => 'Rencana mitigasi ":title" melewati tenggat :date sejak :days hari lalu. Progres terverifikasi :progress%. Perbarui progres atau ajukan perpanjangan tenggat.',
    ],

    'acceptance_opinion' => [
        'title' => 'Penerimaan risiko :risk menunggu pendapat Anda',
        'body' => 'Penerimaan risiko :risk sudah disetujui Risk Owner. Berikan pendapat sebelum Direksi memutuskan.',
        'unassigned_title' => 'Belum ada pemberi pendapat untuk penerimaan risiko :risk',
        'unassigned_body' => 'Penerimaan risiko :risk menunggu pendapat Tim MR, tetapi belum ada yang berhak memberikannya. Tunjuk anggota pengganti di Data Master, Tim MR.',
    ],

    'acceptance_expiry' => [
        'due_title' => 'Masa berlaku penerimaan risiko :risk segera habis',
        'due_body' => 'Penerimaan risiko :risk berlaku sampai :date (:days hari lagi). Tinjau risikonya, lalu ajukan penerimaan baru atau susun rencana mitigasi.',
        'expired_title' => 'Masa berlaku penerimaan risiko :risk sudah habis',
        'expired_body' => 'Penerimaan risiko :risk berakhir :date, :days hari lalu, dan tidak lagi menutup selisih terhadap selera risiko. Ajukan penerimaan baru atau susun rencana mitigasi.',
    ],

    'incident_escalated' => [
        'title' => 'Eskalasi insiden :code: kerugian :loss',
        'body' => 'Insiden :code ":title" di :unit mencatat kerugian aktual :loss, mencapai ambang eskalasi :threshold. Status laporan: :status.',
    ],

    'command' => [
        'treatments' => 'Pengingat mitigasi terkirim ke :count penerima.',
        'acceptances' => 'Pengingat masa berlaku penerimaan risiko terkirim ke :count penerima.',
        'kri' => 'Pengingat nilai KRI terkirim ke :count penerima.',
        'escalated' => 'Eskalasi approval terkirim ke :count penerima.',
        'scheduled_reports' => 'Laporan terjadwal diminta untuk :count jadwal.',
    ],
    'report_scheduled' => [
        'title' => 'Laporan terjadwal: :type',
        'body' => 'Laporan :type (:format) sesuai jadwal Anda sudah dibuat dan dilampirkan di email ini. File juga tersedia di halaman Laporan selama :days hari.',
    ],
    'report_ready' => [
        'title' => 'Laporan siap diunduh: :type',
        'body' => 'Laporan :type (:format) yang Anda minta sudah selesai dibuat. File tersedia di halaman Laporan selama :days hari.',
    ],
];
