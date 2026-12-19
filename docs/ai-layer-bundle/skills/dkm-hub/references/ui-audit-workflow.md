# Audit UI/codebase DKM Hub via browser

Dipakai saat owner minta cek tampilan web (screenshot semua halaman, cari
route mati, cek konsistensi Material 3, cek performa) sebelum rilis. Prosedur
di bawah sudah teruji sekali end-to-end (super_admin + marbot + publik).

## 1. Login ke role mana pun untuk browser testing

DKM Hub tidak punya login email/password — semua lewat magic link + OTP.
Untuk browser testing (bukan WhatsApp beneran), kamu sendiri (owner, di
Telegram) boleh panggil `dkm_link_login` langsung dengan `kontak` nomor role
yang mau ditest (lihat tabel user: `docker compose exec -T laravel.test php
artisan tinker --execute="App\Models\User::select('nama','kontak','role')
->get()->each(fn($u)=>print($u->nama.' | '.$u->kontak.' | '.$u->role.PHP_EOL));"`
— kolom usernya `nama`/`kontak`/`role`/`password_hash`/`status`, BUKAN
`name`/`email`). Hasil tool berisi OTP plaintext + link — ini bukan vault
2FA pihak ketiga, jadi boleh langsung dipakai sendiri (`fill_input("#otp",
...)` lalu submit form), bukan kasus yang perlu `browser_vault_enter_code`.

## 2. Link login lewat ngrok akan kena interstitial

Link dari `dkm_link_login` memakai domain ngrok (APP_URL tunnel), dan ngrok
free tier nampilin halaman "You are about to visit..." dulu. Klik lewat JS:
```python
js('''(() => { const b = Array.from(document.querySelectorAll("button,a"))
.find(e => e.textContent.includes("Visit Site")); if (b) b.click(); })()''')
```
Jangan ganti host ke `localhost` buat skip interstitial — signature URL
magic-link terikat ke host asal (ngrok), beda host = ditolak 403.

**Kalau ngrok sama sekali tidak terjangkau di TENGAH sesi** (rotasi domain —
free tier kadang drop & realokasi subdomain baru tanpa pemberitahuan, cek
domain aktual lewat `curl -s http://localhost:4040/api/tunnels` kalau link
lama tiba-tiba 403/404 padahal belum lewat 15 menit — ATAU kuota bandwidth
free tier habis, tunnel menolak semua request baru sampai reset): signed URL
`dkm_link_login` yang SUDAH DIKIRIM terikat ke domain LAMA dan tidak bisa
diperbaiki cuma dengan ganti host di URL (signature HMAC-nya mencakup host,
beda host = signature invalid, bukan cuma soal interstitial). Kalau verifikasi
visual tidak bisa menunggu tunnel pulih, lewati ngrok sama sekali dan test
langsung lewat `http://localhost` (Sail biasanya expose port 80 ke host —
cek `docker compose port laravel.test 80`): bikin route login SEMENTARA
langsung di `routes/web.php` khusus sesi ini:
```php
Route::get('/dev-verif-login-temp/{id}', function ($id) {
    \Illuminate\Support\Facades\Auth::loginUsingId($id);
    return redirect('/admin/dashboard');
});
```
`php artisan route:clear`, buka `/dev-verif-login-temp/<id-user>` di domain
BARU, lalu **WAJIB hapus route ini & `route:clear` lagi SEBELUM commit** —
backup `routes/web.php` dulu (`cp routes/web.php /tmp/web.php.bak`) supaya
restore-nya tinggal `cp` balik, bukan patch manual yang berisiko ikut
menghapus WIP orang lain di file yang sama (lihat poin 10 soal working tree
penuh WIP). Jangan pernah commit route dev-login ini ke branch manapun.

## 3. Simulasi kondisi production: matikan Vite dev server dulu

Kalau dev server jalan (`npm run dev`), file `public/hot` ada dan Laravel
mengarahkan `@vite` ke `http://localhost:5173/...` biarpun halaman dibuka
lewat HTTPS (ngrok). Browser akan BLOK semua CSS/JS itu (mixed content:
halaman HTTPS minta resource HTTP) — hasilnya halaman polos tanpa style sama
sekali, kelihatan kayak web rusak padahal cuma artefak dev-mode. Supaya lihat
tampilan asli (built assets, sama seperti production):
```bash
mv public/hot /tmp/hot.bak   # sebelum audit
# ... lakukan audit screenshot ...
mv /tmp/hot.bak public/hot   # WAJIB kembalikan sebelum selesai sesi
```
Temuan ini juga jadi item wajib di checklist deploy: pastikan server
production menjalankan `npm run build` dan TIDAK ada file `public/hot`
tertinggal, serta `npm run dev` dimatikan — kalau lolos, semua halaman bakal
polos tanpa style begitu diakses via HTTPS asli.

## 4. capture_screenshot() menimpa path yang sama tiap kali

`capture_screenshot()` selalu menulis ke file sementara yang SAMA
(`~/.config/browser-harness/tmp/shot.png`). Kalau mau simpan beberapa bukti
screenshot untuk dilampirkan di laporan akhir, COPY file itu ke path unik
SEGERA setelah tiap capture, sebelum capture berikutnya menimpanya:
```python
import shutil, os
outdir = "/home/DarkSector/.hermes/cache/scratch/dkm_audit_shots"
os.makedirs(outdir, exist_ok=True)
def shot(name):
    p = capture_screenshot()
    shutil.copy(p, f"{outdir}/{name}.png")
```
Juga penting: tiap panggilan tool `mcp__browser_exec` cuma melampirkan SATU
gambar (yang terakhir di-capture dalam kode itu) ke hasil, walau kode
memanggil `capture_screenshot()` beberapa kali. Kalau butuh lihat beberapa
halaman secara visual, navigasi+screenshot SATU halaman per panggilan tool,
jangan digabung dalam satu call kalau semua gambarnya perlu dilihat.

## 5. Jangan pakai cookie sesi browser buat curl paralel

Menyalin cookie `laravel-session` dari browser (via `cdp('Network.getCookies')`)
lalu dipakai ulang di `curl` terpisah BISA bikin sesi browser aslinya
ke-logout (kemungkinan rotasi/invalidasi session di server begitu ada request
asing pakai cookie yang sama). Kalau mau cek banyak route sekaligus
(status code, redirect, response time), JANGAN re-use cookie di curl —
lakukan salah satu dari ini:
- Cek lewat `fetch()` DI DALAM konteks browser yang sama (`js('fetch(...)')`),
  tapi batasi ke sedikit URL per panggilan (5-8), karena `Runtime.evaluate`
  via CDP punya timeout keras 5 detik walau `timeout_s` tool di-set lebih
  tinggi — loop fetch sekuensial ke puluhan URL dalam satu `js()` call akan
  timeout duluan sebelum selesai.
- Atau terima bahwa kalau butuh curl, re-login ulang browser pakai magic
  link baru setelahnya (login itu murah, tinggal minta `dkm_link_login` lagi).

## 6. Deteksi halaman lemot/DOM bengkak tanpa screenshot manual tiap elemen

Kalau sebuah halaman kerasa lambat atau `page_info()['ph']` (page height)
ganjil besar padahal kontennya kelihatan dikit, cek elemen mana yang
sebenarnya memblow up tinggi dokumen (sering kejadian: versi "card" mobile
ikut dirender penuh walau disembunyikan CSS `display` breakpoint, bukan
di-skip render-nya sama sekali):
```python
js('''(() => {
  const all = document.querySelectorAll('body *');
  let big = [];
  for (const el of all) {
    const h = el.getBoundingClientRect().height;
    if (h > 5000) big.push([el.tagName, el.className, Math.round(h)]);
  }
  return JSON.stringify(big.slice(0,20));
})()''')
```
Turun satu level ke children dari elemen besar yang ketemu (`el.children`)
sampai ketemu node yang jumlahnya banyak/berulang — itu biasanya daftar yang
tidak dipaginasi/tidak di-virtualize.

## 7. Cek kesehatan route secara massal (deteksi "route mati")

Ambil daftar route GET tanpa parameter dulu:
```bash
docker compose exec -T laravel.test php artisan route:list --json > /tmp/routes.json
```
Filter yang `'{' not in uri` di Python, lalu curl satu-satu (gunakan header
`Host: <domain-ngrok>` dan `X-Forwarded-Proto: https` kalau app butuh itu
buat signed URL/redirect logic) sambil masih login via cookie segar (lihat
poin 5 soal risiko re-use cookie). Status `404` pada endpoint publik BISA
jadi fitur disengaja (mis. pendaftaran kurban ditutup di luar musim via
`abort(404, 'pesan custom')`) — sebelum lapor sebagai bug, baca controller-nya:
kalau pesan custom di `abort()` tidak muncul di halaman error yang dilihat
user (cuma template generik "halaman tidak ditemukan"), itu baru valid
dilaporkan sebagai gap UX (pesan ketutup, bukan dead route).

## 8. Ukur performa lewat test-kernel Laravel, bukan stopwatch browser

Waktu-muat yang diukur lewat `goto_url`+`wait_for_load` di browser tidak
reliabel untuk audit performa — interstitial ngrok, mixed-content CSS gagal,
dan timeout keras 5 detik `Page.navigate` (lihat poin 5) semua mendistorsi
angka. Jauh lebih akurat dan cepat: panggil kernel HTTP Laravel langsung
lewat tinker, tanpa jaringan/browser sama sekali, sekalian aktifkan query log
buat deteksi N+1:
```php
$u = App\Models\User::where('role','super_admin')->first();
DB::enableQueryLog();
$t0 = microtime(true);
$resp = app(Illuminate\Contracts\Http\Kernel::class)->handle(
    tap(Illuminate\Http\Request::create('/admin/modul/agenda','GET'), function($r) use ($u) {
        auth()->login($u);
    })
);
$t1 = microtime(true);
$log = DB::getQueryLog();
echo 'time='.round(($t1-$t0)*1000).'ms query='.count($log);
```
Kalau jumlah query mencurigakan tinggi, kelompokkan per pola SQL (ganti angka
literal jadi `N` via regex) dan `arsort()` buat temukan query yang terulang
ratusan/ribuan kali — jauh lebih cepat daripada membaca query log satu-satu.

## 8b. Cek cepat: modal/dialog Material Web (`<md-dialog>`) tidak muncul

Kalau laporan bug bilang "klik tombol, popup/dialog tidak muncul" atau
"form malah nongol di bawah halaman" pada komponen `<x-m3.dialog>`, JANGAN
langsung curigai logic JS-nya. Diagnosis 10 detik di console browser:
```js
customElements.get('md-dialog')   // harus return class, bukan undefined
document.getElementById('<id-dialog>').show   // harus 'function', bukan undefined
```
Kalau `undefined`/`undefined` — custom element `@material/web/dialog/dialog.js`
belum ter-upgrade sama sekali, hampir selalu karena JS gagal load (lihat
poin 3: mixed-content dev-server). Elemen `<md-dialog>` yang belum di-upgrade
browser akan tampil sebagai block polos berisi SEMUA konten slot-nya (persis
gejala "form nongol di bawah halaman") karena shadow-DOM/hide-by-default-nya
belum aktif. Perbaiki akar masalahnya (matikan dev server, `npm run build`)
lalu test ulang SEBELUM menuduh kode dialognya salah — pola ini sering
menjelaskan banyak laporan bug yang kelihatannya berbeda-beda sekaligus
(satu root cause, banyak gejala di halaman berbeda).

