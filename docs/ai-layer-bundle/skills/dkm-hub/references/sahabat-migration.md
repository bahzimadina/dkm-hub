# Migrasi CMS SAHABAT (admin.alhikmah-pcv.org) → DKM Hub

Catatan ini untuk sesi yang diminta "sync data CMS", rekonsiliasi
rekening/dompet, atau audit transaksi kas hasil migrasi.

## Arsitektur sumber: Firestore, BUKAN API live

CMS SAHABAT (project Firestore `studio-808328902-6aade`) tidak ekspos REST
API publik. Pipeline migrasi yang SUDAH ADA di repo kerja 3 fase manual:

1. `php artisan dkm:stage-sahabat [--path=] [--sync]` — muat file `*.json`
   hasil **ekspor manual** Firestore (default `storage/app/migrasi-sahabat`)
   ke tabel staging `migrasi_sahabat_*` (akun, dompet, kas_masuk, kas_keluar,
   zakat, jemaah, kegiatan, setting). Baca-saja, idempoten per `doc_id`.
2. `php artisan dkm:import-sahabat --dry-run` dulu, baru `--force` —
   `App\Services\SahabatImportService` memetakan staging ke tabel produksi
   (`kas_dompet`, `kas_akuns`, `kas_transaksi`, `zakat`, `jemaah`, `events`).
   Idempoten lewat `kas_transaksi.sumber_ref` (`IN:`/`OUT:` + refNumber atau
   doc_id kalau refNumber kosong).
3. Mapping rekening→dompet & kategori→akun COA ada di `config/sahabat_map.php`
   (`rekening_ke_dompet`, `kategori_ke_kode_akun`) — BACA file ini dulu
   sebelum menduga-duga pemetaan rekening/kategori; jangan menebak.

**Konsekuensi penting:** TIDAK ADA cara bikin sync otomatis live (cron yang
langsung tarik DB CMS) tanpa kredensial Firebase service-account. Kalau owner
minta "sync rutin", yang realistis adalah job browser-scrape yang LOGIN ke
web CMS, baca angka `Total Kas (All Time)` di dashboard, bandingkan dengan
`dkm_dompet` `saldo_total` di DKM Hub, dan LAPOR selisih ke owner (bukan
auto-pull/auto-import). Jangan janjikan live auto-sync ke CMS ini.

## Quirk login web CMS (SAHABAT)

Form login https://admin.alhikmah-pcv.org/login punya field `type="text"`
(BUKAN `type="email"`) walau terlihat seperti field email. Selector
`input[type="email"]` akan gagal/salah target — pakai `input[name="email"]`
dan `input[name="password"]`. Sesi web juga pendek (logout sendiri kalau
browser idle/di-reset) — cek `page_info()` setelah navigasi, kalau URL balik
ke `/login` berarti perlu login ulang, bukan error.

## Pitfall: entri "[PENYEIMBANG]" adalah REKAYASA, bukan transaksi riil

Transaksi dengan `sumber='penyesuaian_migrasi'` dan `penanda='penyesuaian'`
(keterangan diawali `[PENYEIMBANG]`) BUKAN uang sungguhan — itu entri plug
yang sengaja dibuat sesi migrasi sebelumnya untuk menolkan saldo sebuah
dompet "wadah"/envelope (mis. dompet program ZIS/Ramadhan terpisah dari 4
rekening resmi) supaya total kas keseluruhan tidak berubah meski dompet
envelope dibuat. **Sebelum menghapus atau konsolidasi dompet apa pun hasil
migrasi**: cek dulu apakah dompet itu punya entri berpenanda `penyesuaian`
(`dkm_kas_admin aksi=daftar dompet_id=<id>`). Kalau ada:
- Entri itu SELALU berpasangan dengan transaksi riil di dompet yang sama
  sampai totalnya net 0 — menghapus HANYA satu sisi (entri riil atau entri
  penyeimbang) tanpa yang lain akan mengubah total kas keseluruhan secara
  tidak sengaja.
- Untuk tahu rekening ASLI tempat transaksi riil itu seharusnya tercatat,
  jangan menebak dari deskripsi — lacak ke tabel staging:
  `kas_transaksi.sumber_ref` formatnya `IN:<ref>` atau `OUT:<ref>` (prefix
  dibuang), lalu cari baris itu di `migrasi_sahabat_kas_masuk`/`_keluar` via
  `doc_id = <ref>` (tinker: `DB::table('migrasi_sahabat_kas_masuk')->where('doc_id', $ref)->first()`,
  decode kolom `payload` sbg JSON). Field `bankAccountId` di payload itu
  sumber kebenaran: `"0"` = kas tunai resmi, nomor rekening = bank resmi,
  kosong/`null`/`"CASH"` (string literal) = CMS sendiri TIDAK mencatatnya
  masuk rekening/kas resmi manapun (importer asli taruh di dompet wadah
  netral `"Tanpa Rekening (Migrasi Sahabat)"` khusus untuk kasus ini).
