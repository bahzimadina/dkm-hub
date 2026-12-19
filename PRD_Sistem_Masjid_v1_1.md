# Product Requirements Document (PRD)
## DKM Hub — Sistem Manajemen Masjid

---

## 1. Informasi Dokumen

| Item | Keterangan |
|---|---|
| Nama Produk | DKM Hub (Sistem Manajemen Masjid) |
| Versi Dokumen | 1.0 |
| Tanggal | 12 Agustus 2026 |
| Status Dokumen | Draft |
| Penyusun | Business Analyst / Product Analyst |

---

## 2. Ringkasan Produk

DKM Hub adalah platform manajemen digital berbasis web yang dirancang khusus untuk mempermudah tata kelola operasional, transparansi keuangan, serta aktivitas keagamaan di lingkungan masjid. Platform ini terintegrasi dua arah dengan WhatsApp untuk mendukung input data operasional oleh Marbot, layanan informasi otomatis bagi jemaah, verifikasi otomatis bukti transfer pembayaran, manajemen distribusi hewan kurban secara presisi, dan penyebaran pengingat kegiatan keagamaan secara berkala.

Cakupan awal produk terdiri dari 7 modul utama: Modul Jumatan, Modul Zakat & Infak Transfer, Modul Manajemen Kas & Keuangan, Modul Kurban/Idul Adha, Modul Reminder Event & Kalender Hijriah, Modul Integrasi WhatsApp & Layanan Otomatis, serta Modul Administrasi & Manajemen Pengguna.

---

## 3. Latar Belakang

Pengelolaan masjid selama ini menghadapi tantangan dalam hal transparansi laporan keuangan (infak, kas, zakat, dan kurban) serta beban kerja manual Marbot dan Pengurus DKM dalam mencatat transaksi dan memverifikasi bukti transfer pembayaran. Produk ini dirancang untuk menjembatani kebutuhan tersebut melalui otomatisasi pencatatan kas, verifikasi otomatis bukti transfer, kalkulasi presisi distribusi daging kurban, serta penyebaran informasi/pengingat kegiatan keagamaan yang konsisten kepada jemaah melalui WhatsApp.

---

## 4. Tujuan Produk

- Menyediakan laporan infak, kas, zakat, dan kurban yang akurat, otomatis, dan terpublikasi secara real-time kepada jemaah.
- Mengurangi beban kerja manual Marbot dan Pengurus DKM melalui input data via WhatsApp/Web dan verifikasi otomatis bukti transfer bank.
- Mengelola alokasi hak daging shohibul qurban serta kalkulasi otomatis distribusi daging untuk fakir miskin dan dhuafa secara presisi (kg/gram).
- Memastikan jemaah mendapatkan pengingat otomatis terkait agenda ibadah mingguan, bulanan, dan momen hari besar Islam.

---

## 5. Tujuan Bisnis

- Meningkatkan kepercayaan jemaah terhadap pengelolaan dana masjid melalui transparansi laporan keuangan secara real-time.
- Meningkatkan efisiensi operasional Pengurus DKM dan Marbot dengan mengurangi proses pencatatan dan verifikasi transaksi secara manual.
- Meningkatkan akurasi dan kecepatan proses verifikasi pembayaran zakat/infak melalui transfer bank (target proses < 3 detik).
- Meningkatkan ketepatan distribusi daging kurban kepada mustahik (fakir miskin dan dhuafa) yang berhak menerima.
- Meningkatkan keterlibatan dan kepatuhan ibadah jemaah melalui pengingat kegiatan keagamaan yang konsisten via WhatsApp.

---

## 6. Scope

### In Scope

- Modul Jumatan (jadwal petugas, rekap infak Jumat, auto-generate flyer).
- Modul Zakat & Infak Transfer (pencatatan zakat, kalkulator zakat, permintaan pembayaran transfer, verifikasi otomatis bukti transfer, kuitansi digital otomatis).
- Modul Manajemen Kas & Keuangan (laporan pemasukan/pengeluaran, auto-entry kas, visualisasi grafik keuangan, audit trail & rekonsiliasi).
- Modul Kurban/Idul Adha (master jenis hewan & alokasi, pendaftaran shohibul qurban, permintaan bagian daging, kalkulasi distribusi mustahik, data penerima & tracking distribusi).
- Modul Reminder Event & Kalender Hijriah (broadcast pengingat Jumatan, hari besar Islam, dan Ramadhan).
- Modul Integrasi WhatsApp & Layanan Otomatis (input data via WA, layanan tanya jawab otomatis, manajemen antrean broadcast).
- **Assumption Requirement:** Modul Administrasi & Manajemen Pengguna — disimpulkan langsung dari kebutuhan Role-Based Access Control (RBAC) dan hak akses CRUD penuh Super Admin/DKM yang dinyatakan dalam dokumen sumber.

### Out of Scope

- Aplikasi mobile native (Android/iOS) — sistem diakses melalui web responsif dan WhatsApp, sesuai kebutuhan non-fungsional "Usability & Mobile First" pada dokumen sumber yang mengindikasikan akses berbasis web, bukan aplikasi native.
- **[NEEDS CLARIFICATION]** Modul donasi/program masjid di luar zakat, infak, dan kurban (misalnya wakaf atau donasi pembangunan) tidak dijelaskan dalam dokumen sumber sehingga tidak termasuk dalam cakupan versi ini.

---

## 7. Stakeholder

| Stakeholder | Tanggung Jawab |
|---|---|
| **Super Admin / DKM** | Pengelola penuh seluruh sistem dan kebijakan masjid: CRUD seluruh modul, manajemen pengguna (akun Marbot), override manual terhadap hasil validasi otomatis, serta konfigurasi integrasi WhatsApp Gateway dan layanan verifikasi otomatis. |
| **Marbot** | Petugas operasional harian di lapangan: input cepat data kas via WhatsApp/Web, memicu broadcast event, memperbarui status penimbangan/distribusi daging kurban, dan melakukan approval terhadap transaksi yang ditandai anomali. |
| **Jemaah / Publik** | Warga sekitar dan publik umum: mengakses dashboard transparansi kas (view-only), melihat jadwal Jumatan, melihat katalog kurban, mengajukan permintaan bagian daging shohibul qurban, serta melakukan pembayaran zakat/infak melalui WhatsApp/Web. |

---

## 8. User Persona

### Persona 1 — Super Admin / DKM

| Atribut | Deskripsi |
|---|---|
| Nama | Ust. Fajar, Pengurus DKM |
| Peran | Pengelola penuh sistem dan kebijakan masjid |
| Tujuan | Memastikan seluruh data operasional dan keuangan masjid terkelola secara akurat, transparan, dan dapat dipertanggungjawabkan kepada jemaah |
| Perilaku | Meninjau laporan kas dan grafik keuangan secara berkala, mengelola data master (jenis hewan kurban, kategori transaksi), meninjau ulang (override) transaksi yang divalidasi otomatis bila diperlukan, serta mengatur konfigurasi integrasi sistem |
| Titik Frustrasi | Proses pencatatan dan verifikasi manual yang memakan waktu serta rawan kesalahan, sebagaimana menjadi latar belakang kebutuhan otomatisasi pada dokumen sumber |

### Persona 2 — Marbot

| Atribut | Deskripsi |
|---|---|
| Nama | Bang Dedi, Petugas Marbot |
| Peran | Petugas operasional harian di lapangan |
| Tujuan | Mencatat transaksi kas dan memperbarui status kegiatan (distribusi kurban, infak Jumat) secepat dan semudah mungkin tanpa harus selalu berada di depan komputer |
| Perilaku | Menginput data kas melalui WhatsApp saat di lapangan, memperbarui status penimbangan/distribusi daging kurban, memicu broadcast pengingat kegiatan |
| Titik Frustrasi | Pencatatan manual di lapangan yang lambat dan berisiko human error, sebagaimana menjadi latar belakang kebutuhan input cepat via WhatsApp pada dokumen sumber |

### Persona 3 — Jemaah / Publik

| Atribut | Deskripsi |
|---|---|
| Nama | Bu Sari, Jemaah Warga Sekitar |
| Peran | Warga sekitar yang mengikuti kegiatan dan membayar zakat/infak melalui masjid |
| Tujuan | Membayar zakat/infak dengan mudah, memastikan pembayarannya tervalidasi, serta memantau transparansi penggunaan dana masjid |
| Perilaku | Melihat dashboard transparansi kas, mengajukan pembayaran zakat/infak via WhatsApp/Web, mengunggah bukti transfer, mendaftar sebagai shohibul qurban dan memilih opsi bagian daging |
| Titik Frustrasi | Kekhawatiran terhadap transparansi pengelolaan dana masjid, sebagaimana menjadi latar belakang tujuan produk untuk meningkatkan kepercayaan jemaah melalui laporan real-time |

---

## 9. User Journey

### Alur Utama — Pembayaran Zakat/Infak via Transfer (Jemaah)

