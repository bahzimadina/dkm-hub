@php
    // F-404-1 (audit UI): tampilkan pesan khusus dari abort(404, '...') kalau ada
    // (mis. "Pendaftaran Kurban sedang tidak tersedia"), bukan cuma pesan generik
    // "halaman tidak ditemukan" yang bikin jemaah kira web rusak padahal memang
    // fiturnya belum dibuka. Tetap jaga jangan sampai bocor pesan teknis internal
    // (nama model Eloquent, SQL, dsb) kalau 404-nya berasal dari routing biasa.
    $pesanDefault = 'Alamat yang Bapak/Ibu buka tidak ada atau sudah dipindahkan. Tenang, tidak ada data yang hilang.';
    $pesanKhusus = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $bocorTeknis = $pesanKhusus === ''
        || str_contains($pesanKhusus, 'App\\Models')
        || str_contains($pesanKhusus, 'Illuminate\\')
        || str_contains($pesanKhusus, 'SQLSTATE')
        || str_contains($pesanKhusus, 'No query results');
@endphp
@include('errors._halaman', [
    'kode' => 404,
    'ikon' => 'search_off',
    'judul' => 'Halaman tidak ditemukan',
    'pesan' => $bocorTeknis ? $pesanDefault : $pesanKhusus,
    'langkah' => [
        'Periksa kembali tautan/QR yang dipakai (mungkin ada huruf yang kurang).',
        'Coba mulai dari beranda, lalu pilih layanan yang dituju.',
        'Kalau tautan ini dikirim pengurus, minta tautan terbarunya ya.',
    ],
])
