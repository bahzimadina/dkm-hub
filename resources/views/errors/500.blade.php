@include('errors._halaman', [
    'kode' => 500,
    'ikon' => 'error_outline',
    'judul' => 'Ada gangguan sebentar',
    'pesan' => 'Sistem sedang kesulitan memuat halaman ini. Data yang sudah tercatat aman, silakan coba lagi beberapa saat lagi.',
    'langkah' => [
        'Tunggu ±1 menit, lalu muat ulang halaman ini.',
        'Kalau sedang mengirim formulir zakat/kurban, coba ulang setelah halaman terbuka normal.',
        'Masih bermasalah? Hubungi pengurus lewat tombol di bawah.',
    ],
])