```
Jemaah
  │  (buka dashboard transparansi / menu pembayaran)
  ▼
Pilih Jenis Pembayaran (Zakat Fitrah / Zakat Maal / Infak)
  │
  ▼
Ajukan Pembayaran via Transfer (Web/WhatsApp)
  │  (lihat Modul Zakat & Infak Transfer)
  ▼
Sistem Mengirim Nomor Rekening Resmi DKM + Kode Unik (3 digit)
  │
  ▼
Jemaah Melakukan Transfer & Mengunggah Bukti Transfer
  │
  ▼
Verifikasi Otomatis Bukti Transfer (nominal, rekening, waktu, no. referensi, keaslian visual)
  │
  ▼
Transaksi Tervalidasi → Otomatis Masuk ke Kas Utama
  │
  ▼
Kuitansi Digital Terkirim Otomatis via WhatsApp
```

### Alur Pendukung

- **Alur Marbot (Operasional Harian):** Marbot menerima broadcast tugas/pengingat → menginput data kas via WhatsApp atau Web → sistem memproses input menjadi data terstruktur → Marbot memperbarui status penimbangan/distribusi daging kurban di lapangan (lihat Modul Kurban/Idul Adha).
- **Alur Kurban (Jemaah):** Jemaah mendaftar sebagai shohibul qurban → memilih jenis hewan → melakukan pembayaran (cash/transfer) → memilih opsi bagian daging → sistem mencatat data pequrban dan kelompok → sistem menghitung distribusi mustahik secara otomatis setelah data penimbangan tersedia.
- **Alur Reminder:** Sistem secara terjadwal mengirimkan broadcast WhatsApp pengingat kegiatan (Jumatan, hari besar Islam, Ramadhan) kepada jemaah tanpa perlu tindakan manual dari Pengurus (lihat Modul Reminder Event & Kalender Hijriah).

---

## 10. Functional Requirements

### Modul: Jumatan

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-JUM-01 | Kelola Jadwal Petugas Jumatan | Super Admin/DKM dapat menambah, mengubah, dan menghapus data petugas Jumatan (Imam, Khatib/Penceramah, Muazin, Bilal) beserta foto dan kontak | Super Admin | High | Admin dapat membuka halaman jadwal petugas Jumatan; admin dapat menambah/mengubah/menghapus data petugas; sistem menampilkan pesan konfirmasi setelah data berhasil disimpan; data yang tersimpan muncul pada daftar jadwal |
| FR-JUM-02 | Lihat Jadwal Petugas Jumatan | Jemaah dapat melihat jadwal petugas Jumatan pada minggu berjalan | Jemaah | Medium | Dashboard menampilkan nama, jabatan, dan foto petugas Jumatan untuk minggu berjalan |
| FR-JUM-03 | Rekap Infak Jumatan | Sistem mencatat dan merekapitulasi perolehan infak mingguan (tunai dan transfer) khusus ibadah Shalat Jumat | Marbot, Super Admin | High | Marbot dapat menginput data infak Jumat via Web/WhatsApp; total infak per minggu terhitung otomatis; data rekap tersimpan dan tampil pada Laporan Kas (FR-KAS-01) |
| FR-JUM-04 | Auto-Generate Flyer Jadwal Jumat | Sistem menghasilkan flyer/poster jadwal Jumat secara otomatis dalam format gambar/PDF untuk dibagikan ke grup WhatsApp | Super Admin, Marbot | Medium | Aksi "Buat Flyer" menghasilkan file gambar/PDF berisi jadwal petugas Jumat minggu terkait dan siap diunduh/dibagikan |

### Modul: Zakat & Infak Transfer

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-ZKT-01 | Pencatatan Zakat Fitrah & Maal | Sistem mencatat pembayaran zakat per jiwa/keluarga dalam bentuk nominal tunai atau berat beras (kg) | Marbot, Super Admin | High | Pengguna dapat menambah data zakat baru, memilih jenis zakat (fitrah/maal), menginput nominal atau berat; data tersimpan dan tampil pada daftar zakat |
| FR-ZKT-02 | Kalkulator Zakat Otomatis | Sistem menghitung konversi berat beras ke nilai rupiah atau kalkulasi nisab zakat maal | Jemaah, Marbot | Medium | Input berat beras atau nilai harta menghasilkan nominal zakat sesuai ketentuan konversi/nisab yang berlaku pada sistem |
| FR-ZKT-03 | Permintaan Pembayaran Transfer | Sistem otomatis mengirimkan nomor rekening resmi DKM beserta kode unik 3 digit saat jemaah mengajukan pembayaran via transfer melalui WhatsApp/Web | Jemaah | High | Pengajuan pembayaran transfer menampilkan/mengirimkan nomor rekening resmi DKM dan kode unik pembayaran; kode unik berbeda untuk setiap transaksi yang sedang aktif |
| FR-ZKT-04 | Verifikasi Otomatis Bukti Transfer | Sistem melakukan verifikasi otomatis terhadap foto/screenshot bukti transfer yang diunggah pengguna, meliputi pengecekan nominal, rekening tujuan, waktu transaksi, nomor referensi (anti-klaim ganda), dan indikasi manipulasi visual | Jemaah (unggah), Sistem (verifikasi) | High | Unggahan bukti transfer diproses sistem dalam waktu kurang dari 3 detik; sistem menampilkan status verifikasi (valid/tidak valid) beserta alasan bila tidak valid; transaksi dengan nomor referensi yang sudah pernah digunakan otomatis ditolak |
| FR-ZKT-05 | Kuitansi Digital Otomatis | Sistem menerbitkan kuitansi digital (PDF) secara otomatis dan mengirimkannya ke WhatsApp jemaah setelah transaksi transfer dinyatakan valid | Sistem | High | Kuitansi PDF memuat nominal, tanggal, jenis pembayaran, dan nomor transaksi; kuitansi terkirim otomatis ke WhatsApp jemaah setelah verifikasi berhasil |
| FR-ZKT-06 | Override Manual Hasil Validasi | Super Admin/DKM dapat meninjau ulang dan mengubah status transaksi yang telah divalidasi otomatis (approve/reject manual) | Super Admin | Medium | Admin dapat membuka daftar transaksi hasil verifikasi otomatis; admin dapat mengubah status transaksi disertai catatan; perubahan status tercatat pada audit trail (FR-KAS-04) |

### Modul: Manajemen Kas & Keuangan

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-KAS-01 | Laporan Pemasukan & Pengeluaran | Sistem mencatat transaksi kas harian dan mingguan, termasuk rekapan harian Jumat | Super Admin, Marbot | High | Pengguna dapat menambah entri kas dengan kategori pemasukan/pengeluaran; laporan menampilkan rekap harian dan mingguan termasuk rekap infak Jumat |
| FR-KAS-02 | Auto-Entry Kas dari Zakat/Infak | Transaksi infak Jumat serta zakat/infak transfer yang telah terverifikasi otomatis langsung tercatat ke saldo Kas Utama | Sistem | High | Setiap transaksi yang dinyatakan valid menambah saldo Kas Utama secara real-time tanpa memerlukan input manual ganda |
| FR-KAS-03 | Visualisasi Grafik Keuangan | Sistem menampilkan grafik interaktif untuk analisis tren pemasukan vs pengeluaran | Super Admin | Medium | Dashboard menampilkan grafik yang dapat difilter berdasarkan periode (harian/mingguan/bulanan) |
| FR-KAS-04 | Audit Trail & Rekonsiliasi | Sistem menyimpan lampiran foto bukti nota pengeluaran dan mencatat riwayat perbandingan hasil validasi otomatis dengan validasi manual | Super Admin, Marbot | Medium | Setiap transaksi pengeluaran dapat dilampiri foto nota; setiap perubahan status transaksi (termasuk override manual) tercatat pada log audit trail beserta waktu dan pelaku perubahan |

### Modul: Kurban / Idul Adha

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-KRB-01 | Master Jenis Hewan & Alokasi | Super Admin dapat mengelola katalog jenis hewan kurban (Kambing/Domba, Sapi, Unta) beserta patokan harga dan aturan alokasi (1 Sapi = 7 orang, 1 Kambing = 1 orang) | Super Admin | High | Admin dapat menambah/mengubah/menghapus jenis hewan beserta harga; aturan alokasi otomatis diterapkan saat pendaftaran shohibul qurban |
| FR-KRB-02 | Pendaftaran Shohibul Qurban | Jemaah dapat mendaftar sebagai shohibul qurban melalui Web/WhatsApp dengan memilih jenis hewan dan mencatat status pembayaran | Jemaah | High | Form pendaftaran menampilkan jenis hewan beserta harga; pendaftaran tersimpan dengan status pembayaran (cash/transfer) |
| FR-KRB-03 | Permintaan Bagian Daging Shohibul Qurban | Pequrban dapat memilih opsi bagian daging yang diambil (misal 1/3 bagian, paha depan, organ dalam, atau diserahkan penuh ke DKM) | Jemaah | High | Pequrban dapat memilih salah satu opsi bagian daging pada saat atau setelah pendaftaran; pilihan tersimpan dan terhubung dengan data pequrban terkait |
| FR-KRB-04 | Data Shohibul Qurban & Pengelompokan | Sistem mencatat nama pequrban, jenis hewan, status pembayaran, opsi bagian daging, dan nomor kelompok | Super Admin, Marbot | High | Admin dapat melihat dan mengelola daftar pequrban yang terkelompok; data dapat difilter berdasarkan kelompok dan jenis hewan |
| FR-KRB-05 | Kalkulasi Otomatis Distribusi Mustahik | Sistem menghitung otomatis total daging bersih (setelah dikurangi total permintaan shohibul qurban) dan membaginya secara presisi (kg/gram) berdasarkan jumlah mustahik yang terdata | Sistem | High | Setelah data berat total daging dan permintaan shohibul qurban diinput, sistem menghasilkan angka pembagian per penerima dalam satuan kg/gram; total distribusi tidak melebihi total daging bersih yang tersedia |
| FR-KRB-06 | Data Penerima (Mustahik) | Super Admin/Marbot dapat mengelola data penerima kupon daging kurban serta mencetak barcode/QR kupon | Super Admin, Marbot | High | Admin dapat menambah/mengubah/menghapus data mustahik; sistem mencetak barcode/QR kupon untuk setiap mustahik terdaftar |
| FR-KRB-07 | Tracking Distribusi Daging | Marbot dapat memperbarui status serah-terima daging kurban di lapangan melalui pemindaian barcode/QR kupon | Marbot | Medium | Pemindaian kupon mengubah status distribusi menjadi "diterima"; sistem menampilkan progres jumlah kupon yang sudah/belum terdistribusi |

