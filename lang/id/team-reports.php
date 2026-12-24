<?php

declare(strict_types=1);

return [
    'title' => 'Laporan Tim MR',
    'subtitle' => 'Laporan manajemen risiko bulanan, triwulanan, dan tahunan untuk Direktur. Isi laporan tidak berubah setelah diterbitkan.',
    'empty' => 'Belum ada laporan Tim MR.',

    'types' => [
        'monthly' => 'Laporan Manajemen Risiko Bulanan',
        'quarterly' => 'Laporan Manajemen Risiko',
        'annual' => 'Laporan Tahunan Manajemen Risiko',
    ],

    'status' => [
        'draft' => 'Draft',
        'published' => 'Diterbitkan',
    ],

    'fields' => [
        'report' => 'Laporan',
        'type' => 'Jenis laporan',
        'period' => 'Periode',
        'due' => 'Batas penerbitan',
        'published' => 'Diterbitkan',
        'scans' => 'Hasil pindai',
        'status' => 'Status',
        'decisions' => 'Keputusan yang diminta',
        'program_achievements' => 'Capaian program manajemen risiko',
        'maturity_result' => 'Hasil penilaian maturitas',
        'recommendation_followup' => 'Tindak lanjut rekomendasi',
        'appetite_proposal' => 'Usulan selera risiko tahun berikutnya',
    ],

    'form' => [
        'new' => 'Buat laporan',
        'new_help' => 'Bulan terakhir setiap triwulan tidak ada dalam pilihan bulanan karena sudah tercakup laporan triwulanan.',
        'no_periods' => 'Semua periode sudah memiliki laporan.',
        'choose_period' => 'Pilih periode',
        'narrative' => 'Isian Tim MR',
        'narrative_help' => 'Wajib diisi sebelum laporan diterbitkan. Tulis "Tidak ada" bila memang tidak ada keputusan yang diminta.',
        'per_risk' => 'Keputusan per risiko teratas',
        'per_risk_help' => 'Opsional. Tampil di kolom terakhir tabel sepuluh risiko teratas.',
    ],

    'actions' => [
        'create' => 'Buat laporan',
        'save' => 'Simpan isian',
        'publish' => 'Terbitkan',
        'pdf' => 'Unduh PDF',
        'xlsx' => 'Unduh Excel',
    ],

    'confirm' => [
        'publish' => 'Terbitkan laporan ini? Isinya dibekukan dan tidak dapat diubah atau dihapus. Pastikan isian terakhir sudah disimpan.',
        'delete' => 'Hapus draft laporan ini?',
    ],

    'flash' => [
        'created' => 'Draft laporan dibuat.',
        'saved' => 'Isian laporan disimpan.',
        'published' => 'Laporan diterbitkan. Cetak PDF, minta tanda tangan, lalu unggah hasil pindainya.',
        'deleted' => 'Draft laporan dihapus.',
    ],

    'errors' => [
        'exists' => 'Laporan untuk periode ini sudah ada.',
        'incomplete' => 'Laporan belum dapat diterbitkan. Lengkapi: :fields.',
        'cannot_publish' => 'Laporan sudah diterbitkan atau periodenya belum berakhir.',
    ],

    'scan' => [
        'title' => 'Hasil pindai bertanda tangan',
        'help' => 'Unggah laporan yang sudah ditandatangani. Unggahan tidak mengubah isi laporan. PDF, JPG, atau PNG; maksimal 10 MB.',
    ],

    'late' => 'Terlambat',
    'due_on' => 'Batas penerbitan :date',
    'not_ended' => 'Periode belum berakhir. Laporan dapat disiapkan sekarang dan diterbitkan setelah periodenya berakhir.',
    'published_note' => 'Isi laporan ini dibekukan saat diterbitkan. Perubahan data sesudahnya tidak ikut masuk.',
    'attachments' => 'Lampiran',
    'attachments_help' => 'Isi lengkap lampiran ada di PDF dan Excel.',
    'rows' => ':count baris',
    'draft_banner' => 'DRAFT: belum diterbitkan. Angka masih dapat berubah.',
    'not_filled' => 'Belum diisi',
    'not_assessed' => 'Belum dinilai pada periode ini',
    'new_risk' => 'Risiko baru',
    'company_map' => 'Peta risiko Perusahaan',
    'full_list' => ':title (daftar lengkap)',

    'meta' => [
        'active' => 'Jumlah risiko aktif',
        'above' => 'Di atas selera',
        'late' => 'Unit terlambat',
        'basis' => 'Dasar penilaian',
        'data' => 'Status data',
        'data_value' => 'Hanya data yang disetujui; status mitigasi dan KRI per :date',
        'published' => 'Diterbitkan',
    ],

    'sections' => [
        'summary' => 'Ringkasan',
        'top_risks' => 'Sepuluh risiko teratas',
        'above_appetite' => 'Risiko di atas selera dan status mitigasinya',
        'kris' => 'KRI kuning dan merah',
        'mitigations' => 'Mitigasi At Risk dan Overdue',
        'incidents' => 'Insiden dan kerugian',
        'changes' => 'Risiko baru dan perubahan level',
        'acceptances' => 'Penerimaan risiko yang disetujui',
        'closed' => 'Risiko yang ditutup',
        'approvals' => 'Daftar persetujuan',
    ],

    'summary' => [
        'mitigation' => 'Mitigasi On Track / At Risk / Overdue',
        'completed' => ':count rencana aksi selesai pada periode ini.',
        'kri' => 'KRI kuning / merah',
        'kri_basis' => 'Dihitung dari nilai terakhir setiap KRI.',
        'incidents' => 'Insiden dan kerugian bersih',
        'incidents_basis' => 'Insiden terverifikasi menurut tanggal kejadian.',
        'movements' => 'Risiko baru / diterima / ditutup',
        'movements_basis' => 'Menurut tanggal persetujuan atau penutupan pada periode ini.',
    ],

    'columns' => [
        'part' => 'Bagian',
        'explanation' => 'Penjelasan singkat',
        'previous_quarterly' => 'Besaran triwulan lalu',
        'previous_annual' => 'Besaran tahun lalu',
        'current' => 'Besaran sekarang',
        'mitigation' => 'Mitigasi dan status',
        'action' => 'Tindakan',
        'change' => 'Perubahan',
        'decided_by' => 'Diputuskan',
        'data_type' => 'Jenis data',
        'account' => 'Nama akun',
        'role' => 'Peran',
        'decision' => 'Keputusan',
        'time' => 'Waktu',
    ],

    'notes' => [
        'unapproved' => 'Belum disetujui sehingga tidak dihitung: :list.',
        'other_matrix' => ':count risiko dinilai dengan matriks lain dan tidak ikut diperingkat; peringkat memakai :name.',
        'acceptances' => 'Penerimaan risiko tingkat Tinggi dan Sangat Tinggi dilaporkan kepada Dewan Pengawas melalui laporan ini.',
        'approvals' => 'Disalin dari riwayat persetujuan di aplikasi. Pendapat Ketua Tim MR ikut dicantumkan dan bukan persetujuan.',
        'more' => ':count baris lainnya ada di lampiran.',
    ],
];