## 8c. Audit cepat: seberapa jauh `@material/web` BENAR-BENAR dipakai

Kalau diminta audit "apakah sudah pakai Material Web / MD3 Google secara
menyeluruh", jangan cuma cek `package.json` (terpasang != dipakai luas).
Urutan cek yang terbukti cepat nemuin kesenjangan klaim-vs-realita:
```bash
# 1. Komponen apa saja yang BENAR-BENAR diimpor & ter-register
cat resources/js/m3.js   # tiap <md-xxx> yang TIDAK ada di sini tidak akan pernah upgrade

# 2. Dari komponen Blade x-m3.*, mana yang Web Component asli vs Tailwind tiruan
for f in resources/views/components/m3/*.blade.php; do
  grep -q "<md-" "$f" && echo "[WEB COMPONENT ASLI] $f" || echo "[TAILWIND MIMIK] $f"
done

# 3. Dynamic Color (ciri khas M3: tonal palette digenerate dari seed color)
grep -rn "material-color-utilities\|argbFromHex\|Hct\.from\|themeFromSourceColor" resources/ package.json
# 0 hasil = semua warna hex statis dicopy manual, BUKAN dynamic color sungguhan

# 4. Type Scale M3 (display/headline/title/body/label)
grep -rn "md-sys-typescale\|md-typescale" resources/
# 0 hasil = tipografi murni token Tailwind custom, bukan sistem skala M3

# 5. Dua sistem token warna paralel yang harus disinkron manual (sumber drift)
grep -c "^\s*--color-" resources/css/app.css          # token Tailwind custom
grep -c "^\s*--md-sys-color-" resources/css/m3-mapping.css   # token khusus komponen <md-*>
```
Kesimpulan yang biasanya keluar dari pola ini: proyek MEMASANG `@material/web`
tapi memperlakukannya sebagai sumber token warna + segelintir komponen
opsional (button/textfield/dialog/list), bukan fondasi UI — mayoritas
tampilan sebenarnya Tailwind custom design system yang *terinspirasi* M3
(nama token/bentuk/warna mirip), bukan M3 asli. Laporkan dengan angka
konkret (berapa file WC asli vs tiruan, berapa komponen diimpor dari
puluhan yang tersedia), bukan kesan subjektif "sudah lumayan MD3".

## 8d. Ganti ikon yang tidak ada di Material Symbols (mis. "logo sapi" utk kurban)

Google Material Symbols (font ikon satu-satunya yang dipakai app ini, lihat
8c) TIDAK punya glyph untuk banyak konsep domain (sapi/ternak adalah contoh
nyata — opsi terdekat `cruelty_free`/kelinci dan `pets`/jejak kaki generik
keduanya salah makna).

**WAJIB DULU, sebelum menggambar SVG apa pun:** `grep -rln "<x-icon-\|x-icon-"
resources/views/` dan `ls resources/views/components/*.blade.php | grep -i
<konsep>` — cek apakah ikon itu SUDAH ada sebagai komponen Blade terpisah
(bukan di bawah `components/m3/`), kemungkinan besar dipakai di halaman
publik/landing yang jarang disentuh saat kerja di sisi admin. Kejadian nyata:
sempat digambar ulang SVG sapi custom (outline/stroke, viewBox 24x24) buat
sisi admin, padahal `resources/views/components/icon-sapi.blade.php`
(filled-style, viewBox 256x256) SUDAH ADA dan dipakai di `public/home.blade.php`
— ketahuan belakangan dari screenshot user yang menunjukkan ikon sapi BEDA
di halaman publik vs admin, bukan dari pengecekan di awal. Baru kalau benar2
tidak ada komponen sejenis di mana pun, lanjut bikin SVG baru.

Jangan tambah font/library ikon kedua cuma untuk satu
glyph (melanggar "jangan tambah dependency baru" di SKILL.md poin 5). Pola
yang terbukti kerja: pakai ulang komponen SVG yang sudah ada (atau, kalau
memang belum ada di mana pun, bikin SVG inline custom sebagai komponen Blade
sendiri — `stroke="currentColor"` biar ikut warna teks sekitar, gaya garis
outline konsisten sama Material Symbols Outlined), bungkus dalam komponen
`components/m3/ikon-<nama>.blade.php` (kalau cuma memanggil ulang komponen
publik yang sudah ada, ini jadi wrapper tipis + `width`/`height` => `'1em'`
supaya ukurannya tetap ikut kelas `text-[Npx]` yang dipakai di semua
pemanggil, karena SVG filled-viewBox tidak otomatis merespons font-size
seperti ligature font), lalu bikin SATU komponen dispatcher (`components/m3/ikon.blade.php`,
`@props(['nama'])`) yang `@if ($nama === '<khusus>') <x-m3.ikon-<nama> ... />
@else <span class="material-symbols-outlined">{{ $nama }}</span> @endif`.
Ganti SEMUA render-site mentah (`<span class="material-symbols-outlined">`)
di komponen bersama (`tombol.blade.php`, `keadaan-kosong.blade.php`, partial
sidebar) supaya pakai dispatcher ini — sekali ganti, otomatis berlaku semua
pemakai komponen itu, tidak perlu sentuh satu-satu titik panggil.

Setelah dispatcher siap, cari SEMUA titik yang perlu ganti NAMA ikon lama ke
nama baru — ikon yang sama bisa muncul di 3 bentuk render yang BEDA, ketiganya
harus di-grep terpisah (grep satu bentuk saja akan melewatkan sisanya):
```bash
grep -rn "ikon=\"<lama>\"\|>​<lama>​<" resources/views/        # 1. prop Blade & span langsung
grep -rn "'icon' => '<lama>'\|'ikon' => '<lama>'" app/ resources/views/   # 2. array PHP (dashboard quick-action, menu config)
grep -rn "icon: '<lama>'" resources/views/                   # 3. object data Alpine.js/JS (drawer dinamis, dsb)
```
Bentuk ke-3 (Alpine `x-text="...icon"`) TIDAK bisa diganti cukup lewat Blade
— itu dirender client-side dari string JS, bukan di-compile server. Untuk
kasus itu: tambahkan `<x-m3.ikon-<nama> x-show="kondisiNilaiIkon === '<baru>'" x-cloak />`
sebagai elemen SEJAJAR (sibling) dari span ligature yang sudah ada, lalu beri
span aslinya `x-show="!(kondisi yang sama)"` supaya keduanya saling eksklusif
— JANGAN coba suntik SVG via `x-text` (x-text cuma bisa isi teks, tidak bisa
render markup HTML/SVG).

Setelah ganti nama ikon di config/array, WAJIB render ulang lewat tinker
(lihat pola 7a di SKILL.md) dan cek SVG benar-benar keluar di HTML, bukan
cuma `php -l` bersih:
```bash
echo 'tanda-khas-path-svg masih ada: '.(str_contains($body, '<potongan-path-unik>')?'YA':'TIDAK')
```
Gunakan satu potongan `path d="..."` yang unik dari SVG sebagai penanda,
karena `grep`/`str_contains` nama ikon lama (`cruelty_free`) hanya membuktikan
ABSEN, bukan bahwa penggantinya benar-benar MUNCUL.

## 8e. Pesan "Sesi halaman sudah lama tidak aktif"/419 BISA jadi meta csrf-token hilang, bukan sesi beneran kedaluwarsa