### Modul: Reminder Event & Kalender Hijriah

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-RMD-01 | Pengingat Rutin Jumatan | Sistem mengirimkan broadcast WhatsApp otomatis pengingat Jumatan H-1 dan pada Jumat pagi | Sistem → Jemaah | High | Broadcast terkirim otomatis sesuai jadwal (H-1 dan pagi hari Jumat) ke grup/nomor WhatsApp terdaftar |
| FR-RMD-02 | Pengingat Hari Besar Islam | Sistem mengirimkan broadcast otomatis untuk Idul Fitri, Idul Adha, dan Tahun Baru Islam 1 Muharram | Sistem → Jemaah | High | Broadcast terkirim otomatis pada tanggal yang telah ditentukan sesuai kalender Hijriah |
| FR-RMD-03 | Pengingat Ramadhan | Sistem mengirimkan broadcast otomatis untuk hari pertama Ramadhan & Tarawih, serta 7 hari terakhir Ramadhan (Iktikaf, Zakat Fitrah, Lailatul Qadar) | Sistem → Jemaah | High | Broadcast terkirim otomatis sesuai jadwal masing-masing momen Ramadhan yang ditentukan |
| FR-RMD-04 | Kelola Jadwal Reminder | Super Admin dapat mengatur atau menonaktifkan jadwal pengingat | Super Admin | Medium | Admin dapat mengaktifkan/menonaktifkan setiap jenis pengingat serta mengubah waktu pengiriman |

### Modul: Integrasi WhatsApp & Layanan Otomatis

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-WA-01 | Input Data via WhatsApp | Marbot dapat menginput data kas/transaksi melalui pesan teks WhatsApp | Marbot | High | Pesan teks yang dikirim Marbot diproses sistem menjadi data terstruktur pada database; sistem membalas pesan konfirmasi bahwa data telah tersimpan |
| FR-WA-02 | Layanan Tanya Jawab Otomatis | Sistem menjawab pertanyaan umum jemaah melalui WhatsApp terkait jadwal ibadah, informasi rekening, status permintaan bagian daging kurban, dan kuitansi | Jemaah | Medium | Pertanyaan jemaah pada topik yang didukung mendapat balasan otomatis yang relevan dalam waktu wajar. **[NEEDS CLARIFICATION: mekanisme eskalasi pertanyaan yang tidak dapat dijawab otomatis ke Marbot/Pengurus tidak dijelaskan pada dokumen sumber]** |
| FR-WA-03 | Manajemen Antrean Pesan Broadcast | Sistem mengelola pengiriman pesan broadcast massal menggunakan antrean pesan (rate-limiting) untuk mencegah risiko nomor WhatsApp terblokir | Sistem | High | Pengiriman broadcast massal dilakukan bertahap sesuai batas kecepatan (rate-limit) yang ditentukan; tidak terjadi pemblokiran nomor WhatsApp Gateway akibat pengiriman massal |

### Modul: Administrasi & Manajemen Pengguna

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-ADM-01 | Manajemen Pengguna | Super Admin/DKM dapat menambah, mengubah, dan menghapus akun Marbot serta mengatur hak aksesnya | Super Admin | High | Admin dapat melakukan tambah/ubah/hapus akun pengguna; perubahan hak akses berlaku langsung pada fitur yang dapat diakses pengguna terkait |
| FR-ADM-02 | Konfigurasi Integrasi Pihak Ketiga | Super Admin dapat mengatur konfigurasi koneksi WhatsApp Gateway dan layanan verifikasi otomatis bukti transfer | Super Admin | High | Admin dapat mengubah pengaturan koneksi integrasi tanpa memerlukan perubahan kode; perubahan konfigurasi tersimpan dan langsung berlaku pada sistem |
| FR-ADM-03 | CRUD Seluruh Modul | Super Admin/DKM memiliki akses penuh untuk mengelola seluruh data pada semua modul (Jumatan, Zakat/Infak, Kas, Kurban, Reminder) | Super Admin | High | Admin dapat melakukan tambah/ubah/hapus data pada setiap modul sistem sesuai hak aksesnya |

---

## 11. Non Functional Requirements

| Kategori | Ketentuan |
|---|---|
| **Security** | Sistem menerapkan Role-Based Access Control (RBAC) sesuai hak akses masing-masing peran, enkripsi SSL/TLS untuk seluruh komunikasi data, serta proteksi terhadap kredensial/API Key layanan pihak ketiga (WhatsApp Gateway dan layanan verifikasi otomatis). |
| **Usability & Mobile First** | Antarmuka web bersifat responsif dan dioptimalkan untuk diakses dari perangkat mobile, khususnya oleh Marbot di lapangan dan jemaah. |
| **Reliability & Anti-Ban** | WhatsApp Gateway dilengkapi sistem antrean pesan (message queue dengan rate-limiting) untuk mencegah risiko nomor WhatsApp terblokir saat pengiriman broadcast massal. |
| **Performance & Accuracy** | Proses verifikasi otomatis bukti transfer selesai dalam waktu kurang dari 3 detik; kalkulasi distribusi bobot daging kurban akurat hingga tingkat gram. |
| **Availability** | **[NEEDS CLARIFICATION]** Target ketersediaan sistem (uptime) tidak dijelaskan secara eksplisit pada dokumen sumber. |
| **Scalability** | **[NEEDS CLARIFICATION]** Batas kapasitas pengguna, transaksi, atau volume broadcast yang harus didukung sistem tidak dijelaskan secara eksplisit pada dokumen sumber. |
| **Technical Stack** | Backend sistem dibangun menggunakan framework **F3 (Fat-Free Framework)**. |
| **Query Performance** | Seluruh query database wajib menghindari **N+1 query problem**; pengambilan data relasional (mis. transaksi, shohibul qurban, mustahik) wajib menggunakan eager loading/preloading agar jumlah query tetap efisien saat data bertambah. |

---

## 12. Business Rules

| # | Aturan Bisnis | Kategori |
|---|---|---|
| 1 | Nominal pada bukti transfer harus sesuai persis dengan nilai janji bayar, termasuk kode unik pembayaran apabila digunakan. | Confirmed Requirement |
| 2 | Rekening tujuan pada bukti transfer wajib sesuai dengan nomor rekening resmi DKM Masjid. | Confirmed Requirement |
| 3 | Waktu transaksi pada bukti transfer tidak boleh lebih awal dari waktu pendaftaran transaksi, untuk mencegah penggunaan struk lama. | Confirmed Requirement |
| 4 | Nomor referensi transaksi harus unik; transaksi dengan nomor referensi yang sudah pernah tercatat otomatis ditolak sistem (anti-klaim ganda). | Confirmed Requirement |
| 5 | Bukti transfer yang menunjukkan indikasi manipulasi visual (anomali layout, font, atau tanda editing) ditandai tidak valid oleh sistem. | Confirmed Requirement |
| 6 | Alokasi hewan kurban mengikuti ketentuan baku: 1 ekor Sapi setara 7 orang, 1 ekor Kambing/Domba setara 1 orang. | Confirmed Requirement |
| 7 | Jumlah daging yang didistribusikan kepada mustahik dihitung dari total daging bersih dikurangi total permintaan bagian shohibul qurban, dibagi jumlah mustahik yang terdata. | Confirmed Requirement |
| 8 | Super Admin/DKM dapat melakukan override manual terhadap hasil validasi otomatis transaksi transfer. | Confirmed Requirement |
| 9 | Jemaah/Publik hanya memiliki akses lihat (view-only) pada dashboard transparansi, kecuali untuk aksi pembayaran zakat/infak dan pengajuan permintaan bagian daging kurban. | **Assumption Requirement** |
| 10 | Seluruh transaksi transfer wajib melalui proses verifikasi terlebih dahulu sebelum dinyatakan valid dan tercatat ke Kas Utama. | Confirmed Requirement |

---

## 13. Data Requirements

