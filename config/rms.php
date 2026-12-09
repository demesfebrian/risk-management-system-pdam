<?php

declare(strict_types=1);

return [

    // Nilai bawaan identitas organisasi (OSR-09); Risk Admin dapat menimpanya dari Data Master > Identitas.
    'organization' => [
        'name' => env('RMS_ORG_NAME', 'Perumda Air Minum'),
        'short_name' => env('RMS_ORG_SHORT_NAME', 'RMS'),
    ],

    // FR-WF-05: bawaan batas hari kerja sebelum approval yang menggantung dieskalasi; Risk Admin dapat mengubahnya.
    'workflow' => [
        'escalation_days' => 3,
    ],

    // NFR-12: ambang pemeriksaan kesehatan. Queue dianggap macet bila job tertua menunggu lebih lama dari ini;
    // scheduler dianggap mati bila detak terakhirnya lebih lama dari ini.
    'health' => [
        'queue_max_age_minutes' => 15,
        'scheduler_max_age_minutes' => 5,
    ],

    // FR-RR-06: PDF, DOCX, XLSX, dan gambar, maksimal 10 MB per file.
    'attachments' => [
        'disk' => env('RMS_ATTACHMENT_DISK', 'attachments'),
        'max_kilobytes' => 10240,
        'extensions' => ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png'],
        // Tipe isi file (dibaca dari isinya, bukan dari nama) yang sah untuk tiap ekstensi.
        // DOCX/XLSX berupa arsip ZIP dan sebagian versi libmagic hanya mengenalinya sebagai ZIP.
        'content_types' => [
            'pdf' => ['application/pdf'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
        ],
        'max_per_record' => 20,
    ],

    // FR-RR-05: impor register dari template Excel.
    'risk_import' => [
        'max_rows' => 1000,
        'max_kilobytes' => 5120,
        'max_reported_errors' => 200,
    ],

    // FR-RP-05, NFR-01: laporan dibuat queue worker lalu diunduh pembuatnya; file lama dihapus otomatis.
    'reports' => [
        'disk' => env('RMS_REPORT_DISK', 'reports'),
        'retention_days' => 7,
        'max_pending' => 3,
        // FR-RP-07: jumlah jadwal per pengguna dan batas ukuran lampiran email; file lebih besar hanya diunduh dari aplikasi.
        'max_schedules' => 10,
        'max_mail_attachment_bytes' => 10 * 1024 * 1024,
        'kri_trend_periods' => 6,
    ],

    // NFR-07: backup harian disimpan 30 hari dan salinan mingguan 1 tahun (RPO 24 jam); isinya dump database dan
    // file privat (lampiran, logo, foto). Laporan tidak ikut karena dibuat ulang dan dihapus otomatis dalam 7 hari.
    'backup' => [
        'enabled' => (bool) env('RMS_BACKUP_ENABLED', true),
        'disk' => 'backups',
        'file_disks' => ['attachments', 'branding', 'avatars'],
        'daily_retention_days' => 30,
        'weekly_retention_days' => 365,
        // 1 = Senin ... 7 = Minggu (ISO).
        'weekly_day' => 7,
        'time' => env('RMS_BACKUP_TIME', '02:00'),
        'password' => env('RMS_BACKUP_PASSWORD'),
        'mysqldump_binary' => env('RMS_MYSQLDUMP_BINARY', 'mysqldump'),
        'mysql_binary' => env('RMS_MYSQL_BINARY', 'mysql'),
        'timeout_seconds' => 3600,
        // Pemeriksaan kesehatan: backup terbaru yang lebih tua dari ini menurunkan status menjadi degraded.
        'max_age_hours' => 36,
    ],

    // FR-KRI-03: impor nilai KRI dari template Excel.
    'kri_import' => [
        'max_rows' => 1000,
        'max_kilobytes' => 5120,
        'max_reported_errors' => 200,
    ],

];