Halaman yang pakai `fetch()` JS (bukan `<form>`+`@csrf` biasa) biasanya baca
token dari `document.querySelector('meta[name="csrf-token"]')?.content`. Kalau
layout yang dipakai halaman itu TIDAK PERNAH punya tag `<meta name="csrf-token"
content="{{ csrf_token() }}">` di `<head>`, token yang dikirim SELALU string
kosong — Laravel membalas 419 pada SETIAP request, di sesi manapun, baru
login atau lama, selamanya begitu sampai meta-nya ditambahkan. Pesan generik
yang ditulis frontend untuk kasus 419 ("sesi sudah lama tidak aktif, muat
ulang") gampang menyesatkan diagnosis ke arah "session timeout" padahal bukan
itu akar masalahnya.

**Jangan percaya pesan error di layar begitu saja.** Sebelum menyimpulkan
"session timeout" atau "user perlu login ulang": reproduksi dengan sesi
BENAR-BENAR baru (`dkm_link_login` fresh + halaman baru dibuka, bukan tab
lama) — kalau 419 TETAP muncul di sesi yang baru login detik itu juga, itu
bukan soal timeout, cek dulu:
```js
document.querySelector('meta[name="csrf-token"]')?.content || 'META TIDAK ADA/KOSONG'
```
Kalau kosong/tidak ada, cek layout yang di-`@extends` halaman itu (`layouts.panel`
/ `layouts.portal` / layout lain) — tambahkan `<meta name="csrf-token"
content="{{ csrf_token() }}">` di `<head>`-nya. Perbaikan satu baris di SATU
layout otomatis menutup bug yang sama di SEMUA halaman turunannya yang pakai
`fetch()`+header `X-CSRF-TOKEN`, bukan perlu ditambal per halaman.

## 8f. Mengisi & submit form Alpine.js (`x-model`, `@submit.prevent`) lewat browser otomatis

`fill_input()` men-set `.value` DOM tapi TIDAK SELALU memicu listener yang
dibutuhkan Alpine `x-model` untuk update state internal-nya — hasilnya field
terlihat terisi di screenshot tapi `manualCode`/state Alpine yang sebenarnya
tetap kosong, dan submit berikutnya gagal diam-diam (atau salah-kira tombol
submit-nya elemen lain). Sebelum mengisi form Alpine: `js('''el.closest("form").outerHTML''')`
dulu untuk lihat struktur asli (`x-model` pada input mana, `@submit.prevent="fn()"`
pada form mana) — JANGAN tebak `nextElementSibling` sebagai tombol submit,
baca markup-nya dulu. Pola yang terbukti kerja:
```python
js('''(() => {
  const input = document.querySelector('<selector>');
  const setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value').set;
  setter.call(input, '<nilai>');
  input.dispatchEvent(new Event('input', { bubbles: true }));
})()''')
js('document.querySelector("<selector>").closest("form").requestSubmit()')
```
Native property setter (bukan `input.value = ...` langsung, yang kadang
kena-cache oleh React/Alpine proxy) + `dispatchEvent('input', {bubbles:true})`
memastikan Alpine `x-model` benar-benar ter-update, dan `form.requestSubmit()`
memicu `@submit.prevent` handler-nya dengan benar (bukan `button.click()` ke
elemen yang belum tentu tombol submit yang benar).

## 8g. Ligature icon di `textContent` bikin selector teks persis gagal cocok — pakai `Alpine.$data()` langsung

Menemukan tombol lewat `Array.from(document.querySelectorAll('button')).find(e
=> e.textContent.trim() === 'Terapkan')` BISA gagal diam-diam (tidak error,
cuma tidak pernah match) kalau tombol itu juga berisi ikon Material Symbols
— font ligature merender glyph dari TEKS literal (`<span
class="material-symbols-outlined">check</span>`), jadi `textContent` tombol
sebenarnya `"checkTerapkan"` atau `"check Terapkan"`, bukan `"Terapkan"`
persis. Klik yang tidak pernah kena elemen manapun ini mudah disalahtafsir
sebagai "backend/Alpine-nya tidak merespons", padahal state Alpine-nya sendiri
tidak pernah tersentuh sama sekali.

**Cara jauh lebih reliable untuk testing/debug komponen Alpine lewat
`mcp__browser_exec`:** panggil method/baca state LANGSUNG lewat
`window.Alpine.$data(el)`, skip pencarian tombol dan event click sama sekali:
```python
result = js('''(async () => {
  const el = document.querySelector('[x-data^="namaKomponen"]');
  const data = window.Alpine.$data(el);
  await data.namaMethodAsync();   // panggil langsung, sama seperti @click memanggilnya
  return JSON.stringify({ field1: data.field1, field2: !!data.field2 });
})()''')
```
Ini membuktikan logic Alpine-nya sendiri benar (atau salah) TANPA tergantung
selector DOM yang rapuh — kalau mau SEKALIGUS membuktikan tombolnya benar2
bisa diklik user sungguhan, pakai `includes()` bukan `===` pada pengecekan
teks (`e.textContent.includes('Terapkan')`, bukan `.trim() === 'Terapkan'`),
atau cocokkan lewat atribut lain yang tidak ikut tercampur ligature
(`@click` handler string, `id`, atau posisi DOM relatif terhadap label lain).

## 8h. Sebelum mempersempit middleware route yang dipakai BERSAMA (RBAC tightening): audit referensi view dulu, jangan tebak

Kalau diminta "role X tidak boleh lagi akses halaman Y", jangan langsung
ganti `role:a|b` jadi `role:b` di route group begitu saja — route POST/PUT/
DELETE di bawah prefix yang sama BISA jadi backend bersama yang dipanggil
langsung oleh halaman role lain (nama route dipakai di `route('nama.route')`
dari blade admin DAN blade posko/marbot sekaligus), bukan cuma dipakai oleh
halaman yang mau dikunci. Mempersempit middleware tanpa cek ini mematahkan
fitur role yang TIDAK diminta untuk dibatasi sama sekali.

Urutan audit WAJIB sebelum ubah middleware:
```bash
# 1. Untuk SETIAP route name dalam grup yang mau dipersempit, cek siapa saja yang memanggilnya
grep -rn "route('<nama.route>')" resources/views/admin/ resources/views/public/ resources/views/app/
# 2. Kalau muncul di view milik role yang TETAP harus bisa akses (mis. admin/kurban/index.blade.php
#    submit ke route yang sama dgn posko/marbot) -- route itu HARUS tetap multi-role,
#    pisahkan ke grup middleware terpisah, JANGAN ikut dipersempit.
# 3. Cek juga pola `request()->is('admin*') ? route('admin.x') : route('x')` -- ini nama BEDA
#    utk view yg SAMA, tandanya arsitektur sudah punya pasangan khusus per-role; route
#    non-admin aman dipersempit karena admin sudah punya jalur sendiri.
```
Setelah ubah, verifikasi LIVE dgn akun asli kedua role (bukan cuma baca kode):
route view yg dikunci harus 403 utk role yg dibatasi, TAPI route backend
bersama yg sengaja dibiarkan tetap harus 200 utk kedua role.

**Kebalikannya juga terjadi: menambah link BARU ke route name yang SALAH
grup role.** App ini sering punya DUA route NAME beda utk "halaman yang sama
secara konsep" tapi di-gate ke role berbeda (mis. `kurban.slot-sapi` di grup
`role:marbot` prefix `posko/`, VS `admin.kurban.slot-sapi` di grup admin) --
kalau nambah tombol/link baru dan asal pakai nama route yang "kedengarannya
cocok" (tanpa cek prefix grup middleware-nya), super_admin sendiri bisa
kena 403 di halaman MILIKNYA SENDIRI. Sebelum `route('<nama>', [...])` di
view admin, cek `php artisan route:list | grep '<nama>'` dan pastikan nama
yang dipilih ada di grup middleware yang SESUAI dgn halaman tempat link itu
ditaruh -- bukan cuma nama yang paling pendek/familiar.

## 8i. Audit middleware/role-gate yang pernah diubah: cek juga UI-nya, bukan cuma route

Kalau backend route sudah lama dikunci ke satu role (mis. `role:super_admin`
saja) TAPI blade view yang menampilkan form/tombol aksi itu dipakai BERSAMA
oleh role lain (view yang sama dirender di `/admin/*` dan `/posko/*` lewat
`@extends` kondisional atau URL berbeda) dan TIDAK ADA pengecekan role di
dalam blade-nya — role yang dibatasi tetap MELIHAT form lengkap yang
kelihatan bisa dipakai, isi, klik submit, baru dapat 403. Form yang
menipu begini lebih buruk dari sekadar dikunci bersih, karena user sudah
invest waktu isi form sebelum ditolak.

Fix: bungkus BLOK UI (bukan cuma tombol submit) dengan
`@if (auth()->user()->hasRole('<role-yang-boleh>'))` ... `@else` tampilkan
kartu info singkat ke role yang tidak boleh ("X hanya bisa dilakukan
pengurus") `@endif`. Cek SEMUA form/aksi di halaman itu satu-satu (page bisa
punya beberapa blok independen dgn kebutuhan role berbeda-beda, bukan cuma
satu `@if` global di awal file) -- baca komentar PRD lama di route (`// Tetap
HANYA Super Admin; marbot cukup melihat usulan & status`) sebagai sumber
kebenaran niat desain, bukan menebak dari nama tombol.

## 8j. Bulk-rename token CSS/Tailwind lewat `sed`: `\b` tidak berhenti di akhir kata yang kamu maksud

Mengganti nama token lintas-file (mis. migrasi `bg-emerald`/`text-brand` ke
`bg-primary`/`text-primary`) lewat `sed -E 's/\btoken-lama\b/token-baru/g'`
TERLIHAT aman tapi `\b` cuma menandai batas word-char/non-word-char --
`-` dianggap non-word, jadi `\btoken-lama\b` JUGA match di dalam
`token-lama-soft`, `token-lama-deep`, `token-lama-bright/20` (varian
ber-akhiran lain yang SENGAJA beda makna/tidak ikut diganti). Hasilnya
class baru yang TIDAK PERNAH ADA di stylesheet (`text-primary-soft`,
`bg-primary-deep`) -- tidak error di `php -l`, CSS build tetap sukses,
tapi elemen itu diam-diam kehilangan styling (fallback browser default)
karena class-nya tidak dikenali Tailwind.

Juga rawan korupsi opacity-suffix: `bg-token-lama-bright/20` (modifier
opacity milik VARIAN, bukan token dasar) bisa ikut ganti jadi
`bg-primary/90/20` (dua modifier bertumpuk, syntax Tailwind tidak valid)
kalau varian itu sendiri dipetakan ke `token-baru/90` di aturan sed lain.

**Urutan sed yang aman:** proses varian BER-AKHIRAN (mid/bright/light/soft/
deep, dll) LEBIH DULU dengan pattern utuh (`hover:bg-token-lama-bright`)
SEBELUM memproses token bare (`\btoken-lama\b`) -- supaya token bare tidak
sempat "menyerobot" bagian dari nama varian yang lebih panjang. Verifikasi
SETELAH sed (wajib, bukan opsional):
```bash
# cari compound suffix yang tidak sah (token-baru diikuti huruf -- harusnya cuma -container/-fixed/dll)
grep -rPho '\b(bg|text|border|ring)-<token-baru>-[a-z]+\b' <file...> | sort -u
# cari opacity ganda
grep -rn '<token-baru>/[0-9]+/[0-9]+' <file...>
```
Temukan hasil mencurigakan -> baca konteks baris itu, tentukan apakah
varian itu memang HARUS ikut token baru (perbaiki manual) atau memang
sengaja beda makna dan harus dikembalikan ke nama lama (revert baris itu
saja). Jangan anggap `php -l` bersih + CSS build sukses sebagai bukti
rename-nya benar -- keduanya tidak mendeteksi nama class yang salah ketik/
tidak dikenal, cuma mendeteksi syntax PHP/CSS yang rusak.

## 8k. Angka keuangan di tabel/kartu berbeda padahal data sumbernya SAMA -- curigai dua jalur hitung yang tidak disinkron, bukan data hilang

Kalau laporan bug bilang "tiba-tiba semua angka jadi 0" pada tabel rekap
keuangan (kas/infak/zakat), JANGAN asumsikan data hilang/ter-reset. Cek dulu
kolom MENTAH di database:
```bash
docker compose exec -T laravel.test php artisan tinker --execute="
DB::table('<tabel>')->orderByDesc('<kolom_tanggal>')->limit(5)->get()->each(fn(\$r)=>print(json_encode(\$r).PHP_EOL));
"
```
Kalau kolom mentahnya TERNYATA berisi angka asli (bukan 0) -- data tidak
hilang, baru salah tampil. Pola yang sudah terjadi di codebase ini: fitur
"hitung otomatis dari kas" menyimpan hasilnya ke kolom TERPISAH (mis.
`kas_tunai_otomatis`), sementara kolom lama (`jumlah_tunai`) tetap ada utk
input manual -- satu service method (mis. `InfakJumatService::rekapTerakhir()`)
sudah benar menggabungkan `jumlah_tunai + kas_tunai_otomatis + jumlah_transfer`
utk kartu ringkasan, tapi TABEL RIWAYAT di bawahnya ditulis sebelum kolom
otomatis itu ada dan tidak pernah di-update ikut skema baru -- masih baca
`jumlah_tunai` doang, hasilnya 0 walau datanya utuh.

**Cara cepat ketemu service method otoritatif yang sudah benar:** grep nama
kolom yang dicurigai salah, cari method yang MENJUMLAHKAN lebih dari satu
kolom untuknya:
```bash
grep -rn "<kolom_curiga>" app/Services/ | grep -i "total\|jumlah\|rekap"
```
Kalau ketemu formula resmi di satu tempat (biasanya nama method
`rekapTerakhir`/`hitungTotal`/semacamnya), itulah formula yang harus
direplikasi di SEMUA render lain (tabel riwayat, export PDF/Excel, API) --
jangan biarkan satu Blade view punya formula sendiri yang beda dari service.
Setiap kali menambah kolom baru ke tabel keuangan yang sudah py service
perhitungan, audit SEMUA tempat yang me-render kolom lama itu, bukan cuma
tempat yang diminta ditambah fiturnya.

## 8l. Dynamic Color: ada token statis legacy (`brand`/`emerald`/dll) TERPISAH dari token M3 dinamis -- jangan kira semua `--color-*` ikut berubah

`resources/css/app.css` punya DUA kelompok custom property yang namanya
mirip tapi perilakunya beda total: `--color-primary`/`--color-secondary`/
`--color-tertiary`/dst (token M3 SEMANTIK, di-override oleh
`public/css/tema-dinamis.css` saat Dynamic Color aktif) VS `--color-brand`,
`--color-brand-mid`, `--color-emerald`, `--color-emerald-bright`, `--color-gold`,
`--color-cobalt`, dll (token BRAND LEGACY, hardcode permanen, TIDAK PERNAH
disentuh generator warna). Kelas Tailwind yang memakai token legacy ini
(`bg-brand`, `text-emerald`, `hover:bg-emerald-light`, dst) akan terlihat
normal saat dicek sekilas (warnanya tetap hijau/emas sesuai desain lama)
tapi TIDAK PERNAH berubah kalau logo/seed warna diganti -- gejala paling
kentara: tombol/ikon balik ke hijau default pas di-hover padahal halaman
secara keseluruhan sudah ikut warna baru.