| Entitas | Atribut Utama |
|---|---|
| **User/Akun (Super Admin, Marbot)** | Nama, kontak, peran (role), hak akses |
| **Petugas Jumatan** | Nama, jabatan (Imam/Khatib/Muazin/Bilal), foto, kontak |
| **Infak Jumat** | Tanggal, jumlah tunai, jumlah transfer, total mingguan |
| **Zakat** | Jenis (fitrah/maal), nama jiwa/keluarga, nominal atau berat beras, tanggal |
| **Transaksi Transfer** | ID transaksi, nominal, kode unik, rekening tujuan, waktu transaksi, nomor referensi, status verifikasi |
| **Kuitansi Digital** | Nomor kuitansi, nominal, jenis pembayaran, tanggal terbit, tautan file PDF |
| **Kas/Transaksi Keuangan** | Tanggal, kategori (pemasukan/pengeluaran), nominal, keterangan, lampiran nota, status audit |
| **Jenis Hewan Kurban** | Nama jenis (Kambing/Domba, Sapi, Unta), harga, kapasitas alokasi orang |
| **Shohibul Qurban** | Nama pequrban, jenis hewan, status pembayaran, opsi bagian daging, nomor kelompok |
| **Data Mustahik** | Nama penerima, alamat/data identitas, status penerimaan kupon, kode barcode/QR |
| **Jadwal Reminder** | Jenis pengingat, tanggal/waktu kirim, status aktif/nonaktif, isi pesan |

---

## 14. Catatan Klarifikasi (Needs Clarification)

Item berikut memerlukan konfirmasi lebih lanjut dari Product Owner/Tim DKM karena tidak dijelaskan secara eksplisit maupun tidak dapat disimpulkan langsung dari dokumen sumber:

- Mekanisme autentikasi/login untuk Jemaah — apakah Jemaah wajib melakukan registrasi akun formal atau cukup diidentifikasi melalui nomor WhatsApp saat melakukan pembayaran atau permintaan bagian daging kurban.
- Mekanisme eskalasi pertanyaan jemaah pada Layanan Tanya Jawab Otomatis (FR-WA-02) yang tidak dapat dijawab sistem — apakah diteruskan secara otomatis ke Marbot/Pengurus atau memerlukan tindak lanjut manual.
- Formula/ketentuan spesifik perhitungan nisab zakat maal yang digunakan oleh Kalkulator Zakat Otomatis (FR-ZKT-02).
- Kriteria dan ambang batas (threshold) yang menentukan suatu transaksi ditandai sebagai "anomali" sehingga memerlukan approval Marbot.
- Kebijakan retensi data — durasi penyimpanan data transaksi, foto bukti transfer, dan foto nota pengeluaran.
- Target ketersediaan sistem (uptime) dan batas kapasitas skalabilitas (jumlah pengguna/transaksi/broadcast) yang harus didukung.

---

## 15. Future Enhancement

Dokumen sumber tidak secara eksplisit menyebutkan rencana pengembangan fitur lanjutan (future enhancement). Kandidat pengembangan lanjutan dapat ditentukan bersama Product Owner pada iterasi PRD berikutnya, setelah seluruh modul pada versi ini diimplementasikan dan dievaluasi.

---

## 16. Risiko

- Apabila verifikasi otomatis bukti transfer (FR-ZKT-04) tidak akurat, berpotensi menimbulkan kesalahan pencatatan kas atau lolosnya transaksi/bukti transfer palsu.
- Apabila WhatsApp Gateway mengalami pemblokiran nomor, seluruh layanan pengingat (Modul Reminder) dan layanan tanya jawab otomatis (FR-WA-02) tidak dapat berjalan.
- Apabila kalkulasi distribusi daging kurban (FR-KRB-05) tidak presisi, dapat menimbulkan ketidakadilan distribusi kepada mustahik.
- Apabila pengaturan Role-Based Access Control (RBAC) tidak dikelola dengan benar, terdapat risiko akses tidak sah terhadap data keuangan masjid.
- Sistem bergantung pada layanan pihak ketiga (WhatsApp Gateway dan layanan verifikasi otomatis bukti transfer); gangguan pada layanan tersebut berisiko menghentikan proses input data dan verifikasi pembayaran.
- Apabila Modul Administrasi & Manajemen Pengguna tidak diimplementasikan sesuai kebutuhan RBAC, pengelolaan akun dan hak akses Marbot berisiko tidak terkendali secara terpusat.

---

## 17. Keputusan Requirement

| No | Requirement | Keputusan |
|---|---|---|
| 1 | Parameter Validasi Bukti Transfer | Verifikasi otomatis memeriksa lima parameter: nominal, rekening tujuan, waktu transaksi, nomor referensi (anti-klaim ganda), dan keaslian visual struk. |
| 2 | Kode Unik Pembayaran | Sistem menggunakan kode unik 3 digit pada setiap pengajuan pembayaran transfer untuk membedakan transaksi yang bernominal sama. |
| 3 | Alokasi Hewan Kurban | 1 ekor Sapi dialokasikan untuk 7 orang; 1 ekor Kambing/Domba dialokasikan untuk 1 orang. |
| 4 | Override Validasi Otomatis | Super Admin/DKM diberikan kewenangan untuk meninjau ulang dan mengubah hasil validasi otomatis transaksi transfer secara manual. |
| 5 | Penerbitan Kuitansi | Kuitansi digital diterbitkan secara otomatis oleh sistem segera setelah transaksi transfer dinyatakan valid, tanpa memerlukan proses manual tambahan. |
| 6 | Framework Backend | Sistem dibangun menggunakan framework **Laravel**. |
| 7 | Standar Query Database | Seluruh implementasi query relasional wajib menghindari N+1 query problem dengan menerapkan eager loading/preloading data. |
| 8 | Layanan Verifikasi Bukti Transfer | Diproses menggunakan **OCR Lokal** (self-hosted), tanpa layanan pihak ketiga. |
| 9 | WhatsApp Gateway | Menggunakan library **Baileys**. |
| 10 | Hosting/Deployment | Menggunakan **ngrok**. |
| 11 | Access Control | Tidak menggunakan package RBAC terpisah; role Super Admin/Marbot dicek langsung di level aplikasi. |
| 12 | Dokumentasi API | Menggunakan format **OpenAPI/Swagger**. |

---

## 18. Kesimpulan

PRD ini disusun berdasarkan hasil analisis kebutuhan aplikasi Sistem Manajemen Masjid, dengan mempertahankan seluruh kebutuhan fungsional yang telah ditetapkan. Seluruh requirement dibedakan menjadi dua kategori:

- **Confirmed Requirement**, yaitu requirement yang berasal langsung dari dokumen sumber.
- **Assumption Requirement / [NEEDS CLARIFICATION]**, yaitu kebutuhan hasil analisis untuk melengkapi kebutuhan sistem yang belum dijelaskan secara eksplisit dan memerlukan konfirmasi Product Owner.

Berdasarkan hasil analisis ini, dokumen telah mencakup kebutuhan utama untuk Modul Jumatan, Modul Zakat & Infak Transfer, Modul Manajemen Kas & Keuangan, Modul Kurban/Idul Adha, Modul Reminder Event & Kalender Hijriah, Modul Integrasi WhatsApp & Layanan Otomatis, serta Modul Administrasi & Manajemen Pengguna.

Dokumen ini ditetapkan sebagai PRD versi 1.0 dan menjadi acuan resmi dalam penyusunan User Story, Acceptance Criteria, Product Backlog, Sprint Backlog, dan Task Breakdown pada tahap pengembangan selanjutnya. Seluruh perubahan kebutuhan setelah dokumen ini disetujui akan dikelola melalui proses change request atau revisi PRD pada versi berikutnya.

---

## 19. Rencana Phasing (Release Roadmap)

Untuk mempercepat time-to-market dan memvalidasi nilai produk secara bertahap, implementasi seluruh modul pada Bagian 10 dibagi menjadi 3 phase rilis sebagai berikut. Pembagian ini bersifat rekomendasi awal (**Assumption Requirement**) dan perlu dikonfirmasi bersama Product Owner serta tim Engineering sebelum masuk ke Sprint Planning.

### Phase 1 — Foundation & Kas Dasar

**Tujuan:** Menyediakan fondasi pengelolaan pengguna dan pencatatan kas dasar sebelum modul otomatisasi berjalan.

| Modul | Keterangan |
|---|---|
| Administrasi & Manajemen Pengguna | Prasyarat agar akun Super Admin dan Marbot beserta hak aksesnya tersedia sebelum modul lain dapat digunakan. |
| Jumatan | Pencatatan dasar petugas dan infak Jumat. |
| Manajemen Kas & Keuangan | Pencatatan kas dasar (manual) sebagai fondasi laporan keuangan. |

### Phase 2 — Otomatisasi Pembayaran & Integrasi WhatsApp

**Tujuan:** Menghadirkan nilai inti produk berupa otomatisasi verifikasi pembayaran dan integrasi WhatsApp dua arah.

| Modul | Keterangan |
|---|---|
| Zakat & Infak Transfer | Pencatatan zakat, permintaan pembayaran, dan verifikasi otomatis bukti transfer. |
| Integrasi WhatsApp & Layanan Otomatis | Input data via WhatsApp, layanan tanya jawab otomatis, dan manajemen antrean broadcast. |
| Auto-Entry Kas & Audit Trail | Integrasi otomatis transaksi tervalidasi ke Kas Utama beserta audit trail (bagian dari Modul Manajemen Kas & Keuangan). |

