<?php

declare(strict_types=1);

return [
    'title' => 'Insiden',
    'subtitle' => 'Register insiden dan kerugian (loss event) per unit kerja.',
    'form_subtitle' => 'Laporan disimpan sebagai draf lalu diajukan ke Risk Owner unit untuk diverifikasi.',
    'empty' => 'Belum ada insiden yang sesuai filter.',
    'no_risk' => 'Tidak terkait risiko',
    'confirm_delete' => 'Hapus draf insiden :code?',
    'proposal_notice' => 'Isian diambil dari laporan insiden. Setelah disimpan, risiko baru otomatis ditautkan ke insiden tersebut bila unitnya sama.',

    'status' => [
        'draft' => 'Draf',
        'submitted' => 'Menunggu verifikasi',
        'returned' => 'Dikembalikan',
        'approved' => 'Terverifikasi',
        'rejected' => 'Ditolak',
        'closed' => 'Ditutup',
    ],

    'sections' => [
        'event' => 'Kejadian',
        'disruption' => 'Gangguan layanan',
        'loss' => 'Kerugian',
        'follow_up' => 'Verifikasi dan keterkaitan',
    ],

    'fields' => [
        'code' => 'Kode',
        'title' => 'Judul kejadian',
        'description' => 'Uraian kejadian',
        'cause' => 'Penyebab',
        'location' => 'Lokasi kejadian',
        'immediate_action' => 'Tindakan segera',
        'disruption_hours' => 'Lama gangguan (jam)',
        'affected_customers' => 'Pelanggan terdampak',
        'unit' => 'Unit kerja',
        'type' => 'Jenis kejadian',
        'category' => 'Kategori risiko',
        'risk' => 'Risiko terkait',
        'occurred_at' => 'Tanggal kejadian',
        'occurred_time' => 'Jam kejadian',
        'discovered_at' => 'Tanggal diketahui',
        'potential_loss' => 'Potensi kerugian',
        'actual_loss' => 'Kerugian aktual',
        'recovery_amount' => 'Pemulihan',
        'net_loss' => 'Kerugian bersih',
        'verifier' => 'Verifikator (Risk Owner)',
        'status' => 'Status',
        'created_by' => 'Dilaporkan oleh',
        'closed_at' => 'Ditutup',
        'closing_note' => 'Catatan penutupan',
        'action_description' => 'Tindakan',
        'pic' => 'PIC',
        'due_date' => 'Tenggat',
        'completion_note' => 'Catatan penyelesaian',
    ],

    'help' => [
        'code' => 'Kode insiden dibuat otomatis dari unit dan tahun diketahui.',
        'description' => 'Jangan menulis nama orang yang diduga bersalah.',
        'location' => 'Opsional. Mis. nama jalan, desa, atau instalasi.',
        'occurred_time' => 'Opsional. Kosongkan bila jamnya tidak diketahui.',
        'immediate_action' => 'Opsional. Tindakan yang sudah dilakukan saat kejadian.',
        'disruption' => 'Kosongkan bila layanan tidak terganggu. Jam boleh memakai koma desimal, mis. 2,5.',
        'unit' => 'Unit tempat kejadian. Satu insiden dicatat pada satu unit.',
        'loss' => 'Dalam rupiah. Boleh memakai titik ribuan dan koma desimal, mis. 1.500.000,50. Kosongkan bila nol. Kerugian bersih = kerugian aktual − pemulihan.',
        'verifier' => 'Risk Owner unit ini atau unit induknya. Pelapor tidak dapat memverifikasi laporannya sendiri.',
        'no_verifier' => 'Belum ada Risk Owner aktif selain Anda untuk unit ini. Hubungi Risk Admin.',
        'risk' => 'Opsional. Hanya risiko di unit yang sama yang dapat dipilih.',
    ],

    'filters' => [
        'search' => 'Cari kode atau judul',
        'all_units' => 'Semua unit',
        'all_types' => 'Semua jenis',
        'all_status' => 'Semua status',
    ],

    'actions' => [
        'create' => 'Laporkan insiden',
        'edit' => 'Ubah laporan insiden',
        'save_draft' => 'Simpan draf',
        'propose_risk' => 'Usulkan risiko baru',
        'add_action' => 'Tambah tindakan',
        'complete_action' => 'Tandai selesai',
        'close' => 'Tutup insiden',
    ],

    'corrective' => [
        'title' => 'Tindakan korektif',
        'empty' => 'Belum ada tindakan korektif.',
        'after_approval' => 'Tindakan korektif dicatat setelah laporan diverifikasi.',
        'new' => 'Tindakan baru',
        'edit' => 'Ubah tindakan',
        'open' => 'Berjalan',
        'overdue' => 'Terlambat',
        'done' => 'Selesai',
        'completed_on' => 'selesai',
        'confirm_delete' => 'Hapus tindakan korektif ini?',
    ],

    'close' => [
        'title' => 'Penutupan',
        'help' => 'Insiden dapat ditutup setelah semua tindakan korektif selesai. Insiden yang ditutup tidak dapat dibuka lagi.',
        'confirm' => 'Tutup insiden ini? Tindakan ini tidak dapat dibatalkan.',
    ],

    'attachments' => [
        'title' => 'Bukti pendukung',
        'help' => 'Foto, berita acara, atau dokumen lain. Dapat diubah selama laporan masih draf atau dikembalikan.',
    ],

    'for_risk' => [
        'title' => 'Insiden terkait',
        'empty' => 'Belum ada insiden yang ditautkan ke risiko ini.',
    ],

    'errors' => [
        'amount' => 'Format nominal tidak valid. Contoh: 1.500.000 atau 1500000,50.',
        'future_time' => 'Jam kejadian tidak boleh melewati waktu sekarang.',
        'recovery_exceeds_actual' => 'Pemulihan tidak boleh melebihi kerugian aktual.',
        'open_actions' => 'Masih ada tindakan korektif yang belum selesai.',
        'stale' => 'Data insiden sudah berubah. Muat ulang halaman lalu coba lagi.',
    ],

    'flash' => [
        'created' => 'Insiden :code disimpan sebagai draf.',
        'updated' => 'Insiden :code diperbarui.',
        'deleted' => 'Insiden :code dihapus.',
        'action_added' => 'Tindakan korektif ditambahkan.',
        'action_updated' => 'Tindakan korektif diperbarui.',
        'action_deleted' => 'Tindakan korektif dihapus.',
        'action_completed' => 'Tindakan korektif ditandai selesai.',
        'closed' => 'Insiden ditutup.',
    ],

    'escalation' => [
        'title' => 'Eskalasi insiden',
        'subtitle' => 'Ambang kerugian yang memicu eskalasi insiden ke Direksi dan Risk Admin.',
        'threshold' => 'Ambang kerugian aktual',
        'current' => 'Ambang saat ini',
        'disabled' => 'Tidak aktif',
        'updated_at' => 'Terakhir diubah',
        'count' => 'Insiden yang sudah dieskalasi',
        'help' => 'Dalam rupiah, mis. 100.000.000. Kosongkan untuk menonaktifkan eskalasi.',
        'how_title' => 'Cara kerja',
        'how' => 'Saat laporan insiden diajukan atau diajukan ulang dan kerugian aktualnya (sebelum pemulihan) mencapai ambang, Direksi dan Risk Admin menerima notifikasi in-app dan email. Setiap insiden hanya dieskalasi sekali. Perubahan ambang tidak berlaku surut untuk insiden yang sudah diajukan.',
        'badge' => 'Dieskalasi :date',
        'short' => 'Dieskalasi',
        'filter_label' => 'Eskalasi',
        'filter_all' => 'Semua insiden',
        'filter_only' => 'Hanya yang dieskalasi',
        'errors' => [
            'positive' => 'Ambang harus lebih dari nol, atau kosongkan untuk menonaktifkan.',
        ],
        'flash' => [
            'saved' => 'Ambang eskalasi disimpan.',
            'disabled' => 'Eskalasi insiden dinonaktifkan.',
        ],
    ],

    'types' => [
        'title' => 'Jenis kejadian',
        'subtitle' => 'Klasifikasi jenis kejadian untuk laporan insiden.',
        'search' => 'Cari kode atau nama',
        'empty' => 'Belum ada jenis kejadian.',
        'used' => 'Dipakai',
        'confirm_delete' => 'Hapus jenis kejadian :name?',
        'in_use' => 'Jenis kejadian :name sudah dipakai insiden. Nonaktifkan saja.',
        'help_inactive' => 'Jenis nonaktif tidak bisa dipilih pada laporan baru.',
        'fields' => [
            'code' => 'Kode',
            'name' => 'Nama',
            'description' => 'Deskripsi',
        ],
        'actions' => [
            'create' => 'Tambah jenis',
            'edit' => 'Ubah jenis kejadian',
        ],
        'flash' => [
            'created' => 'Jenis kejadian ditambahkan.',
            'updated' => 'Jenis kejadian diperbarui.',
            'deleted' => 'Jenis kejadian :name dihapus.',
        ],
    ],
];