Sebelum menyatakan suatu halaman "sudah ikut Dynamic Color", grep token
legacy BARE (bukan yang ber-angka seperti Tailwind default `emerald-600`,
itu palet generik tidak terkait brand, jangan disentuh):
```bash
grep -rPno "(hover:|group-hover:)?\b(bg|text|border|ring)-(brand|emerald)(-[a-z]+)?\b" resources/views/ | grep -v -- '-[0-9]'
```
Kalau ketemu, migrasi ke token M3 (`brand`→`primary`, `emerald`→`primary`,
varian darken-on-hover spt `brand-mid`/`emerald-bright`/`emerald-light`
→ `primary/90` opacity, BUKAN `primary-container` yang pastel -- supaya
tidak menabrak teks putih yang menyertainya). Ikuti prosedur sed aman di
8j, dan JANGAN sentuh varian yang sengaja statis (mis. `brand-soft`/
`brand-deep` dipakai di widget hero navy gelap yang memang didesain
tidak ikut dynamic, sama seperti keputusan warna statis di flyer Jumat).

## 8m. Bot (WhatsApp) dan Website punya RBAC terpisah untuk aksi yang SAMA -- audit keduanya, konfirmasi arah fix ke owner

Laporan "role X ditolak di bot tapi bisa di website" (atau sebaliknya)
bukan otomatis bug satu sisi -- app ini menggerbang aksi yang sama lewat
DUA jalur independen yang bisa saja sengaja/tidak sengaja berbeda kebijakan:
middleware route API (`kas.write.admin`/`kas.write.tunai`/dst di
`routes/api.php` + `bootstrap/app.php`) DAN pengecekan role internal di
tool MCP (`app/Mcp/Tools/Dkm*.php`, blok awal method `jalan()` yang cek
`DkmHub::peran($kontak)`). Keduanya harus diaudit terpisah -- benerin
hanya satu sisi (mis. cuma ubah tool MCP) tidak cukup kalau middleware API
di baliknya masih fail-closed ke role lama.

**Jangan asumsikan arah fix** (buka yang ketat, atau kunci yang longgar)
tanpa konfirmasi -- kedua arah sama-sama valid tergantung niat desain asli
(kadang website yang salah longgar, kadang bot yang salah ketat). Audit
dulu baca komentar PRD di kedua sisi (route web, route api, tool MCP) utk
cari pernyataan niat eksplisit, lalu `clarify` ke owner sebelum ubah apa pun.
Kalau owner pilih "buka sisi yang ketat": cek middleware yang dipakai
(`EnsureKasWriteAccess` di app ini sudah punya mode 'tunai' = super_admin
ATAU marbot, dgn logic identik ke mode lain -- tambah alias middleware baru
yg reuse mode itu lebih murah daripada bikin middleware baru dari nol).
Scope fix SEPERSIS yang disetujui (mis. "tambah/ubah boleh" bukan berarti
"hapus" ikut dibuka) -- verifikasi NEGATIF-nya juga (aksi yang TETAP harus
ditolak benar-benar masih ditolak), bukan cuma verifikasi aksi yg dibuka.

## 8n. Setelah ubah kode PHP yang diverifikasi lewat panggilan tool MCP/bot langsung (bukan browser): restart container, bukan cuma `optimize:clear`

`php artisan optimize:clear`/`config:clear`/`route:clear` dari CLI jalan di
proses PHP SATU-OFF yang terpisah dari PHP-FPM worker yang benar-benar
melayani request HTTP/API -- kalau PHP-FPM worker punya opcache sendiri
(default di banyak setup), kode lama TETAP terpakai sampai worker itu
sendiri di-restart, walau `optimize:clear` sukses tanpa galat dan artisan
bilang semua cache "DONE". Gejala: ubah route/middleware/tool MCP, test
lewat `mcp__tool_call` langsung, masih dapat hasil/pesan dari kode LAMA
persis, padahal `php -l` bersih dan file di disk sudah benar.

Setelah ubah file yang akan diverifikasi via panggilan tool MCP langsung
(bukan lewat browser, yang biasanya hit proses lain / ter-refresh wajar):
```bash
docker compose exec -T laravel.test php artisan optimize:clear
docker compose restart laravel.test   # WAJIB, bukan opsional, utk opcache worker
sleep 3 && curl -s -o /dev/null -w "%{http_code}\n" http://localhost/
```
Baru lakukan panggilan tool verifikasi setelah restart ini -- kalau masih
dapat perilaku lama setelah restart, baru curigai kode/logic-nya sendiri.

## 8o. `assertSee`/audit visual gagal nemu teks yang JELAS ADA di file blade -- cek dulu apakah file itu benar-benar yang di-render

Kalau teks yang dicari via `assertSee` atau screenshot visual tidak pernah
muncul padahal `grep` membuktikan teks itu ADA persis di sebuah file blade,
jangan langsung simpulkan "UI berubah, fix test-nya" -- cek dulu apakah
controller BENAR-BENAR me-return view itu: `grep -n "return view("
App/Http/Controllers/<Controller>.php` lalu cocokkan nama view-nya ke path
file (Laravel `view('folder.index')` -> `resources/views/folder/index.blade.php`,
BUKAN otomatis file manapun yang isinya mirip). Proyek ini (migrasi M3
bertahap) punya pasangan file blade duplikat -- satu REDESIGN M3 yang sudah
diedit tapi belum pernah di-wire ke route manapun, satu lagi versi LAMA yang
masih live dirender -- isi dan styling-nya mirip/nyaris identik tapi teks
literal bisa beda tipis (lihat juga 8l soal drift token). Kalau ketemu
pasangan begini saat audit Fase C/D, laporkan sebagai file yatim (orphan)
ke owner -- jangan asumsikan salah satunya "benar" tanpa ditanya mana yang
mau dipakai.

## 8p. Jangan jalankan isolasi mahal (reapply di atas commit lama) untuk SETIAP file dirty -- cuma untuk yang struktur HEAD-nya beda total

Working tree dengan ratusan file `M`/`??` BUKAN berarti tiap file butuh
prosedur isolasi (timpa versi bersih, reapply patch, verifikasi diff --stat,
restore WIP) sebelum commit -- itu cuma untuk kasus langka di mana commit
terakhir di HEAD dan working tree sudah DIVERGEN STRUKTURAL (nama komponen/
markup/token beda total, bukan cuma beda baris). Cek dulu per file dengan
`git diff HEAD -- <file>`: kalau isinya satu perubahan koheren & bertujuan
jelas (rename token tema yang konsisten, komentar `// FIX <penjelasan>` yang
menerangkan SATU perbaikan, redesign UI yang utuh) -- itu AMAN di-`git add`
langsung per-modul (dikelompokkan per direktori/fitur) tanpa isolasi,
walau diff-nya ratusan baris. Isolasi penuh baru wajib kalau `git add`
percobaan menunjukkan file itu mencampur BEBERAPA keputusan tidak terkait
(tidak bisa dijelaskan satu commit message), atau `git show
origin/main:path` dipakai sebagai basis reapply dan `old_string` tidak
pernah ketemu (baseline sudah terlalu beda, lihat poin isolasi di bawah).

## 8q. Dynamic Color: `text-white`/`bg-white` hardcode di atas `bg-primary`/`bg-secondary`/`bg-tertiary` SOLID (bukan `-container`) adalah bug paling umum & paling menyebar

Beda dari 8l (token brand/emerald statis yang TIDAK PERNAH ikut tema): ini
adalah kasus token-nya SUDAH benar dinamis (`bg-primary`) tapi warna teks di
atasnya di-hardcode `text-white` alih-alih token kontras `text-on-primary`/
`text-on-secondary`/`text-on-tertiary`. Selama seed warna dari logo masjid
kebetulan gelap, bug ini tidak kelihatan -- begitu logo baru menghasilkan
primary yang terang/pucat, teks putih di atasnya jadi nyaris tak terbaca.
Pola ini SISTEMIK: biasanya satu hero-card/topbar di-copy-paste ke banyak
halaman (ditemukan di topbar admin, topbar app-mobile, dan 10+ halaman PWA
sekaligus dari satu template yang sama) -- begitu ketemu satu, grep SELURUH
pohon view untuk pola yang sama, jangan anggap cukup kalau sudah benerin
satu halaman contoh.

Cara temukan (bg solid, BUKAN varian `-container` yang memang harus pasangan
dengan `text-on-*-container`, dan BUKAN `bg-success`/`bg-error`/`bg-warning`
yang di proyek ini memang didefinisikan tetap putih di `app.css` --
`--color-on-success: #FFFFFF` dst, jadi `text-white` di situ sudah identik
dengan token resminya, bukan bug):
```bash
grep -rnoE 'class="[^"]*"' resources/views | grep -E 'bg-(primary|secondary|tertiary)(\s|/)' | grep -v 'container' | grep 'text-white'
```
Fix: `text-white` -> `text-on-primary`/`text-on-secondary`/`text-on-tertiary`
sesuai `bg-*` pasangannya (termasuk varian `hover:`/`group-hover:`/`:class="..."` Alpine
ternary -- proses KETIGA bentuk itu, bukan cuma class statis). Kalau ada JS
vanilla yang `classList.add/remove('text-white')` untuk toggle state aktif
(bukan Alpine `:class`), update STRING literalnya juga supaya tetap sinkron
dengan class awal di HTML -- kalau tidak, `classList.remove('text-white')`
jadi no-op diam-diam karena class yang sebenarnya sudah `text-on-primary`.
Setelah ganti, render tiap halaman yang disentuh lewat kernel Laravel
(`$kernel->handle(Request::create($path,'GET'))`, lihat poin 8 soal kenapa
bukan browser) dan pastikan 200 -- bukan cuma `php -l`, karena fuzzy-replace
di banyak file dengan blok yang nyaris identik gampang salah sasaran
(lihat 8r).

## 8r. Patch tool (fuzzy-match) bisa salah sasaran & merusak syntax kalau file punya beberapa blok yang NYARIS identik

Tool `patch`/`skill_manage patch` toleran terhadap perbedaan whitespace/
indentasi kecil (strategi fuzzy-match) -- ini berbahaya di Blade/Alpine yang
sering punya beberapa elemen dengan struktur mirip tapi atribut beda tipis
(mis. `:class="..."` Alpine vs `class="..."` statis, atau beberapa `<div>`
berurutan dengan class hampir sama). Kejadian nyata: `old_string` yang
dimaksud utk satu baris `:class="..."` malah fuzzy-match ke baris MIRIP di
dekatnya dan hasil `new_string`-nya menimpa karakter `:` prefix dan tag
penutup `>` ikut hilang -- hasilnya HTML pecah tapi `php -l` TETAP lolos
(itu cuma cek syntax PHP, bukan validitas markup Blade/HTML di dalamnya).