### Phase 3 — Kurban & Engagement

**Tujuan:** Melengkapi kebutuhan musiman (Kurban) dan meningkatkan keterlibatan jemaah melalui pengingat otomatis.

| Modul | Keterangan |
|---|---|
| Kurban / Idul Adha | Pendaftaran shohibul qurban, kalkulasi distribusi mustahik, dan tracking distribusi daging. |
| Reminder Event & Kalender Hijriah | Broadcast pengingat kegiatan keagamaan mingguan dan hari besar Islam. |


---

## 20. Revisi PRD v1.1 — Penambahan Berdasarkan Masukan Tambahan

> **Catatan:** Seluruh isi Bagian 1–19 di atas adalah dokumen PRD v1.0 yang **tidak diubah**. Bagian ini adalah **addendum/revisi** yang menambahkan, mendetailkan, dan menyesuaikan sejumlah requirement berdasarkan masukan lanjutan dari Product Owner. Requirement baru menggunakan ID baru; requirement lama yang terdampak ditandai **(Revisi)** dan dijelaskan perubahannya tanpa menghapus teks asli di Bagian 10.

**Versi Dokumen:** 1.1
**Tanggal Revisi:** 24 Agustus 2026

### 20.1 Ringkasan Perubahan

| No | Area Perubahan | Ringkasan | Requirement Terkait |
|---|---|---|---|
| 1 | Kas & Keuangan | Menambahkan konsep dompet/rekening (mis. Dompet Kencleng) sebagai sumber/tujuan transaksi kas | FR-KAS-05 (Baru) |
| 2 | Kas & Keuangan | Menambahkan master **Akun** (chart of account) untuk pengelompokan pencatatan keuangan | FR-KAS-06 (Baru) |
| 3 | Kurban | Kurban dipindahkan menjadi bagian dari **Modul Event** (event khusus) | FR-EVT-04 (Baru) |
| 4 | Kas & Keuangan | Rework halaman Kas beserta CRUD-nya | FR-KAS-07 (Baru) |
| 5 | Event | Menambahkan halaman Event pada website publik | FR-EVT-02 (Baru) |
| 6 | Peran Marbot | Marbot tidak lagi input transaksi keuangan, hanya menerima informasi | FR-KAS-01, FR-WA-01 (Revisi) |
| 7 | Zakat | Zakat Fitrah otomatis tampil hanya pada periode yang ditentukan | FR-ZKT-07 (Baru) |
| 8 | Zakat | Kalkulator Zakat Maal memakai parameter dinamis yang diatur admin | FR-ZKT-08 (Baru), FR-ZKT-02 (Revisi) |
| 9 | Zakat | Form zakat menambahkan input alamat | FR-ZKT-09 (Baru) |
| 10 | Kurban | Halaman Kurban otomatis mengikuti periode, dapat di-hide/unhide admin | FR-KRB-09 (Baru) |
| 11 | Kurban | Pendaftaran kurban menambahkan nomor WhatsApp + reminder status pendaftaran | FR-KRB-10 (Baru) |
| 12 | Kurban | Konfirmasi pendaftaran otomatis masuk ke Data Shohibul | FR-KRB-11 (Baru) |
| 13 | Kas & Keuangan | Rekap keuangan dapat difilter per Event dan per kategori Akun | FR-KAS-08 (Baru) |
| 14 | Mustahik | Menghapus field jumlah anggota tanggungan & status pada Data Mustahik | FR-KRB-06 (Revisi) |
| 15 | Mustahik | Menambahkan kategori "Organisasi" pada kategori mustahik, dibuat dinamis (CRUD) | FR-MUS-01 (Baru) |
| 16 | Kurban | Hak bagian kurban per jenis hewan diatur lewat input admin di Setting, bukan rumus tetap | FR-KRB-08 (Baru), FR-KRB-01 (Revisi) |
| 17 | Kurban | 1 shohibul dapat mengisi beberapa slot sapi, dengan usulan AI | FR-KRB-12 (Baru) |
| 18 | Teknis/API | API didokumentasikan dengan Swagger/OpenAPI (untuk konsumsi AI) | FR-API-01 (Baru) |

---

### 20.2 Modul Baru — Modul Event (termasuk Kurban sebagai Event Khusus)

Modul Event menjadi modul pengelola seluruh kegiatan/agenda masjid yang bersifat event (memiliki periode waktu, dapat memiliki pendaftaran, dan dapat memiliki rekapan keuangan tersendiri). Modul Kurban/Idul Adha tidak lagi berdiri sendiri secara konsep, melainkan menjadi **salah satu jenis Event khusus** di dalam modul ini, dengan atribut tambahan spesifik kurban (jenis hewan, alokasi, dsb.) yang tetap mengikuti seluruh requirement di Bagian 10 Modul Kurban/Idul Adha.

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-EVT-01 | Kelola Event Khusus | Super Admin dapat menambah, mengubah, dan menghapus data Event (nama, jenis event, tanggal mulai/selesai, deskripsi, status aktif/nonaktif, status tampil/hide di halaman publik) | Super Admin | High | Admin dapat CRUD data event; event yang dinonaktifkan/hide tidak tampil pada halaman publik (FR-EVT-02) |
| FR-EVT-02 | Halaman Event di Website | Jemaah dapat melihat daftar dan detail Event pada halaman publik website (nama, jadwal, deskripsi, status pendaftaran bila ada) | Jemaah | High | Halaman publik menampilkan daftar event yang berstatus tampil; klik pada event menampilkan detail lengkap |
| FR-EVT-03 | Rekap Keuangan per Event & Kategori | Sistem menampilkan rekapan keuangan yang dapat difilter berdasarkan Event tertentu dan/atau kategori Akun (lihat FR-KAS-08) | Super Admin | Medium | Filter Event dan Akun pada halaman rekap menghasilkan total pemasukan/pengeluaran khusus event/akun terkait |
| FR-EVT-04 | Kurban sebagai Event Khusus | Setiap periode Kurban/Idul Adha direpresentasikan sebagai satu record Event bertipe "Kurban", terhubung ke seluruh data Kurban (master hewan, shohibul, mustahik, distribusi) pada modul terkait di Bagian 10 | Super Admin, Sistem | High | Pembuatan Event bertipe "Kurban" otomatis menyediakan struktur data kurban terkait (pendaftaran, alokasi, distribusi) yang terikat pada Event tersebut |

---

### 20.3 Revisi Modul Manajemen Kas & Keuangan

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-KAS-05 | Kelola Dompet/Rekening Kas | Super Admin dapat menambah, mengubah, menghapus data dompet/rekening sebagai sumber atau tujuan transaksi (contoh: Kas Tunai, Rekening Bank DKM, Dompet Kencleng) | Super Admin | High | Admin dapat CRUD data dompet/rekening; setiap transaksi kas wajib terhubung ke satu dompet/rekening; saldo per dompet terhitung otomatis dari transaksi yang terhubung |
| FR-KAS-06 | Kelola Akun (Chart of Account) | Super Admin dapat menambah, mengubah, menghapus **Akun** sebagai kategori khusus pencatatan keuangan (contoh: Akun Infak Jumat, Akun Zakat, Akun Kurban, Akun Operasional) | Super Admin | High | Admin dapat CRUD data akun; setiap transaksi kas wajib dikaitkan ke satu akun; laporan dapat dikelompokkan berdasarkan akun |
| FR-KAS-07 | Rework Halaman Kas & CRUD | Halaman Kas didesain ulang untuk menampilkan ringkasan saldo per dompet/rekening, daftar transaksi dengan filter (dompet, akun, event, periode), serta form CRUD transaksi yang mewajibkan pemilihan dompet dan akun terkait | Super Admin | High | Halaman Kas menampilkan saldo tiap dompet; pengguna dapat menambah/mengubah/menghapus transaksi lengkap dengan dompet & akun; perubahan langsung memperbarui saldo dompet terkait |
| FR-KAS-08 | Rekap Keuangan per Event & Kategori | Sistem menyediakan laporan rekap keuangan yang dapat difilter berdasarkan Event dan/atau kategori Akun, terpisah dari rekap kas umum | Super Admin | Medium | Admin dapat memilih Event dan/atau Akun sebagai filter laporan; hasil laporan menampilkan total pemasukan, pengeluaran, dan saldo khusus filter terkait |

**FR-KAS-01 (Revisi):** Actor pada requirement "Laporan Pemasukan & Pengeluaran" diubah dari *Super Admin, Marbot* menjadi ***Super Admin*** sebagai pihak yang melakukan input/CRUD; Marbot hanya menerima/melihat informasi kas (lihat Bagian 20.5).

---

### 20.4 Revisi Peran Marbot — Informasi, Bukan Input Keuangan

