@include('errors._halaman', [
    'kode' => 403,
    'ikon' => 'lock',
    'judul' => 'Halaman ini khusus pengurus',
    'pesan' => 'Bagian ini hanya bisa dibuka oleh pengurus (admin/marbot) yang sudah masuk. Bapak/Ibu belum punya akses ke halaman ini.',
    'langkah' => [
        'Kalau merasa seharusnya punya akses, minta pengurus menaikkan peran akun Anda.',
        'Untuk informasi publik (kas, zakat, kurban, agenda) tidak perlu masuk, langsung dari beranda.',
        'Butuh bantuan? Hubungi pengurus lewat tombol di bawah.',
    ],
])