**Sebelum patch pada file dengan banyak blok mirip:** sertakan context
SEBELUM & SESUDAH baris target (bukan cuma baris itu sendiri) di `old_string`
supaya match unik, dan untuk perubahan massal/berulang (>2 lokasi serupa),
pakai `python3`/script dengan `str.replace()` pada STRING PERSIS (bukan
regex fuzzy) alih-alih memanggil tool patch berkali-kali. **Setelah SETIAP
patch pada file begini:** `php -l` (cek syntax PHP) DAN baca ulang 5-10
baris di sekitar hasil diff yang dikembalikan tool (jangan cuma percaya
`success: true`) -- kalau ada tag yang kehilangan `:`/`>`/`"` di diff,
perbaiki manual segera sebelum lanjut ke patch berikutnya.

## 8s. Display tool (`read_file`/`grep`/terminal) BISA menyamarkan secret asli jadi `***`/placeholder -- jangan simpulkan "sudah aman" dari tampilan, cek byte mentah

Kalau sebuah file menampilkan kunci API/token sebagai `***` atau string
seperti `'AIzaSy...AHiU'` (ada elipsis) lewat `read_file`/`grep`/output
terminal, itu BISA jadi scrubbing otomatis di LAPISAN TAMPILAN tool, BUKAN
bukti bahwa file di disk sungguh sudah di-redact -- isi file sebenarnya bisa
masih memuat key lengkap yang valid. Kejadian nyata: `patch` tool (yang diff
output-nya TIDAK ikut discrub) menampilkan key Firebase lengkap di
`old_string` context padahal `read_file`/`grep` pada file yang sama sebelumnya
menampilkannya sebagai `***`.

**Sebelum menyimpulkan sebuah kredensial "sudah redacted"/"aman", verifikasi
byte mentah**, bukan tampilan hasil tool apa pun:
```bash
sed -n '<nomor-baris>p' <file> | od -c | head -5   # lihat karakter asli, bukan hasil scrub tampilan
```
Kalau ternyata key asli (panjang kontinu, bukan placeholder ber-elipsis),
ganti SEGERA ke `process.env.<NAMA_ENV>` tanpa default hardcoded apa pun
(termasuk cabut dari riwayat `old_string`/diff yang baru saja muncul di
konteks kerja -- jangan ulangi/ketik ulang key itu di mana pun termasuk di
chat), lalu `grep -rnE "AIza[A-Za-z0-9_-]{20,}"` (atau pola key provider lain)
di seluruh repo sebelum commit untuk pastikan tidak ada sisa salinan lain.

## 8t. Scope Dynamic Color berubah dari waktu ke waktu -- JANGAN percaya catatan lama, cek ulang tiap kali

SKILL.md utama sempat mencatat "Dynamic Color cuma aktif di layout `panel`
(admin), TIDAK PERNAH di `portal`/`app-mobile`" -- catatan itu SUDAH BASI
(per audit 2026-10-16, ketiga layout terbukti ikut tema dinamis, dibuktikan
LIVE di browser bukan cuma baca kode: warna seed non-default benar-benar
muncul di topbar/hero `portal` dan `app-mobile`, bukan cuma `panel`). Jangan
ulangi kesalahan mempercayai catatan lama soal scope fitur yang masih aktif
dikembangkan -- selalu verifikasi ulang dengan cek langsung, bukan ingatan
sesi sebelumnya:
```bash
grep -rln "tema-dinamis.css" resources/views/layouts/
```
Jumlah file yang match ITULAH scope saat ini. Konsekuensi kalau scope
bertambah: SEMUA halaman di layout yang baru ikut kena bug kontras
`text-white` hardcode di atas token dinamis (8q) -- audit kontras harus
menjangkau SEMUA layout yang match grep di atas, bukan cuma yang disebut
catatan lama.

**Audit anti-slop (UI generik/"kelihatan dibuat AI", layout mobile tidak
reflow, dsb) punya project checklist terpisah di `~/Projects/System-Masjid/
anti-slop/`** (bukan skill Hermes, repo sibling) -- load `skills/antislop-ui/
SKILL.md` (warna/layout/dekorasi/motion generik-AI: gradient biru-ungu
default, badge eyebrow di atas H1, dsb) dan `skills/antislop-layoutmobile/
SKILL.md` (breakpoint/reflow/tap-target/overflow) sebagai CHECKLIST manual.
`scripts/check-repo.mjs` di repo itu HANYA self-check konsistensi internal
skill/manifest anti-slop itu sendiri -- BUKAN scanner otomatis untuk DKM Hub,
tidak ada tool yang menjalankan checklist itu ke sembarang repo target.
Terapkan checklist-nya manual lewat audit browser live per breakpoint (lihat
poin 1-2 di atas utk cara login, poin 6 utk deteksi DOM bengkak): cek
`document.documentElement.scrollWidth === clientWidth` di tiap breakpoint
(360/768/1280px) sebagai pemeriksaan overflow horizontal tercepat sebelum
screenshot visual satu-satu.

## 8u. Grid responsif dgn jumlah item GANJIL relatif ke kolomnya bikin item terakhir "orphan" sendirian -- dan verifikasi screenshot WAJIB cocokkan target scroll dulu sebelum diagnosis

**Orphan grid item:** `grid gap-5 sm:grid-cols-2 lg:grid-cols-3` dengan PERSIS
3 item terlihat benar di mobile (1 kolom) dan desktop (3 kolom, pas), tapi di
kondisi tablet `sm:` (2 kolom) item ke-3 jadi sendirian di baris kedua,
menyisakan separuh lebar kosong di sampingnya -- source code-nya benar
(array isinya memang 3), ini murni konsekuensi aritmatika grid (3 mod 2 = 1).
Fix tanpa redesain (item terakhir melebar penuh HANYA di breakpoint 2-kolom,
kembali normal begitu grid jadi 3-kolom):
```blade
@foreach($items as $index => $item)
    <div class="...kelas-kartu-biasa... {{ $index === count($items) - 1 ? 'sm:col-span-2 lg:col-span-1' : '' }}">
@endforeach
```
Cek dulu jumlah item vs breakpoint kolom SEBELUM simpulkan ini bug — array 4
item di grid 2-kolom (2x2 genap) TIDAK pernah orphan, treatment di atas cuma
perlu utk sisa ganjil (mis. tepat 3 item di grid 2-kolom).

**Verifikasi target scroll SEBELUM diagnosis dari screenshot:** `js('document
.getElementById("<id>").scrollIntoView()')` BISA diam-diam tidak kena target
(CDP `Runtime.evaluate` timeout 5 detik tanpa error eksplisit, async/animasi
belum selesai, atau `id` salah) — screenshot berikutnya lalu menampilkan
section LAIN yang kebetulan ada di scroll position sebelumnya, dan section
itu BISA kelihatan salah susun padahal section yang dimaksud sebenarnya baik-
baik saja. Sebelum melaporkan bug tata-letak dari sebuah screenshot, cocokkan
dulu kontennya ke DOM via `js()` (`document.getElementById('<id>')
.querySelectorAll('h3')` lalu bandingkan teksnya ke yang kamu KIRA sedang
dilihat) atau cek `window.scrollY` sesaat setelah `scrollIntoView` — JANGAN
percaya screenshot sebagai bukti tunggal kalau belum dikonfirmasi itu section
yang benar. Kejadian nyata: grid 4-kartu yang sepenuhnya rapi (2x2 pas)
sempat salah didiagnosis sebagai "3 kartu orphan" karena screenshot diambil
sebelum `scrollIntoView` selesai dan kebetulan menangkap section lain yang
memang punya pola mirip.

## 8v. Sebelum janji migrasi komponen Blade ke Web Component M3 ASLI: cek `node_modules` dulu, termasuk `labs/`, JANGAN asumsikan dari nama paket

