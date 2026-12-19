# DKM Hub — Katalog 46 Tools MCP (`dkm-hub`)

Semua nama tool asli berawalan `dkm_` (terdaftar di `app/Mcp/Servers/DkmHubServer.php`).
Gerbang peran ditegakkan backend (fail-closed) — kolom "peran" di bawah ini
adalah peran yang BOLEH memakai, bukan jaminan kamu bisa memaksa lewat jalan lain.

## Publik / info umum (boleh siapa saja, termasuk jamaah)

| Tool | Fungsi |
|---|---|
| `dkm_status_layanan` | Cek apakah layanan tanya-jawab otomatis WhatsApp aktif. **Panggil ini dulu** sebelum menjawab pertanyaan konten apa pun di WhatsApp. |
| `dkm_tanya_faq` | FAQ resmi: rekening zakat/infak, jadwal, info umum masjid. |
| `dkm_flyer_jumat` | Info flyer Jumat terdekat: petugas (imam/khatib/muazin/bilal). |
| `dkm_slot_sapi` | Status seluruh sapi kurban (kelompok, kuota slot, sisa). |
| `dkm_slot_sapi_gantung` | Daftar sapi kurban yang slotnya belum penuh. |
| `dkm_slot_sapi_usulan` | Usulan penempatan slot sapi terbaik (best-fit) untuk sejumlah orang. |
| `dkm_kurban_ringkas` | Ringkasan data kurban (jumlah pendaftar/ekor/status pembayaran). |
| `dkm_cek_peran` | Cek identitas & peran pemilik nomor WhatsApp (terdaftar/tidak, super_admin/marbot/jemaah). **Panggil ini untuk role-detection sebelum memutuskan cara melayani.** |
| `dkm_jadwal_sholat` | Jadwal waktu sholat (Subuh/Terbit/Dzuhur/Ashar/Maghrib/Isya), sumber SAMA dengan fitur Jadwal Sholat di PWA (API Aladhan, method 11, koordinat default masjid). Opsi `tanggal=YYYY-MM-DD` (1 hari) atau `bulan`+`tahun` (1 bulan penuh). |
| `dkm_kurban_kalkulator` | Kalkulator distribusi daging kurban masjid (fitur baru, 2026-10-14) — agregat seluruh masjid (total ekor, karkas, hak pekurban, untuk penerima, KK/jiwa, jatah per jiwa). Tanpa parameter = angka aktual sekarang; isi `berat_bersih`/`jatah_per_jiwa_gram` = simulasi apa-jika (tidak disimpan). SENGAJA tidak menerima `kurban_id` (tidak bisa cek kurban spesifik milik orang lain) — endpoint publik terpisah dari kalkulator admin, lihat `kurbanKalkulatorPublik()` di `McpKurbanApiController`. |
| `dkm_doa_harian` | Kumpulan ~44 doa harian/dzikir/sholat (teks Arab + latin + arti), mirror statis dari fitur Doa di PWA (fitur baru, 2026-10-14). Tanpa parameter = daftar judul (filter opsional `kategori=harian\|dzikir\|sholat`); isi `cari=<kata kunci>` = teks lengkap doa yang cocok. |
| `dkm_arah_kiblat` | Arah kiblat (derajat + arah mata angin + jarak ke Kabah) dari lokasi TETAP masjid (fitur baru, 2026-10-14) — BUKAN kompas hidup berbasis sensor/GPS HP jemaah seperti di PWA (itu device-only, tidak bisa dipindah ke chat teks). Jelaskan keterbatasan ini ke jemaah kalau mereka berharap kompas real-time. |
| `dkm_quran` | Al-Qur'an teks Arab/latin/terjemahan per ayat (fitur baru, 2026-10-14), mirror API publik equran.id yang sama dipakai PWA (bukan data DKM Hub sendiri). Tanpa parameter = daftar 114 surah; `cari=<kata>` = cari nama/arti surah; `surah=<1-114>` = baca isi (default ayat 1-10, atur `ayat_mulai`/`ayat_akhir`, maks 20 ayat per permintaan supaya tidak jadi pesan WA raksasa). |
| `dkm_ajukan_pembayaran` | Jemaah ajukan pembayaran (zakat_fitrah/zakat_maal/infak/kurban/donasi_event) langsung dari chat (fitur baru, 2026-10-15) — **aksi='status' WAJIB dipanggil dulu** (jenis mana saja yang sedang buka, zakat_fitrah & kurban punya periode aktif mengikuti website), lalu aksi='ajukan' (default) terbitkan kode unik + instruksi (rekening atau QRIS, `unduh=true` buat kirim QRIS sebagai gambar). Lanjut ke `dkm_verifikasi_transfer` setelah jemaah kirim foto struk. Lihat prosedur lengkap di SKILL.md bagian "Pengajuan & verifikasi pembayaran". |