- Kalau owner minta "hapus dompet virtual, fokus ke rekening asli" padahal
  transaksinya `bankAccountId` kosong/CASH (tidak benar2 py di salah satu
  rekening resmi manapun menurut CMS) — ini trade-off nyata (uang
  "berpindah" rekening dan saldo per-rekening akan sedikit beda dari CMS).
  JANGAN putuskan sendiri rekening mana jadi tujuannya — tanya owner dulu,
  sajikan pilihan konkret (taruh di kas tunai vs rekening operasional utama
  vs biarkan beda dari CMS) karena ini keputusan akuntansi, bukan teknis.

## Mustahik/zakat penerima TIDAK termasuk cakupan migrasi (dikonfirmasi 2026-10-14)

Kalau owner/user bertanya "data mustahik kosong di DKM Hub, padahal CMS Sahabat
ada" — pipeline migrasi yang ada (`dkm:stage-sahabat`/`dkm:import-sahabat`)
HANYA mencakup kas/dompet/akun/jemaah/kegiatan (lihat daftar tabel staging di
atas). TIDAK ADA tabel staging `migrasi_sahabat_mustahik`/`_zakat_penerima`
apa pun — `SahabatImportService` tidak menyentuh model `Mustahik` sama
sekali. Jadi kalau tabel `mustahik` di DKM Hub kosong (`Mustahik::count()`),
itu BUKAN bug/data hilang — data penerima zakat/mustahik memang belum pernah
dimigrasikan dari SAHABAT.

**Sudah dicek langsung login ke CMS lama (login tersimpan di vault, handle
berlabel "CMS SAHABAT", origin `https://admin.alhikmah-pcv.org` — pakai
`browser_vault_list` lalu `browser_vault_fill`, tidak perlu minta owner isi
ulang):** SAHABAT **TIDAK PUNYA** modul/tabel mustahik terstruktur sama
sekali. Yang ada cuma catatan transaksi per `Kegiatan` (Manajemen → Kegiatan
→ `Lihat Laporan` di tiap kegiatan, URL pola `/activity/<firestoreDocId>/report`;
menu atas "Manajemen" dropdown-nya sendiri cuma Kegiatan/Aset/Kategori/Daftar
Akun/Rekening Bank, TIDAK ada entri mustahik):
- Kegiatan **ZAKAT 2026**: daftar baris **pemasukan** per muzakki (nama, HP,
  alamat, anggota keluarga) — ini DONATUR yang BAYAR zakat, bukan penerima.
- Kegiatan **SANTUNAN RAMADHAN 2026**: baris **pengeluaran** berupa teks
  bebas gelondongan ("Santunan anak yatim/piatu 20 orang - Rp 3.000.000"),
  tanpa field nama/kategori/kupon per-individu.

Kesimpulan final: tidak ada sumber data mustahik per-individu yang bisa
diimpor dari SAHABAT — kalau owner mau isi tabel `mustahik`, itu HARUS input
manual baru lewat halaman Data Mustahik DKM Hub, bukan hasil migrasi. Jangan
ulangi investigasi klik-per-menu ini lagi, cukup rujuk kesimpulan di atas.

## RBAC & transparansi kas: banyak sudah ada, CEK DULU sebelum membangun baru

Sebelum mengimplementasi ulang "halaman transparansi kas publik" atau
"marbot gak boleh lihat rekening", cek dulu kode yang sudah ada (seringkali
sudah dibangun sesi sebelumnya dan HANYA perlu penyesuaian kecil):

- `GET /kas` (`KasController@index`, route di luar semua grup middleware di
  `routes/web.php`) = halaman transparansi kas publik yang SUDAH tanpa
  login, read-only, dan TIDAK menampilkan nomor rekening/atas nama — sudah
  memenuhi "jemaah read-only tanpa login" tanpa perlu dibuat ulang.
- `MarbotKasController` (route `role:super_admin|marbot`, prefix
  `posko/kas-tunai`) sudah MEMAKSA marbot hanya melihat/mengelola dompet
  tunai — dompet lain (bank) sudah tidak pernah ditampilkan sama sekali di
  controller ini (filter `queryDompetTunai()`). Kalau owner minta marbot BOLEH
  lihat saldo total rekening bank (tanpa nomor/atas nama), ini hanya butuh
  query tambahan read-only (`KasDompet::where('tipe_akun', '!=', 'tunai')->get(['id','nama_dompet'])`
  lalu pakai accessor `getSaldoAttribute()`) — jangan expose kolom
  `nomor_rekening`/`atas_nama` ke view ini.
- CRUD dompet (`admin.kas.dompet.*`, `AdminKasController`) sudah digerbang
  `role:super_admin` saja di route group — marbot sudah otomatis tidak bisa
  tambah/ubah/hapus rekening lewat jalur mana pun.
- Tool MCP `dkm_dompet`/`dkm_kas_admin`/`dkm_akun` semuanya sudah "HANYA
  super_admin" di gerbang backend — marbot tidak bisa menyentuhnya lewat
  WhatsApp sama sekali, jadi RBAC rekening di WA sudah otomatis aman.