`@material/web` versi stabil TIDAK PUNYA `card`/`app-bar` sebagai modul resmi
(gampang disimpulkan keliru "library-nya belum lengkap, jadi tidak bisa
migrasi semua") -- padahal paket itu SUDAH bundle direktori `labs/` (`labs/
card/elevated-card.js`, `labs/badge/badge.js`, dll, komponen eksperimental
Google yang shipped tapi belum stabil) sebagai bagian dari install yang SAMA,
0 dependency baru perlu ditambah. Sebaliknya, jangan juga asumsikan SEMUA
komponen Blade custom punya padanan 1:1 -- `md-badge` cuma didesain untuk
dot/angka kecil overlay ikon (notifikasi), BUKAN pill status berisi teks
panjang ("Aktif"/"Ditolak"/dst) seperti dipakai luas di app ini; dipaksakan
migrasi akan merusak semua indikator status.

**Urutan cek WAJIB sebelum janji scope migrasi ke owner:**
```bash
ls node_modules/@material/web/                      # modul stabil
ls node_modules/@material/web/labs/ 2>/dev/null      # modul labs/eksperimental -- sering kelewat dicek
# lalu untuk tiap komponen custom yang mau dimigrasi, hitung distribusi varian
# pemakaiannya dulu di seluruh repo (bukan nebak dari 1-2 contoh):
grep -rhoE 'x-m3\.<komponen>[^>]*varian="[a-z-]+"' resources/views | sort | uniq -c
```
Kalau mayoritas pemakaian ternyata satu varian "default" (bukan tersebar
merata ke banyak varian), migrasi jadi jauh lebih murah dari dugaan awal --
cukup ubah file komponen Blade-nya sendiri (API prop/slot dipertahankan sama
persis), SEMUA call site ikut otomatis tanpa disentuh satu-satu. Varian
minoritas yang tidak punya padanan asli (mis. kartu "container" berwarna
brand, bukan permukaan M3 standar) boleh TETAP custom div -- laporkan sebagai
keputusan sadar ke owner, bukan migrasi dipaksakan.

**Fakta reuse yang hemat waktu:** Web Component M3 resmi adalah
*form-associated* (pakai `ElementInternals`) untuk `md-switch` dan
`md-*-button` ber-`type="submit"` -- atribut `name`/`value` tetap ikut submit
form native, `element.form` tetap mengembalikan form pembungkus, dan
`href` pada `md-*-button` membuatnya merender sebagai anchor internal. Jadi
kode JS lama yang baca `this.form`/pasang `onchange` pada elemen lama BIASANYA
tetap jalan tanpa ubahan asal cuma TIDAK membaca `.checked` (ganti ke
`.selected` utk switch) atau parsing `event.target` secara spesifik.
Verifikasi warna token kustom (mis. varian "bahaya/error" yang bukan jenis
M3 bawaan) programatik, bukan cuma lihat screenshot -- CSS custom property
bisa saja resolve salah walau tampilan sekilas kelihatan benar:
```js
getComputedStyle(elemen).getPropertyValue('--md-filled-button-container-color')
```

## 8w. Setelah MEMUTUSKAN migrasi komponen ke Web Component ASLI: 3 jebakan implementasi konkret

Lanjutan 8v (cek `node_modules`/`labs/` dulu sebelum janji scope) -- ini
jebakan yang baru kelihatan SAAT menulis ulang komponen Blade-nya, bukan saat
memutuskan scope:

**Shadow DOM bisa punya layer `.background` SENDIRI yang menimpa warna custom
host.** Kalau komponen Blade lama mendukung `class="bg-primary ..."` /
`class="bg-tertiary-container ..."` custom per pemanggil (warna brand di atas
kartu/badge, bukan varian warna standar), dan versi Web Component barunya
punya internal `<div class="background">` sendiri (lihat source
`node_modules/@material/web/<komponen>/internal/*.js` -- cek apakah render()
mengandung elemen semacam ini), class Tailwind `bg-*` di HOST elemen TIDAK
AKAN TERLIHAT -- tertutup elemen internal yang mengecat pakai token default-nya
sendiri. Gejala: teks (warna `on-*` benar, inherit lewat shadow boundary)
jadi kelihatan pudar/salah kontras karena nempel di background SALAH (default
internal), bukan warna yang dimaksud pemanggil. Deteksi & fix generik: di
komponen Blade pembungkus, regex scan `$attributes->get('class')` untuk pola
`bg-(primary|secondary|tertiary|success|error|warning)(-container)?` --
kalau ketemu, JANGAN render tag Web Component untuk pemanggilan itu, fallback
ke `<div>` custom biasa (sama seperti exception varian "container" yang sudah
ada). Verifikasi programatik, bukan cuma visual: `getComputedStyle(elemen
terluar).backgroundColor` HARUS beda dari `getComputedStyle(shadowRoot
.querySelector('.background')).backgroundColor` kalau shadow DOM punya
elemen itu -- kalau sama, berarti warna custom ketiban.

**Konten default slot TIDAK dapat gap otomatis seperti `slot="icon"`.** Kalau
komponen lama membungkus ikon+teks dalam satu `<span class="inline-flex
...gap-2">{!! $slot !!}</span>` supaya tetap ada jarak walau ikonnya ditaruh
mentah di slot (bukan lewat prop khusus), pembungkus itu WAJIB dipertahankan
di versi Web Component juga untuk jalur "ikon ditaruh langsung di slot" --
`slot="icon"` resmi (yang dipetakan ke prop ikon) punya gap bawaan dari CSS
internal komponen, tapi default slot TIDAK. Lewatkan ini dan ikon+teks jadi
dempet tanpa jarak sama sekali, di SEMUA pemanggil yang masih pakai pola lama
(taruh `<span class="material-symbols-outlined">` mentah di slot).

**`md-*-button` ber-`formaction` butuh `requestSubmit(submitter)`, bukan
`requestSubmit()` polos.** Kode JS yang mengintersep submit (custom
confirm dialog, validasi manual) dan submit ulang secara terprogram WAJIB
meneruskan elemen tombol/submitter asli ke `form.requestSubmit(submitter)`
kalau tombol itu overridehan `formaction`/`formmethod` -- `requestSubmit()`
tanpa argumen submit ke `action` default form, mengabaikan override per-tombol.

## 8x. Pola siap-pakai: ganti `confirm()`/`alert()` native jadi dialog custom (bukan `md-dialog`)

`md-dialog` SUDAH TERBUKTI RAPUH di app ini (lihat 8b) -- kalau owner minta
hilangkan popup browser native, JANGAN pakai `<x-m3.dialog>`/`md-dialog`,
pakai Alpine murni (fixed inset-0 + backdrop, tanpa dependency Web Component
sama sekali). Pola yang sudah teruji jalan utk SEMUA bentuk pemicu confirm
native (`onclick="return confirm(...)"` di tombol submit DENGAN/TANPA
`formaction`, `onsubmit="return confirm(...)"` di form):

1. Satu dialog GLOBAL ditaruh sekali di layout (bukan per-halaman): Alpine
   `x-data="{ show: false, pesan: '' }"`, dibuka lewat custom event
   (`window.dispatchEvent(new CustomEvent('konfirmasi-hapus-buka', {detail:
   {pesan}}))`) supaya bisa dipicu dari `onclick` inline di mana saja tanpa
   perlu `x-data` lokal di tiap titik pemanggilan.
2. Fungsi global `konfirmasiHapus(submitter, pesan)` menerima ELEMEN
   PEMICU ITU SENDIRI (bukan `this.form`) sebagai argumen pertama, lalu
   deteksi `submitter.tagName === 'FORM'` (dipanggil dari `onsubmit`) vs
   elemen tombol (dipanggil dari `onclick`) -- submit lewat
   `form.requestSubmit()` utk kasus form, `form.requestSubmit(submitter)`
   utk kasus tombol (lihat 8w soal `formaction`). Selalu `return false` di
   akhir supaya submit asli TIDAK langsung jalan sebelum dialog dikonfirmasi.
3. Tombol "Batal"/"Hapus" di dalam dialog memanggil callback yang disimpan
   di `window.__konfirmasiHapusOk`/`window.__konfirmasiHapusBatal` (di-reset
   `null` setelah dipanggil sekali, supaya klik dialog yang sama berkali-kali
   tidak menumpuk trigger lama).

Ganti semua titik pemanggilan dgn `onclick="return konfirmasiHapus(this,
'<pesan>')"` (tombol) atau `onsubmit="return konfirmasiHapus(this, '<pesan>')"`
(form) -- grep `confirm(` di `resources/views/` buat temukan SEMUA titik
sekaligus (biasanya tersebar di banyak file, jangan ganti satu lalu berhenti).
Verifikasi live wajib: klik tombol trigger, screenshot dialog MUNCUL (bukan
alert browser), klik "Batal" pastikan TIDAK ada mutasi data (hitung baris
tabel sebelum/sesudah), baru anggap satu titik selesai.

## 8y. Tombol/elemen jadi melar raksasa dalam `flex` row -- curigai struktur HTML (nesting salah), bukan CSS sizing

Kalau sebuah tombol/link di dalam container `flex` terlihat jadi kotak
raksasa (jauh lebih tinggi dari tombol normal di sebelahnya atau di halaman
lain), JANGAN langsung curigai class Tailwind size/padding-nya. Flex item
secara default `align-items: stretch` -- kalau ada SIBLING block-level yang
besar (section upload foto, blok form panjang, dll) ternyata ke-NESTED DI
DALAM container flex yang sama dengan tombol itu (bukan sejajar/sibling di
luar), tombol otomatis diregangkan setinggi sibling itu. Ini murni bug
STRUKTUR HTML (div pembuka/penutup salah tempat), sering dari hasil WIP yang
tercampur/merge tidak rapi -- cek dgn membaca urutan tag pembuka/penutup di
sekitar komentar section (mis. `<!-- Action Buttons -->` yang ternyata
membungkus section LAIN yang tidak relevan sebelum tombol aslinya muncul),
bukan menduga-duga dari class. Fix selalu STRUKTURAL: pindahkan blok yang
nyasar jadi sibling SEBELUM/SESUDAH container flex, bukan menambah
`self-start`/`h-fit`/dst di tombolnya (itu cuma menyamarkan gejala, bukan
perbaiki akar penyebab render berat/salah susun DOM).

## 8z. Badge/angka "menunggu" di dashboard beda dgn isi halaman yang ditautkannya -- audit filter count-query vs list-query, bukan asumsi data hilang

Kalau dashboard menampilkan "N menunggu verifikasi" (atau badge serupa) yang
link ke halaman detail, dan halaman detail itu KOSONG padahal badge-nya > 0,
jangan curiga data hilang/race condition dulu -- cek DUA query-nya terpisah:
query yang menghasilkan ANGKA badge, vs query yang menghasilkan ISI LIST di
halaman tujuan. Pola yang sudah terjadi di app ini: badge menghitung SEMUA
baris berstatus pending (`status_verifikasi = 'pending'`), tapi halaman
verifikasi cuma menampilkan baris yang SUDAH ada bukti upload
(`whereNotNull('bukti_transfer_url')`) -- transaksi yang baru dibuat tapi
belum di-upload buktinya kehitung di badge tapi tidak pernah muncul di list.
Cek dengan tinker langsung ke tabel sumber (bandingkan count tanpa filter
tambahan vs count DENGAN filter yang dipakai list-page) buat konfirmasi
sebelum ubah kode:
```bash
docker compose exec -T laravel.test php artisan tinker --execute="
echo 'Total: ' . Model::where('status','pending')->count() . PHP_EOL;
echo 'Dgn filter list-page: ' . Model::where('status','pending')->whereNotNull('kolom_wajib')->count() . PHP_EOL;
"
```
Kalau angkanya beda, selaraskan filter count-query SAMA PERSIS dengan
list-query-nya (jangan sebaliknya -- melonggarkan list-page berarti
menampilkan baris yang sebenarnya belum actionable). Metrik yang sama bisa
dihitung ulang di BEBERAPA controller (dashboard utama, halaman modul
terkait, kartu status integrasi) -- grep nama kolom status-nya di seluruh
`app/Http/Controllers/` dan perbaiki SEMUA titik sekaligus, bukan cuma yang
dilaporkan user duluan.

## 8aa. Sebelum nambah fungsi JS GLOBAL (di layout bersama) dgn nama generik: grep dulu nama itu di SELURUH `resources/views` -- tabrakan nama bikin fungsi lama ketiban, gagal diam-diam

Menaruh fungsi helper baru (mis. dialog konfirmasi pengganti `confirm()`,
lihat 8x) langsung ke layout bersama (`layouts/panel.blade.php`) dengan nama
generik (`konfirmasiHapus`, `toggleModal`, `showDialog`) BERISIKO TINGGI
tabrakan dengan fungsi LOKAL bernama sama yang sudah ditulis duluan di
halaman-halaman lain (`<script>` inline per halaman, beda signature/parameter).
JavaScript tidak error saat dua `function namaSama(){}` didefinisikan --
deklarasi yang di-load TERAKHIR (biasanya punya layout, karena `@stack('scripts')`
halaman di-include SEBELUM script layout sendiri dieksekusi di akhir `<body>`)
MENIMPA yang lebih dulu. Gejala: tombol yang manggil fungsi versi LAMA (resmi
milik halaman itu, signature beda, mis. `(url, nama)` bukan `(elemen, pesan)`)
jadi "tidak melakukan apa-apa" begitu diklik -- fungsi baru yang menang
menerima argumen tipe salah (string URL dikira elemen DOM), lempar
`TypeError` di tengah jalan (`x.closest is not a function`), dan error itu
CUMA muncul di console browser, tidak pernah sampai ke user/agent yang cuma
lihat "tidak terjadi apa-apa".

**Sebelum menambah fungsi global apa pun ke layout bersama:**
```bash
grep -rln "function <namaFungsi>" resources/views
```
Kalau ketemu LEBIH dari nol file (selain yang baru kamu tulis), JANGAN pakai
nama itu untuk fungsi global -- pilih nama yang lebih spesifik/tidak mungkin
tabrakan (`konfirmasiHapusForm` alih-alih `konfirmasiHapus`), lalu update
SEMUA titik panggil yang sudah kamu buat duluan ke nama baru itu. Verifikasi
live WAJIB di halaman yang PUNYA fungsi lokal bernama mirip (bukan cuma
halaman yang baru kamu sentuh) -- collision baru kelihatan di halaman lain
yang kebetulan sudah punya fungsi senama, bukan di halaman yang sedang
diedit.

## 8ab. `Carbon::now()->next(Carbon::<HARI>)` SELALU lompat ke minggu depan kalau hari ini PERSIS hari yang dicari

`->next(Carbon::FRIDAY)` (atau hari apa pun) secara definisi mencari
"kejadian BERIKUTNYA, strict setelah sekarang" -- kalau hari ini kebetulan
sudah Jumat, method ini TIDAK mengembalikan hari ini, dia lompat ke Jumat
MINGGU DEPAN. Bug ini tidak kelihatan 6 dari 7 hari dalam seminggu (testing
manual di hari lain tidak akan pernah menangkapnya), dan baru muncul
tepat di hari targetnya sendiri -- kartu "Jumatan Minggu Ini" di dashboard
bisa salah tampil tanggal PERSIS di hari Jumat, hari yang paling penting
untuk benar.

Fix wajib cek `isFriday()` (atau hari terkait) dulu sebelum panggil `next()`:
```php
$now = Carbon::now();
$nextFriday = $now->isFriday() ? $now->copy() : $now->next(Carbon::FRIDAY);
```
Kalau pola ini dipakai di lebih dari satu tempat (reminder, flyer Jumat,
kalkulasi jadwal), grep SEMUA titik sekaligus -- gampang satu tempat sudah
diperbaiki (format `isFriday() ? ... : ...`) sementara titik lain (biasanya
yang ditambahkan belakangan, copy-paste dari versi SEBELUM fix) masih pakai
bentuk polos yang salah:
```bash
grep -rn "next(Carbon::FRIDAY)\|next(\\\\Carbon\\\\Carbon::FRIDAY)" app/
```
Untuk SETIAP hasil, pastikan baris itu (atau baris tepat sebelumnya) punya
pengecekan `isFriday()`/hari terkait -- kalau tidak, itu masih kena bug yang
sama walau sudah pernah diperbaiki di tempat lain.

## 8ac. `overflow-x-auto` + scrollbar disembunyikan (`no-scrollbar`/`scrollbar-width:none`) bikin konten yg SEBENARNYA bisa digeser kelihatan "kepotong"/rusak

Container yang scroll horizontal secara fungsional benar (`overflow-x-auto`,
bisa discroll via touch/drag/scrollbar) TAPI scrollbar-nya disembunyikan
total (class `no-scrollbar`/`scrollbar-none`, atau `scrollbar-width: none`)
TIDAK PUNYA AFFORDANCE VISUAL sama sekali bahwa ada konten lanjutan di luar
viewport -- user (dan screenshot yang kamu ambil sendiri) melihatnya sebagai
kolom/tombol yang "kepotong"/patah di tepi, bukan sebagai "bisa digeser".
Ini BUKAN bug fungsional (scroll-nya jalan kalau dicoba), tapi tetap harus
diperbaiki sebagai bug UX -- laporan user "X kepotong, harusnya bisa
digeser" seringkali berarti "saya tidak tahu ini bisa digeser", bukan
"scrollnya tidak jalan". Verifikasi functionality dulu sebelum menyimpulkan
mana masalahnya:
```js
// scrollWidth > clientWidth => memang overflow & scrollable secara teknis
const el = document.querySelector('.overflow-x-auto');
JSON.stringify({scrollWidth: el.scrollWidth, clientWidth: el.clientWidth});
```
Kalau scroll-nya TERBUKTI jalan tapi tetap dilaporkan "kepotong" -- fix-nya
bukan ubah logic scroll, tapi tambah affordance: hapus class
`no-scrollbar`/`scrollbar-none` (biarkan scrollbar tipis bawaan browser
terlihat) dan/atau tambah hint teks kecil + ikon ("Geser untuk lihat semua
kolom") yang HANYA tampil di breakpoint sempit (`sm:hidden`), ditaruh
SEBAGAI SIBLING DI LUAR container scroll itu sendiri -- kalau hint-nya
ditaruh DI DALAM container yang sama, hint itu ikut tergeser keluar
viewport begitu user mulai scroll dan jadi tidak berguna.

## 9. Pitfall Laravel: `View::composer('*', ...)` adalah generator N+1

`View::composer('*', $callback)` terpanggil ULANG untuk SETIAP view/komponen
Blade yang dirender dalam satu request, bukan cuma halaman utama — satu
halaman dengan puluhan `<x-komponen>` bisa memicu logic di dalamnya ratusan
kali per request. Kalau composer global semacam ini memanggil service yang
query DB (profil masjid, pengingat hari besar, dll), efeknya N+1 yang makin
parah seiring banyaknya komponen di halaman — gejalanya cuma "lambat", bukan
error jelas, jadi gampang terlewat. Fix: memoisasi hasilnya dengan
`static $cached = null` di dalam closure composer itu sendiri (aman di
PHP-FPM/Sail karena proses baru tiap request — cek dulu `composer.json` TIDAK
ada `laravel/octane` sebelum pakai pola `static` ini; kalau project pindah ke
Octane/Swoole, static closure akan membocorkan data basi antar-request dan
perlu diganti scope per-request eksplisit).

**Static property mentah JUGA berbahaya di PHPUnit biarpun TIDAK pakai
Octane** -- proses PHP-FPM memang baru tiap request produksi, tapi proses
`php artisan test` SATU PROSES untuk SELURUH test suite, jadi static
property yang di-set di satu test (mis. hasil `Schema::hasTable()` = true)
TETAP NYANGKUT ke test lain yang jalan setelahnya di proses yang sama --
gejalanya test gagal ACAK hanya saat full suite dijalankan (lolos kalau
dites sendirian via `--filter`). Untuk memoisasi yang aman di DUA konteks
sekaligus (request produksi DAN proses test), pakai container binding,
BUKAN static property kelas:
```php
if (! app()->bound('namespace.key')) {
    app()->instance('namespace.key', /* hasil mahal, mis. Schema::hasTable(...) */);
}
$nilai = app('namespace.key');
```
Binding container otomatis ke-reset tiap test lewat `refreshApplication()`
bawaan Laravel TestCase, jadi tidak ada kebocoran antar-test, sementara
tetap dapat manfaat cache-sekali-per-request di produksi. Verifikasi fix
performa SELALU dengan full `php artisan test` (bukan cuma test yang
relevan) dijalankan 2x berturut -- static property yang bocor sering
cuma kelihatan di run tertentu tergantung urutan test.

## 11. Admin asli bisa pakai sistem BERSAMAAN saat kamu verifikasi UI live — jangan asumsikan state aneh = bug sendiri

Kalau verifikasi fitur melibatkan baca/tulis data live lewat `tinker`
(`Setting::set(...)` dll) sambil juga diakses user sungguhan lewat dashboard
web di saat yang sama (lingkungan dev yang dipakai bareng, bukan environment
test terisolasi), state bisa berubah di antara langkah-langkahmu TANPA kamu
yang mengubahnya — kejadian nyata: reset state ke kosong, screenshot kosong
berhasil, lalu beberapa langkah kemudian (tanpa pernah memanggil endpoint
apply) state sudah "aktif" lagi dengan data BEDA dari yang baru saja kamu
generate sendiri. Sebelum menyimpulkan itu bug di kode yang baru diubah:
```bash
# cek nilai sumber/seed yang TERSIMPAN, bandingkan dgn yang barusan kamu generate
docker compose exec -T laravel.test php artisan tinker --execute="
echo json_encode(json_decode(App\Models\Setting::get('<kunci_json>'), true));
"
```
Kalau seed/sumbernya BEDA dari aksi yang baru kamu lakukan sendiri (path file
lain, mode lain, warna lain) — itu tanda kuat ada aktor lain (admin asli)
yang mengubahnya bersamaan, BUKAN race condition/bug di fitur. Langsung
berhenti mengutak-atik data live itu lebih jauh: untuk verifikasi state
lanjutan (draft/preview/dsb) yang BUTUH mutasi, lakukan 100% di sisi CLIENT
(suntik langsung ke `window.Alpine.$data(el).field = ...` di browser lewat
`js()`) alih-alih memanggil endpoint yang benar-benar menulis ke database —
ini membuktikan rendering/template tetap benar tanpa menyentuh/menimpa data
sungguhan user lain sama sekali. Kalau terlanjur sempat reset/tulis state
live demi screenshot: backup nilai SEBELUM uji (`Setting::get` semua kunci
terkait, simpan JSON-nya) — tapi JANGAN restore balik begitu saja di akhir
tanpa cek dulu apakah state terkini sudah berubah lagi karena aktivitas user
asli; me-restore snapshot basi akan MENIMPA pekerjaan nyata mereka.

Repo ini sering punya puluhan file berstatus `M` milik owner/agent lain yang
sedang jalan paralel (cek `git status` sebelum menyentuh apa pun). Implikasi:

- **Root repo git BUKAN folder project Laravel itu sendiri** — cek
  `git rev-parse --show-toplevel` sebelum `git add -A`/`git status` dari
  dalam `DKM-HUB/`. Kalau toplevel ternyata folder PARENT (berisi beberapa
  project sibling), `git add -A` dari dalam `DKM-HUB/` ikut menyertakan
  folder sibling itu sebagai embedded-repo/gitlink kalau mereka punya `.git`
  sendiri — commit jadi tercampur dengan referensi project yang sama sekali
  tidak relevan. Selalu `git add <path/spesifik>` (scoped, bukan `-A`) atau
  cek `git status` dulu dan pastikan hanya file DKM-HUB yang staged sebelum
  commit.

- **Jangan `git add -A` lalu commit** kalau cuma mengubah beberapa baris di
  sebuah file — itu ikut menyemplak SELURUH WIP owner di file yang sama,
  campur jadi satu commit yang tidak bisa dipisah lagi. Kalau owner minta kerja
  di branch terpisah/review dulu, paling aman JANGAN commit sama sekali —
  biarkan working tree begitu saja, tawarkan diff terisolasi sebagai referensi:
  `git diff origin/main -- <file1> <file2> > fix.diff`.
- **Kalau full test suite gagal di tengah sesi edit**, jangan langsung
  simpulkan fix sendiri yang menyebabkannya. Verifikasi dengan `git stash`
  (sembunyikan SEMUA perubahan termasuk WIP owner), jalankan ulang test yang
  gagal — kalau tetap gagal di baseline bersih, itu bug pre-existing di WIP
  owner, bukan regresi dari fix sendiri. Selalu `git stash pop` setelah
  verifikasi, jangan sampai perubahan "hilang" tertimbun stash di sesi
  berikutnya.
- **Set `git config user.name`/`user.email` di awal sesi kalau repo belum
  punya identity** (cek `git log -1 --format="%an <%ae>"` buat tahu nilai yang
  konsisten dipakai project ini). Tanpa ini `git commit` gagal diam-diam
  ("empty ident name") tapi `git push` sesudahnya tetap sukses mendorong
  branch ke HEAD LAMA — kelihatan berhasil padahal fix belum ter-commit.
  Selalu `git log --oneline -1` (pastikan pesan commit kamu muncul) SEBELUM
  push ke branch baru.
- **`git reset --hard` DILARANG TOTAL di repo ini** — lihat aturan wajib di
  SKILL.md ("Mode Developer" poin 11). Kejadian nyata: setelah commit nyasar
  ke `main` (lupa `checkout -b` sebelum mulai edit), niatnya "bersihkan"
  balik ke `origin/main` pakai `reset --hard` — hasilnya puluhan file WIP
  owner yang modified-belum-commit ikut ke-reset ke isi commit lama dan
  HILANG PERMANEN (tidak pernah masuk stash/reflog karena memang belum
  pernah di-add). Kalau salah commit ke branch yang salah: `git branch
  <nama> && git reset HEAD~1` (TANPA `--hard`) di branch yang salah itu —
  commit baru ke-unstage tapi working tree & file WIP lain di luar commit
  itu tidak tersentuh sama sekali. Checkout branch fitur SEBELUM mulai edit,
  bukan sesudah, supaya situasi ini tidak pernah perlu diperbaiki.
- **Sebelum sesi edit panjang/berisiko di working tree yang penuh WIP orang
  lain, JANGAN pakai `git checkout -b` di working tree utama untuk bikin
  checkpoint** -- metode itu (commit di branch baru lalu checkout balik)
  SELALU berisiko mereset working tree begitu kamu checkout kembali (lihat
  jebakan di bawah), dan sudah dua kali kejadian nyata biarpun sudah tahu
  risikonya. **Pakai worktree terpisah, working tree utama tidak pernah
  tersentuh sama sekali:**
  ```bash
  cd <folder-project>   # mis. DKM-HUB/, BUKAN toplevel repo kalau toplevel = folder parent
  git worktree add /tmp/wt-checkpoint -b wip/checkpoint-<singkat>
  rsync -a --exclude='.git' ./ /tmp/wt-checkpoint/
  cd /tmp/wt-checkpoint && git add -A && git commit -q -m "chore(wip): checkpoint" \
    && git push -u origin wip/checkpoint-<singkat>
  cd - && git worktree remove /tmp/wt-checkpoint --force
  ```
  `rsync` dari `./` (folder project, bukan toplevel) otomatis scoped -- tidak
  ada risiko menyapu folder sibling sebagai embedded-gitlink sama sekali,
  dan working tree/branch aktif di sesi utama TIDAK PERNAH di-checkout atau
  disentuh, jadi tidak ada "clean switch" yang bisa mereset apa pun.

  **Kalau terlanjur pakai metode `git checkout -b` + `git add -A` lama
  (TANPA pathspec) dan checkout balik:** dua masalah sekaligus biasanya
  muncul bareng -- (1) folder sibling ikut ter-add sebagai
  embedded-repo/gitlink kalau `-A` dipanggil tanpa pathspec dari toplevel
  parent (`git add -A -- <folder-project>` WAJIB discoped, bukan `-A` polos);
  (2) begitu checkpoint ter-commit, working tree jadi "bersih" relatif ke
  commit itu, jadi `git checkout <branch-asal>` sesudahnya BUKAN cuma pindah
  HEAD tapi benar-benar MERESET working tree ke isi commit branch asal (file
  WIP yang barusan di-checkpoint LANGSUNG HILANG dari disk, walau tetap aman
  tersimpan di commit checkpoint -- git menganggap ini "clean switch" karena
  tidak ada uncommitted diff yang perlu dibawa). Pulihkan SEGERA sebelum
  lanjut kerja apa pun: `git checkout wip/checkpoint-<singkat> -- .`
  (dijalankan dari dalam folder project, scoped ke cwd via `.` supaya tidak
  ikut menarik isi folder sibling yang tadi ikut ke-commit) lalu `git reset
  -- .` untuk unstage balik ke status "modified belum commit" seperti
  semula. Verifikasi dengan `diff <(status lama) <(status baru)` -- harus
  identik -- sebelum menyentuh file apa pun lagi.
- **Kalau WIP sudah terlanjur hilang akibat `reset --hard`**, jangan langsung
  nyerah bilang "tidak bisa dipulihkan". Cek dulu apakah pernah ada `git
  stash` (sekalipun sudah di-pop) di sesi yang sama sebelum insiden —
  `git stash` membuat commit asli yang TETAP ada sebagai object dangling
  setelah di-pop, dan `reset --hard` tidak menghapus object git, cuma
  memindahkan ref: `git fsck --unreachable --dangling | grep commit`, lalu
  `git show --stat <hash-komit-mencurigakan>` buat cocokkan isinya dengan
  daftar file yang hilang. Kalau cocok: `git checkout <hash> -- .` di
  working tree (atau per-file) memulihkan isinya, `git reset` (tanpa
  `--hard`) buat unstage supaya statusnya balik ke "modified, belum commit"
  seperti semula. Immediately setelah pulih, push checkpoint (lihat poin di
  atas) sebelum menyentuh git lagi.
- **SEBELUM `git add` file apa pun untuk commit, cek dulu ukuran diffnya
  terhadap `origin/main`** (`git diff --stat origin/main -- <file>`), BUKAN
  cuma setelah commit lewat `git show --stat HEAD`. `git add <file>` men-stage
  SELURUH isi file saat ini, bukan cuma baris yang kamu ubah sendiri — kalau
  diff vs `origin/main` jauh lebih besar dari perubahan yang kamu niatkan
  (mis. kamu cuma tambah 1 baris tapi diff-nya ratusan baris), itu tanda file
  itu sudah penuh WIP orang lain dan commit langsung akan ikut menyemplaknya.
  Treat setiap selisih tak terduga sebagai sinyal WAJIB isolasi dulu (lihat
  poin di bawah) SEBELUM `git add`, jangan commit dulu baru cek belakangan.
- **Mau commit SATU perbaikan kecil di file yang sudah penuh WIP orang lain**
  (bukan sekadar menawarkan diff, owner minta benar-benar di-commit ke
  branch terpisah)? Jangan `git add <file>` langsung di atas working tree
  yang dirty — itu ikut menyemplak WIP orang lain ke commit yang katanya
  "bersih". Isolasi dulu: `git show origin/main:path/to/file > path/to/file`
  (timpa sementara dengan versi bersih), terapkan HANYA perbaikanmu di atas
  versi bersih itu, `git add` + commit + push, lalu KEMBALIKAN isi WIP ke
  disk (`git checkout <sumber-wip> -- path/to/file`, mis. dari branch
  checkpoint atau commit stash yang ditemukan) supaya kerja berikutnya tidak
  kehilangan WIP yang tadi ditimpa sementara. Verifikasi hasilnya dengan
  `git diff origin/main..<branch-baru> --stat` — kalau jumlah baris berubah
  jauh lebih besar dari perbaikan yang kamu niatkan, berarti masih ketimpa
  WIP dan perlu diulang dari langkah isolasi.
- **CEK `git branch --show-current` di AWAL setiap sesi kerja di branch fitur**,
  terutama kalau sesi sebelumnya terputus/ter-compact -- working directory
  SHARED ini bisa saja ditinggal ter-checkout di branch lain (branch WIP milik
  task/sesi lain) tanpa kamu sadari, dan tiap `git commit` berikutnya nyasar ke
  situ, bukan ke branch fitur yang kamu kira sedang aktif. Commit yang nyasar
  BARU ketahuan belakangan lewat `git log --oneline` menampilkan commit asing
  (punya author/pesan lain) persis di atas commit kamu.

  **Cara pulihkan TANPA merusak branch WIP yang ketiban commit nyasar** (commit
  nyasar HARUS dipindah, branch WIP asal HARUS balik ke kondisi semula persis):
  ```bash
  # 1. Pindahkan commit(s) nyasar ke branch yang BENAR lewat worktree terisolasi
  #    (tidak menyentuh working tree/branch yang sedang aktif sama sekali)
  git worktree add /tmp/wt-fix <branch-benar>
  cd /tmp/wt-fix && git cherry-pick <hash1> <hash2>   # urut lama->baru
  # kalau salah satu "previous cherry-pick is now empty" -- itu tanda commit itu
  # SUDAH ada di tip branch tujuan (mis. base yang sama) -- `git cherry-pick --skip`
  cd - && git worktree remove /tmp/wt-fix --force

  # 2. Kembalikan branch yang ketiban ke sebelum commit nyasar (ref move murni,
  #    TIDAK menyentuh index/working tree sama sekali -- aman dipakai walau
  #    branch itu sedang HEAD aktif dgn banyak uncommitted changes)
  git update-ref refs/heads/<branch-ketiban> <hash-sebelum-nyasar>

  # 3. File yg disentuh commit nyasar TETAP ada isinya di disk (langkah 2 tidak
  #    mengubah file) -- kembalikan ke versi sebelum nyasar secara eksplisit
  #    per-file supaya tidak tercampur dgn WIP lain di file yg sama
  git checkout <hash-sebelum-nyasar> -- <file1> <file2>

  # 4. Baru pindah ke branch yang benar (non-forced checkout -- git akan
  #    menolak sendiri kalau working tree akan konflik, jadi aman dicoba)
  git checkout <branch-benar>
  ```
  Verifikasi akhir: `git log --oneline -3` di branch tujuan menunjukkan commit
  yang dipindah, DAN `git log --oneline -3` di branch yang ketiban sudah balik
  ke sebelum insiden (tidak ada bekas sama sekali). — kalau
  kosong (file UNTRACKED), `git diff origin/main -- <path>` akan SELALU
  balik 0 baris, dan ini gampang disalahbaca sebagai "file ini bersih, aman
  di-commit langsung".** Padahal artinya file itu BELUM PERNAH ter-`git add`
  sama sekali oleh siapa pun — seluruh isinya (termasuk fix yang baru kamu
  tempel di dalamnya) adalah WIP orang lain yang murni belum di-stage.
  Commit file begini akan menyemplak 100% isinya sebagai satu commit, bukan
  cuma baris yang kamu ubah. Kalau `git ls-files` kosong: JANGAN coba isolasi
  sama sekali (tidak ada baseline `origin/main` yang valid untuk file ini) —
  terapkan fix di disk seperti biasa (tetap berfungsi, Sail baca langsung
  dari working tree) tapi biarkan uncommitted, laporkan ke owner sebagai file
  yang nebeng WIP sesi lain.
- **Isolasi di atas (reapply patch di atas `origin/main:path`) HANYA berlaku
  kalau bug yang diperbaiki sudah ada di `origin/main` DENGAN STRUKTUR YANG
  SAMA.** Kalau struktur kode yang di-patch (nama komponen, markup, nama
  class/token) cuma ada di WIP owner yang BELUM pernah di-push/commit sama
  sekali — atau origin/main masih pakai sistem desain/token LAMA (contoh
  nyata: origin pakai `text-red-500`/`text-text-main`, WIP lokal sudah
  migrasi ke `text-error`/`text-on-surface` duluan) — reapply patch di atas
  `origin/main:path` akan GAGAL dengan `old_string` tidak ketemu/ambigu
  (multiple matches). **Begitu reapply gagal untuk SATU bagian file, jangan
  paksa lanjut dengan context lebih pendek/fuzzy** — itu sinyal baseline-nya
  sendiri sudah tidak valid untuk file ini. Langsung `cp` balik dari backup
  (restore WIP+fix gabungan apa adanya) dan biarkan file itu uncommitted,
  daripada memaksa isolasi yang hasilnya bisa salah starting point. Dalam kasus ini, bikin dulu SATU branch checkpoint yang
  merepresentasikan seluruh WIP saat ini (`git checkout -b
  wip/checkpoint-<nama> && git add -A && git commit && git push -u origin
  wip/checkpoint-<nama>` — base dulu, backup sekaligus jadi referensi
  bersama), lalu setiap fix berikutnya pakai pola isolasi yang SAMA tapi
  dengan `wip/checkpoint-<nama>` sebagai basis, BUKAN `origin/main`:
  `cp file /tmp/x.ext` (simpan versi fix dari working tree saat ini) →
  `git stash -u` → `git checkout wip/checkpoint-<nama>` → `cp /tmp/x.ext
  file` → `git add` + commit + push ke checkpoint branch (bukan branch
  fitur terpisah; checkpoint branch itu sendiri yang jadi integration
  branch berjalan) → `git checkout main` → `git stash pop`. Verifikasi
  dengan render/test, bukan `git diff origin/main..checkpoint --stat`
  (pasti besar, itu memang WIP + semua fix — wajar).
