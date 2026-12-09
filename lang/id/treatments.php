<?php

declare(strict_types=1);

return [
    'title' => 'Rencana Mitigasi',
    'subtitle' => 'Rencana aksi mitigasi risiko dan pemantauan progresnya.',
    'form_subtitle' => 'Rencana baru disimpan sebagai Draft dan dapat diubah sampai diajukan ke Risk Owner.',
    'empty' => 'Belum ada rencana mitigasi yang cocok.',
    'empty_for_risk' => 'Risiko ini belum memiliki rencana mitigasi.',
    'confirm_delete' => 'Hapus rencana mitigasi ini? Hanya rencana yang belum pernah diajukan yang dapat dihapus.',

    'responses' => [
        'avoid' => 'Hindari',
        'reduce' => 'Kurangi',
        'transfer' => 'Alihkan',
        'accept' => 'Terima',
    ],

    'status' => [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'returned' => 'Dikembalikan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],

    'progress_status' => [
        'on_track' => 'On Track',
        'at_risk' => 'At Risk',
        'overdue' => 'Overdue',
        'completed' => 'Selesai',
    ],

    'fields' => [
        'risk' => 'Risiko',
        'response' => 'Respons risiko',
        'action_plan' => 'Rencana aksi',
        'pic' => 'PIC',
        'start_date' => 'Tanggal mulai',
        'due_date' => 'Tenggat',
        'budget' => 'Anggaran (Rp)',
        'expected_output' => 'Output',
        'progress' => 'Progres',
        'progress_status' => 'Status pemantauan',
        'status' => 'Status persetujuan',
        'completed_at' => 'Tanggal selesai',
        'created_by' => 'Dibuat oleh',
        'note' => 'Catatan progres',
        'evidence' => 'Bukti pendukung',
        'requested_due_date' => 'Tenggat baru',
        'previous_due_date' => 'Tenggat lama',
        'reason' => 'Alasan perpanjangan',
        'acceptance_justification' => 'Justifikasi penerimaan risiko',
    ],

    'help' => [
        'pic' => 'Pengguna aktif di unit risiko, unit induknya, atau sub-unitnya.',
        'no_pic' => 'Belum ada pengguna aktif di unit ini. Minta Super Admin membuat akun PIC terlebih dahulu.',
        'budget' => 'Opsional. Isi angka tanpa titik pemisah ribuan.',
        'progress' => 'Persentase penyelesaian rencana aksi, 0 sampai 100.',
        'evidence' => 'Lampirkan minimal satu bukti sebelum mengajukan. PDF, DOCX, XLSX, JPG, atau PNG; maksimal 10 MB per file.',
        'verified_progress' => 'Progres yang ditampilkan adalah update terakhir yang sudah diverifikasi Risk Owner.',
        'extension' => 'Tenggat baru harus lebih lambat dari tenggat saat ini dan berlaku setelah disetujui Risk Owner.',
        'acceptance_owner' => 'Residual pada penilaian terakhir tidak melebihi risk appetite, sehingga penerimaan risiko cukup disetujui Risk Owner.',
        'acceptance_direksi' => 'Residual pada penilaian terakhir melebihi risk appetite. Penerimaan risiko harus disetujui Risk Owner, kemudian Direksi.',
    ],

    'filters' => [
        'search' => 'Cari kode risiko atau rencana aksi',
        'all_units' => 'Semua unit',
        'all_status' => 'Semua status persetujuan',
        'all_progress' => 'Semua status pemantauan',
    ],

    'actions' => [
        'create' => 'Tambah rencana mitigasi',
        'edit' => 'Ubah rencana mitigasi',
        'save_draft' => 'Simpan draft',
        'add_progress' => 'Buat update progres',
        'request_extension' => 'Ajukan perpanjangan',
        'open' => 'Buka',
    ],

    'acceptance' => [
        'title' => 'Penerimaan risiko',
        'route' => 'Jalur persetujuan',
        'route_owner' => 'Risk Owner',
        'route_direksi' => 'Risk Owner, kemudian Direksi',
    ],

    'progress' => [
        'title' => 'Update progres',
        'title_for' => 'Update progres :progress%',
        'empty' => 'Belum ada update progres.',
        'new' => 'Update progres baru',
        'created' => 'Update progres disimpan sebagai Draft. Lampirkan bukti lalu ajukan ke Risk Owner.',
        'saved' => 'Update progres disimpan.',
        'deleted' => 'Update progres dihapus.',
        'confirm_delete' => 'Hapus update progres ini?',
    ],

    'extensions' => [
        'title' => 'Perpanjangan tenggat',
        'title_for' => 'Perpanjangan tenggat ke :date',
        'empty' => 'Belum ada permintaan perpanjangan.',
        'new' => 'Permintaan perpanjangan baru',
        'created' => 'Permintaan perpanjangan disimpan sebagai Draft. Ajukan ke Risk Owner untuk diproses.',
        'saved' => 'Permintaan perpanjangan disimpan.',
        'deleted' => 'Permintaan perpanjangan dihapus.',
        'confirm_delete' => 'Hapus permintaan perpanjangan ini?',
    ],

    'errors' => [
        'pending_children' => 'Selesaikan dulu update progres atau permintaan perpanjangan yang masih berjalan sebelum membuka revisi.',
        'treatment_not_active' => 'Rencana aksi belum disetujui atau sudah selesai.',
        'evidence_required' => 'Lampirkan minimal satu bukti pendukung sebelum mengajukan update progres.',
        'extension_not_later' => 'Tenggat baru harus lebih lambat dari tenggat saat ini (:date).',
        'start_before_due' => 'Tenggat tidak boleh sebelum tanggal mulai.',
        'pending_progress' => 'Masih ada update progres yang belum selesai diproses.',
        'pending_extension' => 'Masih ada permintaan perpanjangan yang belum selesai diproses.',
    ],

    'flash' => [
        'created' => 'Rencana mitigasi disimpan sebagai Draft.',
        'updated' => 'Rencana mitigasi disimpan.',
        'deleted' => 'Rencana mitigasi dihapus.',
    ],
];
