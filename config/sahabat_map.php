<?php

/**
 * Peta migrasi SAHABAT → DKM Hub (dibuat otomatis 2026-09-21).
 *
 * `kategori_ke_kode_akun` TIDAK ditebak: diambil dari akun yang benar-benar dipakai
 * sumber untuk kategori itu (field `accountId` pada dokumen Firestore) — kunci
 * berformat "<arah>|<kategori>". 62 kategori sumber → 43 akun COA sumber, yang
 * diimpor lebih dulu ke tabel `kas_akuns` (lihat ImportSahabatService).
 *
 * `fallback_akun_tanpa_id` dipakai hanya untuk 8 baris sumber yang tidak
 * punya accountId sama sekali (agar impor tidak berhenti karena akun kosong).
 *
 * `alias_kategori` menyatukan label yang menunjuk akun yang sama supaya laporan
 * DKM Hub tidak menampilkan puluhan variasi tulisan.
 *
 * Sumber peta mentah + bukti: ~/qa/sahabat-data/peta_final.json
 */

return [

    'sumber' => [
        'project'  => 'studio-808328902-6aade',
        'situs'    => 'https://admin.alhikmah-pcv.org',
        'diekspor' => '2026-09-21',
        'tabel_staging' => 'migrasi_sahabat_',
    ],

    // Penanda baris hasil migrasi supaya bisa disaring/dibatalkan tanpa menyentuh data lain.
    'sumber_kas' => 'migrasi_sahabat',

    // Kategori sumber yang berarti PERPINDAHAN UANG ANTAR DOMPET SENDIRI (bukan pendapatan/beban).
    'kategori_internal' => [
        'Transfer Antar Rekening',
        'Transfer Antar Rekening DKM',
    ],

    'kategori_ke_kode_akun' => [
        'pemasukan|Beban Kegiatan Dakwah (Kajian Tabligh Akbar Honor Penceramah)' => '5220',
        'pemasukan|Beban Pemeliharaan & Perawatan' => '5130',
        'pemasukan|DONASI' => '4.2000',
        'pemasukan|Donasi' => '4.2000',
        'pemasukan|Donasi Khusus' => '4260',
        'pemasukan|Donasi RT' => '4.1100',
        'pemasukan|Donasi Takjil' => '4110',
        'pemasukan|FIDYAH' => '5.7500',
        'pemasukan|INFAQ' => '5.7200',
        'pemasukan|INFAQ & SADAQAH' => '5.7200',
        'pemasukan|Infaq' => '4.1100',
        'pemasukan|Infaq Kotak Amal Jumat' => '4110',
        'pemasukan|Kas dan Setara Kas' => '1.1100',
        'pemasukan|Pendapatan Jasa Keuangan Syariah' => '4150',
        'pemasukan|Pendapatan Rutin' => '4.1100',
        'pemasukan|Pendapatan Tidak Rutin / Donasi' => '4.2000',
        'pemasukan|Pendapatan Zakat, Infaq, Shodaqoh (ZIS)' => '4.4000',
        'pemasukan|Penerimaan Qurban' => '4261',
        'pemasukan|Penerimaan Santunan Anak Yatim & Dhuafa' => '5320',
        'pemasukan|Penerimaan Zakat Fitrah' => '4210',
        'pemasukan|Program Donasi Khusus (Ramadhan Kurban dll)' => '4260',
        'pemasukan|SALDO AWAL' => '0',
        'pemasukan|Transfer Antar Rekening DKM' => '1121',
        'pemasukan|ZAKAT FITRAH' => '5.7100',
        'pemasukan|ZAKAT MAL' => '5.7300',
        'pemasukan|ZIS' => '4110',
        'pemasukan|infak-sedekah' => '0',
        'pemasukan|kotak-jumat' => '0',
        'pengeluaran|ADMINISTRASI' => '5160',
        'pengeluaran|ATK & Administrasi Kesekretariatan' => '5140',
        'pengeluaran|Beban Kegiatan Dakwah' => '5220',
        'pengeluaran|Beban Kegiatan Dakwah & Keagamaan' => '5.2000',
        'pengeluaran|Beban Kegiatan Dakwah (Honor Penceramah)' => '5220',
        'pengeluaran|Beban Kegiatan Dakwah (Kajian Tabligh Akbar Honor Penceramah)' => '5220',
        'pengeluaran|Beban Operasional & Pemeliharaan' => '5.1000',
        'pengeluaran|Beban Pemeliharaan & Perawatan' => '5130',
        'pengeluaran|Beban Penyaluran Zakat, Infaq, Shodaqoh (ZIS)' => '5.4000',
        'pengeluaran|Belanja Konsumsi Kegiatan' => '5230',
        'pengeluaran|Belanja Konsumsi Kegiatan (Takjil dll)' => '5230',
        'pengeluaran|Biaya Admin Bank' => '5160',
        'pengeluaran|Biaya Tak Terduga' => '5150',
        'pengeluaran|Biaya Transfer' => '5170',
        'pengeluaran|Insentif Marbot & Petugas Kebersihan' => '5112',
        'pengeluaran|KEGIATAN' => '5.1000',
        'pengeluaran|Kas dan Setara Kas' => '1.1101',
        'pengeluaran|Listrik & Operational' => '5120',
        'pengeluaran|Listrik Air dan Internet' => '5120',
        'pengeluaran|OPERASIONAL' => '5170',
        'pengeluaran|OPERATIONAL' => '5120',
        'pengeluaran|Operational Qurban' => '5331',
        'pengeluaran|Pembelihan Hewan Qurban' => '5330',
        'pengeluaran|Pemeliharaan Masjid' => '5221',
        'pengeluaran|Penyaluran Santunan Anak Yatim & Dhuafa' => '5321',
        'pengeluaran|Penyaluran Sedekah' => '5311',
        'pengeluaran|Penyaluran Zakat Fitrah' => '5310',
        'pengeluaran|Perlengkapan Kurban' => '1133',
        'pengeluaran|RENOVASI' => '5221',
        'pengeluaran|Santunan Anak Yatim & Dhuafa' => '5320',
        'pengeluaran|Transfer Antar Rekening' => '1122',
        'pengeluaran|Transfer Antar Rekening DKM' => '1121',
        'pengeluaran|Upah Tenaga Kerja Bangunan' => '5340',
        'pengeluaran|sosial' => '5.4000',
    ],

    'fallback_akun_tanpa_id' => [
        'pemasukan|Lainnya' => '4.2000',
        'pengeluaran|Belanja Konsumsi Kegiatan' => '5230',
        'pengeluaran|Belanja Paket Santunan' => '5321',
        'pengeluaran|Belanja Perlengkapan' => '5.6000',
        'pengeluaran|Lainnya' => '5150',
        'pengeluaran|OPERATIONAL' => '5120',
        'pengeluaran|Penyaluran Santunan Anak Yatim & Dhuafa' => '5321',
        'pengeluaran|Transportasi' => '5.1000',
    ],

    'alias_kategori' => [
        'Beban Kegiatan Dakwah (Honor Penceramah)' => 'Beban Kegiatan Dakwah',
        'Beban Kegiatan Dakwah (Kajian Tabligh Akbar Honor Penceramah)' => 'Beban Kegiatan Dakwah',
        'Beban Operasional & Pemeliharaan' => 'KEGIATAN',
        'Beban Penyaluran Zakat, Infaq, Shodaqoh (ZIS)' => 'sosial',
        'Belanja Konsumsi Kegiatan (Takjil dll)' => 'Belanja Konsumsi Kegiatan',
        'Biaya Admin Bank' => 'ADMINISTRASI',
        'Biaya Transfer' => 'OPERASIONAL',
        'Donasi' => 'DONASI',
        'Donasi RT' => 'Infaq',
        'Donasi Takjil' => 'ZIS',
        'INFAQ & SADAQAH' => 'INFAQ',
        'Infaq Kotak Amal Jumat' => 'ZIS',
        'Listrik & Operational' => 'OPERATIONAL',
        'Listrik Air dan Internet' => 'OPERATIONAL',
        'Pemeliharaan Masjid' => 'RENOVASI',
        'Pendapatan Rutin' => 'Infaq',
        'Pendapatan Tidak Rutin / Donasi' => 'DONASI',
        'Penerimaan Santunan Anak Yatim & Dhuafa' => 'Santunan Anak Yatim & Dhuafa',
        'Program Donasi Khusus (Ramadhan Kurban dll)' => 'Donasi Khusus',
        'infak-sedekah' => 'SALDO AWAL',
        'kotak-jumat' => 'SALDO AWAL',
    ],

    // Pemetaan collection activities (40) → tabel events DKM Hub (keputusan owner 2026-09-21).
    'activities_ke_events' => [
        'jenis_default'    => 'Kegiatan',
        'tampil_di_publik' => true,
        'catatan'          => 'name→nama, date→tanggal_mulai, description→deskripsi, budget→disimpan di deskripsi',
    ],

    // Pemetaan rekening sumber → kas_dompet (nomor "0"/CASH = dompet tunai).
    'rekening_ke_dompet' => [
        '0'             => ['nama' => 'Kas Tunai Sahabat',        'tipe_akun' => 'tunai'],
        'CASH'          => ['nama' => 'Kas Tunai Sahabat',        'tipe_akun' => 'tunai'],
        '1320566336633' => ['nama' => 'Bank Mandiri (Operasional DKM)', 'tipe_akun' => 'rekening'],
        '1990009917'    => ['nama' => '(BSI) Masjid Al-Hikmah PCV',     'tipe_akun' => 'rekening'],
        '7743543577'    => ['nama' => '(BSI) Al-Hikmah PCV Masjid',     'tipe_akun' => 'rekening'],
    ],
];
