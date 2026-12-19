# Mekanisme Slot Sapi (FR-KRB-12)

Subsistem TERPISAH dari pendaftaran/pembayaran kurban biasa (tabel `kurban`).
Kalau owner/pengurus bingung "slot sapi itu apa, kapan dipakai", jawaban
lengkapnya ada di sini — jangan re-derive dari baca ulang 5 file (model,
4 tool, service, controller) tiap kali ditanya.

## Dua lapis yang sering tertukar

1. **Pendaftaran kurban** (tabel `kurban`, form `/ui/kurban`) — orang bayar
   untuk "sapi patungan"/"sapi utuh"/"kambing". Ini TIDAK otomatis menaruh
   orang ke ekor sapi fisik tertentu.
2. **Slot sapi** (tabel `kurban_sapi_slots`, model `KurbanSapiSlot`) — buku
   penempatan FISIK: siapa menempati slot ke berapa di sapi mana (`kelompok`,
   mis. `SAPI-2026-01`). Ini SELALU manual (admin atau bot WA sebagai
   super_admin), TIDAK ADA trigger otomatis dari pembayaran/registrasi
   (`KurbanController` tidak pernah memanggil `KurbanSlotService`).

Kuota slot per ekor sapi = Settings `kurban.alokasi.sapi` (default 7, lihat
`KurbanSapiSlot::kuota()`) — bukan konstanta hardcode, bisa diubah lewat
Pengaturan.

## 4 aksi mutasi (`dkm_slot_sapi_mutasi`, HANYA super_admin — gate `kas.write.admin`)

| Aksi | `KurbanSlotService` method | Kapan dipakai |
|---|---|---|
| `alokasi` | `alokasikan()` | Taruh 1 shohibul (1 s/d kuota slot) ke sebuah sapi. Kelompok kosong → auto-generate kode sapi baru (`SAPI-<tahun>-NN`). |
| `subsidi` | `subsidi()` | Sapi mepet hari-H, masih ada sisa slot kosong ("gantung") → ditutup atas nama donatur/"Hamba Allah" supaya tidak menggantung; dihitung status `subsidi` (ikut kuota terpakai). |
| `konversi` | `konversiKeKambing()` | Sapi tidak kunjung penuh → X slot dipecah jadi X pendaftaran kambing terpisah (1 slot = 1 ekor kambing, harga dari Settings `kurban.harga.kambing_standar\|premium`). Slot asal ditandai status `dikonversi`. |
| `reshuffle` | `reshuffle()` | Pindah/pecah slot dari satu kelompok sapi ke kelompok lain (gabung 2 sapi yang sama-sama gantung). |

Validasi dibungkus transaksi DB (`DB::transaction` + `lockForUpdate` pada
reshuffle/konversi) — aman dari race condition dua admin edit bersamaan.

## 3 tool baca-saja (publik, siapa saja boleh tanya di WhatsApp/web)

- `dkm_slot_sapi` — status semua sapi atau satu `kelompok` (kuota/terisi/sisa).
- `dkm_slot_sapi_gantung` — daftar sapi yang masih bolong (`0 < terisi < kuota`).
- `dkm_slot_sapi_usulan` — untuk N slot yang diminta, usulan best-fit
  deterministik: pilih sapi gantung dengan SISA PALING PAS dulu (meminimalkan
  slot menggantung di banyak ekor), fallback "usul buka sapi baru" kalau tidak
  ada yang cukup. Algoritma ada di `KurbanSlotService::usulanPenempatan()` —
  bisa dipakai sebagai alat bantu keputusan sebelum panggil `alokasi`.

## Soal "otomatis lewat bot WA"

Benar bot WA BISA eksekusi ke-4 aksi mutasi di atas langsung dari chat — tapi
HANYA kalau yang chat adalah super_admin terverifikasi (sama seperti semua
tool `kas.write.admin` lain). Ini BUKAN otomatis dalam arti sistem jalan
sendiri tanpa keputusan manusia; selalu perlu instruksi eksplisit dari admin
(baik lewat chat maupun form web) — bedanya cuma cara memicu, bukan siapa
yang memutuskan. Marbot/jemaah yang coba aksi mutasi ditolak 403 di middleware
`kas.write.admin`; mereka cuma bisa baca status (3 tool di atas), dan di web
panel aksi mutasi memang dibatasi menu `role:super_admin`.

## Harga pendaftaran kurban (jemaah tanya "patungan bayar berapa")

Ambil live dari `dkm_pengaturan(aksi='lihat')` → `data.kurban`, JANGAN hardcode
angka di jawaban (bisa diubah admin kapan saja). Nama field di situ gampang
salah tafsir, jangan dibaca harfiah dari namanya:

- `estimasi_sapi_patungan` = harga PER ORANG untuk ikut patungan 1 slot sapi
  (mis. Rp17,5jt/orang).
- `estimasi_sapi_perorangan` **BUKAN** "harga per orang" — ini harga BORONG
  SELURUH ekor sapi sendirian (1 orang ambil semua slot kuota). Selalu sama
  dengan `estimasi_sapi_patungan × kurban.alokasi.sapi` (mis. 17,5jt × 7 =
  122,5jt) — kalau hasil kali tidak cocok, settingnya memang sudah diubah
  manual oleh admin, bukan bug baca.
- `estimasi_kambing_biasa`/`estimasi_kambing_premium` = harga per ekor kambing
  (1 orang, bukan patungan — patungan cuma berlaku untuk sapi).

Sebelum menjawab harga ke jemaah, cek juga `kurban.periode_mulai`/`periode_selesai`
di respons yang sama — kalau tanggal hari ini sudah lewat `periode_selesai`,
sebutkan bahwa periode pendaftaran musim ini sudah ditutup (jangan diam-diam
kasih harga seolah masih bisa daftar sekarang).

## Gotcha

- Tidak ada aksi `hapus` di `dkm_slot_sapi_mutasi` — kalau perlu hapus slot
  (data test dll), itu harus langsung di database, tidak bisa lewat chat/tool.