Sesuai masukan bahwa Marbot tidak perlu melakukan input keuangan apa pun, seluruh requirement terkait input transaksi kas oleh Marbot pada Bagian 10 (FR-JUM-03, FR-KAS-01, FR-WA-01) direvisi sebagai berikut:

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-WA-01 (Revisi) | Informasi Kas untuk Marbot | Marbot dapat meminta dan menerima informasi kas (saldo per dompet, rekap terbaru) melalui WhatsApp, **tanpa hak input/ubah data transaksi** | Marbot | High | Marbot dapat mengirim perintah/pertanyaan via WhatsApp dan menerima balasan berisi ringkasan kas; sistem menolak/tidak menyediakan perintah input transaksi dari akun Marbot |
| FR-JUM-03 (Revisi) | Rekap Infak Jumatan | Pencatatan infak Jumat (input transaksi) dilakukan oleh **Super Admin**; Marbot dapat melihat rekap infak Jumat sebagai informasi | Super Admin (input), Marbot (lihat) | High | Input rekap infak Jumat hanya tersedia untuk Super Admin; Marbot dapat mengakses tampilan rekap tanpa opsi ubah/hapus |

---

### 20.5 Revisi Modul Zakat & Infak Transfer

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-ZKT-07 | Zakat Fitrah Otomatis Sesuai Periode | Menu/form pembayaran Zakat Fitrah hanya tampil dan dapat diakses jemaah selama periode yang ditentukan Super Admin (mis. awal Ramadhan s.d. malam takbiran); di luar periode tersebut, menu disembunyikan otomatis | Sistem | High | Menu Zakat Fitrah otomatis muncul saat tanggal berjalan berada dalam rentang periode yang diatur; menu otomatis hilang/nonaktif di luar rentang tersebut tanpa aksi manual admin |
| FR-ZKT-08 | Setting Kalkulator Zakat Maal | Super Admin dapat mengatur parameter kalkulator Zakat Maal (nisab, harga emas per gram, persentase zakat) secara dinamis melalui halaman Setting | Super Admin | High | Perubahan parameter pada halaman Setting langsung memengaruhi hasil perhitungan Kalkulator Zakat Maal berikutnya tanpa memerlukan perubahan kode |
| FR-ZKT-09 | Input Alamat pada Form Zakat | Form pencatatan Zakat (Fitrah/Maal) menambahkan field alamat muzakki | Jemaah, Marbot terkait input Super Admin (lihat 20.4) | Medium | Field alamat wajib diisi pada form zakat; data alamat tersimpan bersama data zakat dan tampil pada detail data zakat |

**FR-ZKT-02 (Revisi):** Formula/nisab yang sebelumnya berstatus **[NEEDS CLARIFICATION]** kini dijawab melalui FR-ZKT-08 — parameter kalkulasi tidak lagi hardcode, melainkan konfigurasi dinamis yang diatur Super Admin di halaman Setting.

---

### 20.6 Revisi Modul Kurban / Idul Adha

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-KRB-08 | Setting Hak Bagian Kurban | Hak bagian/alokasi per jenis hewan kurban (contoh: jumlah orang per ekor sapi) diatur melalui **input manual Super Admin** pada halaman Setting, bukan rumus/hitungan tetap pada sistem | Super Admin | High | Admin dapat mengubah nilai alokasi per jenis hewan pada halaman Setting; sistem menggunakan nilai tersimpan terbaru saat memproses pendaftaran shohibul, bukan nilai hardcode |
| FR-KRB-09 | Auto-Periode & Visibility Halaman Kurban | Halaman/menu Kurban otomatis aktif mengikuti periode musim kurban yang diatur Super Admin; di luar periode, halaman otomatis tersembunyi, namun Super Admin tetap dapat melakukan **hide/unhide manual** kapan pun terlepas dari periode | Super Admin, Sistem | High | Halaman Kurban tampil otomatis dalam rentang periode yang diatur; admin dapat memaksa tampil/sembunyi (override) di luar aturan periode tersebut |
| FR-KRB-10 | Nomor WhatsApp & Reminder Pendaftaran | Form pendaftaran shohibul qurban menambahkan field nomor WhatsApp; sistem mengirim broadcast pengingat terjadwal kepada calon/jemaah untuk mengonfirmasi status pendaftaran (sudah/belum daftar) | Jemaah, Sistem | High | Field nomor WhatsApp wajib diisi saat pendaftaran; pengingat terkirim sesuai jadwal ke nomor terdaftar; jemaah dapat membalas untuk mengonfirmasi status pendaftaran |
| FR-KRB-11 | Konfirmasi Otomatis ke Data Shohibul | Ketika jemaah mengonfirmasi "sudah daftar" melalui reminder WhatsApp (FR-KRB-10), data pendaftaran otomatis dimasukkan/disinkronkan ke Data Shohibul Qurban (FR-KRB-04) | Sistem | High | Konfirmasi via WhatsApp memicu pembuatan/pembaruan data pada Data Shohibul Qurban tanpa input ulang manual oleh admin |
| FR-KRB-12 | Multi-Slot Sapi per Shohibul dengan Usulan AI | Sistem mendukung 1 shohibul terdaftar pada lebih dari satu slot sapi (mis. patungan pada beberapa ekor); sistem memberikan **usulan penempatan slot** menggunakan AI berdasarkan ketersediaan kuota tiap ekor sapi, yang kemudian dapat dikonfirmasi/diubah oleh admin | Sistem (AI), Super Admin (konfirmasi) | Medium | Saat kuota satu ekor sapi tidak mencukupi/tersedia secara pas, sistem menampilkan usulan penempatan shohibul ke slot ekor lain; admin dapat menerima atau mengubah usulan tersebut sebelum disimpan |

**FR-KRB-01 (Revisi):** Aturan alokasi "1 Sapi = 7 orang, 1 Kambing = 1 orang" yang sebelumnya bersifat tetap kini **dipindahkan menjadi konfigurasi dinamis** melalui FR-KRB-08; nilai default tetap dapat mengikuti ketentuan syariat umum, namun disimpan sebagai data yang dapat diubah Super Admin, bukan logika hardcode.

**FR-KRB-06 (Revisi):** Atribut "jumlah anggota tanggungan" dan "status" **dihapus** dari entitas Data Mustahik. Lihat pembaruan Data Requirements pada Bagian 20.9.

---

### 20.7 Modul Baru — Kategori Mustahik Dinamis

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-MUS-01 | Kelola Kategori Mustahik (Dinamis) | Super Admin dapat menambah, mengubah, menghapus master Kategori Mustahik (contoh default: Fakir, Miskin, **Organisasi**, dll.), tidak lagi hardcode pada sistem | Super Admin | High | Admin dapat CRUD kategori mustahik; kategori yang ditambahkan langsung tersedia sebagai pilihan pada form Data Mustahik (FR-KRB-06) |

---

### 20.8 Modul Baru — Setting/Konfigurasi Dinamis

Untuk mendukung sejumlah requirement di atas yang mensyaratkan nilai konfigurasi diatur oleh admin (bukan hardcode), ditambahkan satu halaman Setting terpusat sebagai bagian dari Modul Administrasi & Manajemen Pengguna.

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-SET-01 | Halaman Setting Sistem | Super Admin dapat mengatur parameter konfigurasi bisnis dari satu halaman terpusat, meliputi: periode Zakat Fitrah, parameter Kalkulator Zakat Maal (nisab, harga emas/gram, persentase), periode musim Kurban, dan hak bagian kurban per jenis hewan | Super Admin | High | Setiap perubahan pada halaman Setting tersimpan dan langsung berlaku pada modul terkait (Zakat, Kurban) tanpa memerlukan deployment ulang atau perubahan kode |

---

### 20.9 Pembaruan Data Requirements

Tabel berikut melengkapi/menyesuaikan Bagian 13 (Data Requirements) berdasarkan revisi di atas:

| Entitas | Atribut Utama |
|---|---|
| **Dompet/Rekening Kas** (Baru) | Nama dompet (contoh: Dompet Kencleng, Rekening Bank DKM), jenis (tunai/rekening bank), nomor rekening (bila ada), saldo berjalan |
| **Akun** (Baru — Chart of Account) | Kode akun, nama akun, kategori (pemasukan/pengeluaran), deskripsi |
| **Event** (Baru) | Nama event, jenis event (umum/kurban/dll.), tanggal mulai, tanggal selesai, deskripsi, status aktif/nonaktif, status tampil/hide |
| **Setting/Konfigurasi** (Baru) | Kunci setting, nilai setting, kategori setting (zakat maal, periode zakat fitrah, periode kurban, hak bagian kurban), waktu perubahan terakhir, diubah oleh |
| **Kategori Mustahik** (Baru) | Nama kategori (contoh: Fakir, Miskin, Organisasi), deskripsi, status aktif |
| **Zakat** (Diperbarui) | Jenis (fitrah/maal), nama jiwa/keluarga, **alamat**, nominal atau berat beras, tanggal |
| **Kas/Transaksi Keuangan** (Diperbarui) | Tanggal, kategori (pemasukan/pengeluaran), nominal, keterangan, lampiran nota, status audit, **dompet/rekening terkait**, **akun terkait**, **event terkait (opsional)** |
| **Shohibul Qurban** (Diperbarui) | Nama pequrban, jenis hewan, status pembayaran, opsi bagian daging, nomor kelompok, **nomor WhatsApp**, **status reminder/konfirmasi pendaftaran**, **daftar slot sapi yang diikuti (dapat lebih dari satu)** |
| **Data Mustahik** (Diperbarui) | Nama penerima, alamat/data identitas, **kategori mustahik (relasi ke master dinamis)**, status penerimaan kupon, kode barcode/QR — ~~jumlah anggota tanggungan~~, ~~status~~ *(dihapus sesuai revisi)* |

