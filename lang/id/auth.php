<?php

declare(strict_types=1);

return [
    'failed' => 'Username atau password salah.',
    'password' => 'Password yang dimasukkan salah.',
    'throttle' => 'Terlalu banyak percobaan login. Coba lagi dalam :seconds detik.',
    'locked_out' => 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam :minutes menit atau hubungi Super Admin.',
    'account_locked' => 'Akun Anda dikunci. Hubungi Super Admin.',
    'account_inactive' => 'Akun Anda tidak aktif. Hubungi Super Admin.',
    'password_changed' => 'Password berhasil diganti.',
    'logout' => 'Keluar',
    'show_password' => 'Tampilkan password',

    'fields' => [
        'username' => 'Username',
        'password' => 'Password',
        'current_password' => 'Password saat ini',
        'new_password' => 'Password baru',
        'password_confirmation' => 'Ulangi password baru',
    ],

    'login' => [
        'title' => 'Masuk',
        'subtitle' => 'Gunakan username dan password yang diberikan Super Admin.',
        'submit' => 'Masuk',
        'help' => 'Lupa password atau akun terkunci? Hubungi Super Admin untuk reset.',
    ],

    'change_password' => [
        'title' => 'Ganti Password',
        'subtitle' => 'Perbarui password akun Anda.',
        'reason_first_login' => 'Anda masuk dengan password awal. Ganti password sebelum melanjutkan.',
        'reason_expired' => 'Password Anda sudah berumur lebih dari 90 hari. Ganti password sebelum melanjutkan.',
        'rules' => 'Minimal 12 karakter dan berbeda dari password saat ini.',
        'submit' => 'Simpan password',
    ],

    'profile' => [
        'title' => 'Profil Saya',
        'subtitle' => 'Foto profil tampil di menu akun dan sidebar. Tanpa foto, aplikasi menampilkan inisial berwarna dari nama Anda.',
        'menu' => 'Profil saya',
        'account' => 'Akun',
        'fields' => ['photo' => 'Foto profil', 'name' => 'Nama', 'username' => 'Username', 'email' => 'Email'],
        'help' => 'PNG atau JPG, maksimal :max KB. Hanya Super Admin yang dapat mengubah nama dan username.',
        'save' => 'Simpan foto',
        'remove' => 'Hapus foto',
        'confirm_remove' => 'Foto profil akan dihapus dan diganti inisial berwarna.',
        'flash' => ['saved' => 'Foto profil diperbarui.', 'removed' => 'Foto profil dihapus.'],
    ],
];
