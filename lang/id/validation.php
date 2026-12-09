<?php

declare(strict_types=1);

// Hanya kunci yang dipakai form kata sandi; kunci lain jatuh ke bahasa cadangan.
return [
    'current_password' => 'Password saat ini salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'different' => ':attribute dan :other harus berbeda.',
    'required' => ':attribute wajib diisi.',
    'password' => [
        'min' => ':attribute minimal :min karakter.',
        'max' => ':attribute maksimal :max karakter.',
    ],
];