---

### 20.10 Pembaruan Business Rules

Melengkapi Bagian 12:

| # | Aturan Bisnis | Kategori |
|---|---|---|
| 8 | Setiap transaksi kas wajib terhubung ke satu Dompet/Rekening dan satu Akun; transaksi tanpa keduanya tidak dapat disimpan. | Confirmed Requirement (Revisi) |
| 9 | Alokasi hak bagian kurban per jenis hewan (mis. 1 ekor sapi = 7 orang) ditentukan oleh nilai konfigurasi yang diinput Super Admin pada halaman Setting, bukan rumus tetap dalam kode sistem. | Confirmed Requirement (Revisi) |
| 10 | Menu Zakat Fitrah hanya aktif/tersedia bagi jemaah selama berada dalam rentang periode yang dikonfigurasi Super Admin. | Confirmed Requirement (Revisi) |
| 11 | Halaman Kurban aktif otomatis sesuai periode musim kurban, namun status tampil/sembunyi dapat di-override secara manual oleh Super Admin kapan pun. | Confirmed Requirement (Revisi) |
| 12 | Marbot tidak memiliki hak input/ubah/hapus terhadap data transaksi keuangan pada modul mana pun; seluruh input transaksi dilakukan oleh Super Admin. | Confirmed Requirement (Revisi) |
| 13 | Satu shohibul qurban dapat terdaftar pada lebih dari satu slot sapi; penempatan pada slot tambahan mengikuti usulan sistem (AI) dan wajib dikonfirmasi Super Admin sebelum berlaku. | Confirmed Requirement (Revisi) |
| 14 | Data pendaftaran shohibul qurban baru dianggap sah dan masuk ke Data Shohibul setelah ada konfirmasi "sudah daftar" dari jemaah melalui reminder WhatsApp. | Confirmed Requirement (Revisi) |

---

### 20.11 Pembaruan Non Functional Requirements — Dokumentasi API

Melengkapi Bagian 11:

| Kategori | Ketentuan |
|---|---|
| **API Documentation** | Seluruh endpoint API sistem didokumentasikan menggunakan spesifikasi **OpenAPI (Swagger)**; dokumentasi bersifat terbuka (open documentation) sehingga dapat diakses dan diinterpretasikan oleh sistem/agent AI eksternal, selain oleh tim pengembang. |

| ID | Nama Requirement | Deskripsi | Actor | Priority | Acceptance Criteria |
|---|---|---|---|---|---|
| FR-API-01 | Dokumentasi API via Swagger/OpenAPI | Sistem menyediakan dokumentasi API dalam format OpenAPI/Swagger yang dapat diakses melalui endpoint khusus (mis. `/api/docs` atau `/swagger`) | Super Admin, Developer, AI/Sistem Eksternal | High | Endpoint dokumentasi menampilkan seluruh daftar endpoint API beserta parameter, contoh request/response, dan skema data; dokumentasi ter-generate otomatis atau tersinkron dengan kode API terbaru |

---

### 20.12 Catatan Klarifikasi Tambahan (Needs Clarification — Revisi v1.1)

- Rentang tanggal pasti periode Zakat Fitrah (FR-ZKT-07) dan periode musim Kurban (FR-KRB-09) — apakah mengikuti kalender Hijriah otomatis atau diinput manual per tahun oleh admin.
- Jadwal/interval pengiriman reminder konfirmasi pendaftaran kurban (FR-KRB-10) — berapa kali dan berapa hari sebelum penutupan pendaftaran.
- Logika/kriteria spesifik yang digunakan AI untuk mengusulkan penempatan shohibul pada beberapa slot sapi (FR-KRB-12) — apakah berbasis urutan pendaftaran, kedekatan kelompok, atau parameter lain.
- Nilai default parameter Kalkulator Zakat Maal (nisab, harga emas/gram, persentase) sebelum pertama kali diatur admin pada Setting (FR-ZKT-08).
- Struktur/format kode Akun (chart of account) pada FR-KAS-06 — apakah mengikuti standar akuntansi tertentu atau bebas ditentukan DKM.

---

### 20.13 Ringkasan Penutup Revisi

Bagian 20 ini bersifat menambah, tidak menggantikan, isi PRD v1.0 (Bagian 1–19). Requirement baru pada Bagian 20 menjadi acuan tambahan untuk penyusunan User Story, Acceptance Criteria, dan Task Breakdown pada modul Kas & Keuangan, Zakat, Kurban, Event, Mustahik, Administrasi/Setting, serta dokumentasi API. Perubahan lanjutan setelah versi 1.1 ini akan dikelola melalui proses change request atau revisi PRD versi berikutnya.

---

## 21. Audit Kesesuaian PRD vs Implementasi Nyata (per 18 Oktober 2026)

> **Catatan:** Bagian ini adalah **hasil audit**, bukan rencana baru. Disusun dengan memverifikasi langsung kode sumber DKM Hub (route list Laravel, controller, Blade view, dan 40 tool MCP WhatsApp bot) — bukan asumsi. Tujuannya menyinkronkan PRD dengan kondisi aplikasi yang **sudah berjalan**, menambahkan fitur besar yang sudah jadi namun belum tercatat, dan menandai requirement lama yang caranya sudah berubah. Bagian 1–20 tetap dipertahankan sebagai histori requirement; bagian ini menambah dan mengoreksi tanpa menghapus teks lama.

### 21.1 Fitur Besar yang Sudah Terimplementasi — Belum Tercatat di PRD v1.0/v1.1

