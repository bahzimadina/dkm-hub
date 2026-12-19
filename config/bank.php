<?php

/*
|--------------------------------------------------------------------------
| Daftar Bank (integrasi rekening)
|--------------------------------------------------------------------------
| Dipakai dua tempat:
|  1. Pengaturan Sistem → Profil Masjid: dropdown bank + validasi nomor rekening
|     (jumlah digit khas tiap bank) dan pembentukan teks rekening resmi.
|  2. Menu Dompet (Kas): dropdown bank pada form dompet/rekening.
|
| `digit` = panjang nomor rekening yang lazim (dipakai sebagai PERINGATAN, bukan
| penolakan keras — beberapa bank punya varian panjang).
*/

return [

    'daftar' => [
        'SEABANK' => ['nama' => 'SEABANK (Bank SeaBank Indonesia)', 'digit' => 12, 'singkat' => 'SEABANK'],
        'BSI'     => ['nama' => 'Bank Syariah Indonesia (BSI)', 'digit' => 10, 'singkat' => 'BSI'],
        'MANDIRI' => ['nama' => 'Bank Mandiri', 'digit' => 13, 'singkat' => 'Mandiri'],
        'BRI'     => ['nama' => 'Bank Rakyat Indonesia (BRI)', 'digit' => 15, 'singkat' => 'BRI'],
        'BNI'     => ['nama' => 'Bank Negara Indonesia (BNI)', 'digit' => 10, 'singkat' => 'BNI'],
        'BCA'     => ['nama' => 'Bank Central Asia (BCA)', 'digit' => 10, 'singkat' => 'BCA'],
        'BCA_SYARIAH' => ['nama' => 'BCA Syariah', 'digit' => 10, 'singkat' => 'BCA Syariah'],
        'MEGA'    => ['nama' => 'Bank Mega', 'digit' => 13, 'singkat' => 'Mega'],
        'MEGA_SYARIAH' => ['nama' => 'Bank Mega Syariah', 'digit' => 13, 'singkat' => 'Mega Syariah'],
        'CIMB'    => ['nama' => 'CIMB Niaga', 'digit' => 13, 'singkat' => 'CIMB Niaga'],
        'PERMATA' => ['nama' => 'Bank Permata', 'digit' => 13, 'singkat' => 'Permata'],
        'DANAMON' => ['nama' => 'Bank Danamon', 'digit' => 10, 'singkat' => 'Danamon'],
        'PANIN'   => ['nama' => 'Panin Bank', 'digit' => 10, 'singkat' => 'Panin'],
        'BJB'     => ['nama' => 'Bank BJB', 'digit' => 13, 'singkat' => 'BJB'],
        'BJB_SYARIAH' => ['nama' => 'Bank BJB Syariah', 'digit' => 13, 'singkat' => 'BJB Syariah'],
        'MUAMALAT' => ['nama' => 'Bank Muamalat', 'digit' => 13, 'singkat' => 'Muamalat'],
        'MAYBANK' => ['nama' => 'Maybank Indonesia', 'digit' => 13, 'singkat' => 'Maybank'],
        'OCBC'    => ['nama' => 'OCBC Indonesia', 'digit' => 13, 'singkat' => 'OCBC'],
        'BTN'     => ['nama' => 'Bank Tabungan Negara (BTN)', 'digit' => 13, 'singkat' => 'BTN'],
        'OTHERS'  => ['nama' => 'Bank lain / lainnya', 'digit' => 0, 'singkat' => 'Lainnya'],
    ],

];
