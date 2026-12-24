<?php

declare(strict_types=1);

return [
    'title' => 'Pengguna',
    'subtitle' => 'Kelola akun, peran, dan unit kerja pengguna.',
    'empty_title' => 'Tidak ada pengguna yang cocok.',
    'locked_until' => 'Terkunci sementara hingga :time',
    'must_change_password' => 'Wajib ganti password',

    'status' => [
        'active' => 'Aktif',
        'locked' => 'Dikunci',
        'inactive' => 'Nonaktif',
    ],

    'roles' => [
        'super-admin' => 'Super Admin',
        'risk-admin' => 'Risk Admin',
        'risk-owner' => 'Risk Owner',
        'risk-officer' => 'Risk Officer / Risk Champion',
        'direksi' => 'Direksi',
        'dewan-pengawas' => 'Dewan Pengawas',
        'spi' => 'SPI',
        'ketua-tim-mr' => 'Ketua Tim MR',
    ],

    'fields' => [
        'name' => 'Nama lengkap',
        'username' => 'Username',
        'email' => 'Email',
        'roles' => 'Peran',
        'org_units' => 'Unit kerja',
        'status' => 'Status',
        'last_login' => 'Login terakhir',
        'actions' => 'Aksi',
    ],

    'filters' => [
        'search' => 'Cari nama, username, atau email',
        'all_status' => 'Semua status',
        'all_roles' => 'Semua peran',
    ],

    'help' => [
        'username' => 'Huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
        'no_org_units' => 'Belum ada unit kerja. Unit kerja dikelola di menu Data Master.',
        'initial_password' => 'Password awal dibuat otomatis dan ditampilkan sekali setelah disimpan.',
    ],

    'actions' => [
        'create' => 'Tambah pengguna',
        'edit' => 'Ubah pengguna',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'close' => 'Tutup',
        'reset_password' => 'Reset password',
        'lock' => 'Kunci akun',
        'unlock' => 'Buka kunci',
        'deactivate' => 'Nonaktifkan',
        'activate' => 'Aktifkan kembali',
    ],

    'confirm' => [
        'reset_password' => 'Reset password :name? Password lama tidak berlaku lagi dan sesi aktifnya akan berakhir.',
        'lock' => 'Kunci akun :name? Pengguna tidak dapat login sampai akun dibuka kembali.',
        'deactivate' => 'Nonaktifkan akun :name?',
    ],

    'credentials' => [
        'title' => 'Kredensial pengguna',
        'intro' => 'Serahkan kredensial berikut kepada :name.',
        'warning' => 'Password hanya ditampilkan sekali. Pengguna wajib menggantinya saat login pertama.',
        'done' => 'Sudah dicatat',
    ],

    'flash' => [
        'updated' => 'Data pengguna disimpan.',
        'status_changed' => 'Status akun :name diperbarui.',
    ],
];
