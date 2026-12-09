<?php

declare(strict_types=1);

return [
    'title' => 'Delegasi Approval',
    'subtitle' => 'Serahkan wewenang approval sementara kepada Risk Owner lain selama cuti atau dinas.',
    'help' => 'Selama periode berlaku, penerima dapat menyetujui, mengembalikan, atau menolak data yang menunggu Anda, dan dapat melihat data unit Anda. Anda tetap dapat bertindak. Penerima tidak dapat menyetujui data buatannya sendiri.',
    'empty' => 'Belum ada delegasi.',

    'fields' => [
        'delegator' => 'Pemberi',
        'delegate' => 'Penerima',
        'period' => 'Periode',
        'starts_on' => 'Mulai',
        'ends_on' => 'Sampai',
        'reason' => 'Alasan',
        'status' => 'Status',
    ],

    'status' => [
        'active' => 'Berlaku',
        'scheduled' => 'Terjadwal',
        'ended' => 'Selesai',
        'revoked' => 'Dicabut',
    ],

    'actions' => [
        'create' => 'Buat delegasi',
        'save' => 'Simpan delegasi',
        'revoke' => 'Cabut',
    ],
    'select_delegate' => 'Pilih penerima',
    'mine' => 'Anda',
    'confirm_revoke' => 'Cabut delegasi ini? Penerima langsung kehilangan wewenangnya.',

    'errors' => [
        'self' => 'Delegasi tidak dapat diberikan kepada diri sendiri.',
        'not_approver' => 'Penerima harus pengguna aktif yang memiliki hak approval.',
        'past' => 'Tanggal mulai tidak boleh sebelum hari ini.',
        'overlap' => 'Sudah ada delegasi kepada penerima ini pada periode yang tumpang tindih.',
    ],

    'flash' => [
        'created' => 'Delegasi disimpan.',
        'revoked' => 'Delegasi dicabut.',
    ],
];
