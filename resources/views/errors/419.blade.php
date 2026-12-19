@include('errors._halaman', [
    'kode' => 419,
    'ikon' => 'history_toggle_off',
    'judul' => 'Halaman terlalu lama dibuka',
    'pesan' => 'Demi keamanan, formulir hanya berlaku beberapa saat. Sesi Bapak/Ibu sudah kedaluwarsa, jadi kiriman tadi belum tersimpan.',
    'langkah' => [
        'Muat ulang halaman ini (tarik ke bawah / tekan tombol muat ulang).',
        'Isi dan kirim lagi formulirnya, tidak ada biaya/entri ganda.',
        'Kalau berulang terus, hubungi pengurus lewat tombol di bawah.',
    ],
])