| ID | Nama Fitur | Deskripsi (hasil verifikasi kode) | Bukti di Kode |
|---|---|---|---|
| FR-WA-04 (Baru) | Asisten WhatsApp AI Penuh (40 Tool MCP) | Bot WhatsApp DKM Hub bukan sekadar "tanya-jawab umum" seperti dibayangkan FR-WA-02, melainkan asisten penuh dengan 40 tool MCP terstruktur: FAQ resmi, cek status pendaftaran kurban/zakat, cek status kupon mustahik, permintaan link login + OTP untuk pengurus, broadcast dengan alur *preview → token konfirmasi → kirim*, reminder terjadwal (CRUD + kirim-test + toggle aktif/nonaktif), serta cek peran/identitas nomor WhatsApp pengirim. Setiap tool menerapkan gate otorisasi berbasis nomor kontak (super admin/marbot/publik). | `app/Mcp/Tools/*.php` (40 file: `DkmTanyaFaq`, `DkmLinkLogin`, `DkmBroadcast`, `DkmReminder`, `DkmCekPeran`, `DkmAjukanPembayaran`, `DkmVerifikasiTransfer`, dll.) |
| FR-WA-05 (Baru) | Killswitch Layanan WhatsApp 3-Lapis | Dashboard Integrasi (`admin/integrasi`) menyediakan saklar hidup/mati bertingkat untuk layanan WhatsApp: status koneksi gateway, status layanan tanya-jawab otomatis, dan status verifikasi transfer — masing-masing dapat dimatikan terpisah tanpa mematikan yang lain, untuk mitigasi risiko (mis. bila AI salah jawab, admin bisa mematikan FAQ saja tanpa memutus koneksi WA). | `app/Http/Controllers/AdminIntegrasiController.php`, route `admin.integrasi.*`, tool `DkmStatusLayanan`, `DkmIntegrasiWa` |
| FR-SET-02 (Baru) | Tema Warna Dinamis (Material You) dari Logo Masjid | Halaman Pengaturan Sistem memiliki fitur generate palet warna otomatis (Material You/M3) dari logo masjid yang diunggah, dengan opsi generate otomatis maupun manual, lalu diterapkan sebagai tema aktif, dinonaktifkan, atau dibuang. | `app/Services/DynamicThemeService.php`, `app/Http/Controllers/TemaDinamisController.php`, route `admin.pengaturan.tema-dinamis.*` (generate, generate-manual, terapkan, aktifkan, nonaktifkan, buang, status) |
| FR-KRB-13 (Baru) | Slot Sapi Kurban: Alokasi, Subsidi, Konversi, Reshuffle | Melengkapi FR-KRB-12 (usulan AI multi-slot): sistem kini punya operasi slot sapi yang lebih lengkap — alokasi manual slot ke shohibul, subsidi (menutupi kekurangan slot), konversi jenis hewan, dan reshuffle (penataan ulang penempatan antar ekor) saat kuota tidak pas, selain daftar "slot gantung" (slot yang belum penuh) untuk panel admin. | `app/Mcp/Tools/DkmSlotSapi.php`, `DkmSlotSapiMutasi.php` (aksi alokasi/subsidi/konversi/reshuffle), `DkmSlotSapiGantung.php`, `DkmSlotSapiUsulan.php`, `app/Http/Controllers/KurbanSlotController.php` |
| FR-PUB-03 (Baru) | PWA Jemaah Lengkap | Selain dashboard transparansi kas (FR-PUB-01) dan jadwal Jumatan/katalog kurban (FR-PUB-02), aplikasi web jemaah kini merupakan PWA (installable, manifest + service worker) berisi: jadwal sholat harian, arah kiblat (kalkulasi derajat ke Ka'bah dari lokasi masjid), Al-Qur'an (teks Arab + latin + terjemahan per surah/juz), kalkulator kurban, dan kumpulan doa harian/dzikir. | `app/Http/Controllers/MobileAppController.php` (route `app.quran`, `app.quran.surah`, `app.quran.juz`, `app.kiblat`, `app.doa`, `app.jadwal-sholat`), `resources/views/partials/pwa-meta.blade.php`, `pwa-register.blade.php`, `components/m3/pwa-install-prompt.blade.php`, tool MCP setara: `DkmJadwalSholat`, `DkmArahKiblat`, `DkmQuran`, `DkmDoaHarian`, `DkmKurbanKalkulator` |
| FR-KAS-09 (Baru) | Guard Anti-Saldo-Negatif di Semua Jalur Tulis Kas | Ditambahkan belakangan (revisi 16 Oktober 2026, berdasarkan temuan/laporan owner) sebagai lapisan pengaman baru: setiap pencatatan/pengeditan transaksi pengeluaran divalidasi terhadap saldo dompet yang bersangkutan sebelum disimpan — jika nominal pengeluaran melebihi saldo dompet (termasuk saat edit, dengan membalik dulu efek transaksi lama agar tidak terhitung ganda), sistem menolak dan menampilkan pesan saldo tidak cukup. Berlaku di semua jalur input (Web Admin, API Hermes/Marbot, tool MCP WhatsApp). | `app/Services/KasService.php` method `cegahSaldoNegatif()`/pengecekan terkait (komentar kode: *"Cegah saldo dompet jadi negatif (revisi 2026-10-16, laporan owner)"*) |
| FR-ADM-04 (Baru) | RBAC 3-Tingkat Nyata (super_admin / marbot / jemaah) | FR-ADM-01 lama menyebut "akun Marbot" secara umum; implementasi nyata memakai 3 peran berjenjang pada kolom `users.role` (`super_admin`, `marbot`, `jemaah`), ditegakkan lewat middleware `role:` asli (mendukung multi-role dengan pemisah `|`, mis. `role:super_admin|marbot`) pada seluruh route admin — bukan sekadar pengecekan ad-hoc di controller seperti disebut Keputusan Requirement #11 Bagian 17. | `app/Http/Middleware/RoleMiddleware.php`, pemakaian `->middleware('role:...')` di `routes/web.php` |
| FR-ZKT-10 (Baru) | Kalkulator Zakat Maal Dinamis (implementasi nyata FR-ZKT-08) | Mengonfirmasi dan melengkapi FR-ZKT-08 (Bagian 20.5): parameter nisab, harga emas/gram, dan kadar persen zakat maal benar-benar tersimpan sebagai setting dan dapat diubah Super Admin melalui halaman khusus, bukan lagi `[NEEDS CLARIFICATION]`. | `app/Http/Controllers/SettingZakatMaalController.php`, route `admin.pengaturan.zakat-maal`, tool `DkmPengaturan` aksi `zakat_maal` (nisab_gram, harga_emas, kadar_persen) |

### 21.2 Requirement Lama yang Caranya Sudah Berubah (PRD Perlu Dibaca Bersama Catatan Ini)

- **Migrasi data dari CMS lama (SAHABAT/Firestore) — histori satu kali, bukan fitur berkelanjutan.** PRD v1.0/v1.1 tidak secara eksplisit menjanjikan migrasi ini sebagai fitur produk, namun untuk menghindari kesalahpahaman di masa depan: migrasi SAHABAT (akun, dompet, kas masuk/keluar, zakat, jemaah, kegiatan→events) sudah diimplementasikan sebagai **command artisan satu-kali pakai** (`dkm:stage-sahabat`, `dkm:import-sahabat`) dengan dukungan `--dry-run` dan mekanisme idempoten (baris staging yang sudah `imported` dilewati saat dijalankan ulang). Ini adalah alat migrasi historis untuk pemindahan data awal, **bukan** integrasi sinkron berkelanjutan dengan sistem SAHABAT/Firestore. Tidak ada proses migrasi terjadwal/live yang berjalan terus-menerus.
- **Technical Stack (Bagian 11, baris "Technical Stack") masih tertulis F3 (Fat-Free Framework) — ini keliru/basi.** Implementasi nyata, konsisten dengan Keputusan Requirement #6 Bagian 17 dan SRS Bagian 2.3, memakai **Laravel 12** (PHP 8.5) dengan Blade + Livewire, Tailwind CSS, MySQL, dijalankan via Laravel Sail/Docker. Baris "F3 (Fat-Free Framework)" pada tabel Non Functional Requirements Bagian 11 adalah sisa kesalahan redaksi PRD v1.0 yang tidak konsisten dengan bagian lain dokumen yang sama dan harus dibaca sebagai **keliru** — acuan yang benar adalah Laravel.
- **Access Control (Keputusan Requirement #11, Bagian 17) menyebut "tidak menggunakan package RBAC terpisah" — sebagian sudah berubah.** Proyek nyata memakai kombinasi: (a) kolom native `users.role` + `RoleMiddleware` buatan sendiri untuk pengecekan 3 peran (lihat FR-ADM-04 di atas), **dan** (b) package `spatie/laravel-permission` turut terpasang (lihat migrasi `create_permission_tables`, middleware memakai `Spatie\Permission\Exceptions\UnauthorizedException`). Jadi RBAC bukan murni "cek level aplikasi" seperti dinyatakan semula, melainkan hibrida: kolom role native sebagai sumber kebenaran utama, dibantu exception/infrastruktur dari package Spatie.

### 21.3 Temuan: Requirement Lama yang Belum Terverifikasi Terealisasi

Item berikut disebutkan di Bagian 10/20 namun **belum ditemukan bukti implementasinya** saat audit kode (route, controller, tool MCP) pada 18 Oktober 2026. Ini bukan keputusan untuk menghapus requirement tersebut — hanya penandaan status, agar Product Owner dapat mengonfirmasi apakah fitur ini memang sudah dibatalkan, masih dalam antrian, atau sebenarnya ada tapi belum ditemukan pada audit ini:

- **FR-ZKT-04 — Verifikasi Otomatis Bukti Transfer via OCR Lokal dengan deteksi manipulasi visual**: route `admin.integrasi.verifikasi-transfer` dan tool `DkmVerifikasiTransfer` ada, namun **belum terverifikasi** apakah pengecekan "indikasi manipulasi visual (anomali layout, font, tanda editing)" benar-benar diimplementasikan secara otomatis via OCR, atau verifikasi saat ini masih bersifat pencatatan manual oleh admin berbasis data yang diinput jemaah (nominal, rekening, referensi) tanpa analisis citra. Perlu audit lanjutan ke service/implementasi OCR terkait sebelum disimpulkan status akhirnya.
- **FR-KAS-04 / audit trail "perbandingan hasil validasi otomatis dengan validasi manual"**: tabel `kas_audit_log` ada (migrasi `create_kas_audit_log_table`), tetapi audit ini belum memverifikasi apakah log tersebut secara spesifik membandingkan hasil validasi otomatis vs manual seperti dijanjikan FR-KAS-04, atau sekadar log perubahan transaksi secara umum.
- **FR-RMD-02/03 — Reminder otomatis Hari Besar Islam & Ramadhan berbasis kalender Hijriah**: tabel `jadwal_reminders` dan controller `JadwalReminderController` beserta tool `DkmReminder` sudah ada untuk reminder terjadwal secara umum, namun audit ini belum memverifikasi apakah kalkulasi tanggal Hijriah (Idul Fitri, Idul Adha, 1 Muharram, 7 hari terakhir Ramadhan) sudah otomatis dihitung sistem atau masih diinput manual tanggalnya oleh admin per tahun (yang juga konsisten dengan catatan klarifikasi Bagian 20.12 soal ini).
- **FR-KRB-10/11 — Reminder WhatsApp konfirmasi pendaftaran kurban + auto-sync ke Data Shohibul**: belum ditemukan bukti langsung alur reminder terjadwal khusus "konfirmasi sudah/belum daftar kurban" dengan auto-sync balasan WhatsApp ke Data Shohibul; yang terverifikasi baru pendaftaran kurban dengan nomor WhatsApp (field ada) dan reminder umum terjadwal (`DkmReminder`), bukan reminder spesifik dua-arah untuk konfirmasi status pendaftaran.

Catatan: temuan di atas adalah hasil audit terbatas pada struktur route/kode/tool yang dibaca; bukan vonis final "tidak pernah dikerjakan". Disarankan dikonfirmasi langsung ke tim engineering sebelum requirement ini diputuskan dihapus, dijadwalkan ulang, atau ditutup sebagai selesai.

### 21.4 Ringkasan Penutup Audit

Bagian 21 bersifat menambah dan mengoreksi catatan atas Bagian 1–20, hasil verifikasi langsung terhadap kode sumber (bukan asumsi dokumen). Fitur besar yang sudah jadi (21.1) menjadi bagian resmi cakupan produk dan perlu masuk siklus User Story/Task Breakdown berikutnya. Catatan perubahan cara implementasi (21.2) menggantikan pemahaman lama yang sudah tidak akurat. Temuan requirement belum terverifikasi (21.3) wajib diklarifikasi bersama Product Owner/Tim Engineering sebelum PRD versi berikutnya disahkan.