## Super admin & marbot (gerbang `kas.write.tunai` — keduanya boleh)

| Tool | Fungsi |
|---|---|
| `dkm_kas_tunai` | Kas tunai / infak Jumatan. |
| `dkm_zakat_tatap_muka` | Zakat/infak tatap muka: daftar/verifikasi/tolak (uang tunai masuk kas). |
| `dkm_jumatan_infak` | Rekap infak Jumat (lihat + input manual). |
| `dkm_kurban_tunai` | Kurban posko: daftar tunai + verifikasi tunai. |

## HANYA super admin (gerbang `kas.write.admin` — X-Admin-Key + kontak super_admin terdaftar)

| Tool | Fungsi |
|---|---|
| `dkm_ringkasan_harian` | Ringkasan kas hari ini (saldo, pemasukan/pengeluaran). |
| `dkm_rekap_kas` | Rekap kas (`period=monthly/yearly/custom`). |
| `dkm_laporan_kas_pdf` | Buat laporan kas PDF + tautan unduh. |
| `dkm_laporan_kas_excel` | Buat laporan kas Excel + tautan unduh. |
| `dkm_diagnostik` | Cek kesehatan jalur data ke sistem DKM. |
| `dkm_kas_superadmin` | Tambah/hapus transaksi kas dompet utama (bank/tunai bebas). |
| `dkm_slot_sapi_mutasi` | Mutasi slot sapi kurban: alokasi dll. |
| `dkm_mustahik` | Data mustahik (daftar/tambah/ubah/hapus) — **data pribadi, jangan kirim ke tool eksternal**. |
| `dkm_petugas` | Data petugas Jumatan dari panel admin. |
| `dkm_petugas_foto` | Unggah foto petugas Jumatan. |
| `dkm_agenda` | Agenda/kegiatan masjid (daftar untuk admin; publik versi terbatas). |
| `dkm_link_login` | Link login + OTP untuk pengurus (admin/marbot). **Cek peran dulu — jangan kasih ke yang tidak terdaftar sebagai pengurus.** |
| `dkm_verifikasi_transfer` | Catat hasil verifikasi bukti transfer jemaah (kini juga parameter `bukti_hash` SHA-256 anti-duplikat foto; respons sertakan `admin_kontak`+identitas pengaju buat kamu notifikasi admin sendiri via bridge `/send-media`). |
| `dkm_dashboard` | Ringkasan dashboard masjid (saldo kas, dll). |
| `dkm_pengaturan` | Pengaturan sistem masjid (lihat/ubah). |
| `dkm_integrasi_wa` | Saklar layanan WhatsApp (status/ubah) — termasuk `blokir_untuk` (jemaah_saja/non_super_admin/semua): siapa yang BENAR-BENAR diblokir backend saat `aktif=false` (lihat SKILL.md bagian killswitch, 2026-10-15). |
| `dkm_pengguna` | Kelola pengguna sistem (daftar/tambah/ubah/hapus). |
| `dkm_jemaah_mukim` | Data jemaah mukim/warga masjid — **data pribadi**. |
| `dkm_kas_admin` | Kas dompet utama/bank dari chat. |
| `dkm_dompet` | Dompet kas (daftar/tambah/ubah/hapus). |
| `dkm_akun` | Master akun / COA kas. |
| `dkm_rekap_keuangan` | Rekap keuangan per kategori/event/dompet. |
| `dkm_zakat_admin` | Zakat dari sisi pengurus (daftar/verifikasi/dll) — **data pribadi mustahik/muzaki**. |
| `dkm_kategori_mustahik` | Kategori mustahik (CRUD). |
| `dkm_kurban_admin` | Kelola kurban dari chat (daftar/verifikasi/kupon/dll). |
| `dkm_reminder` | Pengingat terjadwal WhatsApp (CRUD + toggle + kirim test). |
| `dkm_broadcast` | Pengumuman massal WhatsApp (preview/kirim/pengaturan) — **hati-hati, ini kirim ke banyak orang sekaligus; pastikan isi & target benar sebelum `kirim`, selalu cek `preview` dulu**. |
| `dkm_agenda_dokumentasi` | Dokumentasi foto agenda masjid (unggah/hapus). |

## Pola umum tiap tool

Sebagian besar tool pakai parameter `aksi` (string) untuk memilih operasi
(mis. `aksi='daftar'`, `'tambah'`, `'ubah'`, `'hapus'`, `'verifikasi'`) ditambah
parameter spesifik sesuai aksi. Tool tulis-intensif WAJIB parameter `kontak`
(nomor pengirim asli). Baca deskripsi tool itu sendiri (muncul di tool list)
untuk daftar `aksi` yang valid — kalau salah isi, tool akan menolak dengan
pesan yang menyebutkan aksi apa saja yang sah.
