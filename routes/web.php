<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\JumatanController;
use App\Http\Controllers\ZakatController;
use App\Http\Controllers\KurbanController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\AdminKasController;
use App\Http\Controllers\MustahikController;
use App\Http\Controllers\PoskoController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\KurbanSlotController;
use Illuminate\Http\Request;
use App\Http\Controllers\JadwalReminderController;
use App\Http\Controllers\RekapKeuanganEventController;
use App\Http\Controllers\MobileAppController;

/*
|--------------------------------------------------------------------------
| Web Routes - DKM Hub
|--------------------------------------------------------------------------
| Berkas ini mengatur seluruh endpoint URL aplikasi, baik API backend,
| otorisasi berbasis peran (RBAC), maupun pratinjau tampilan UI.
|
*/

// Halaman Utama — Beranda publik (Public Homepage)
Route::get('/', [\App\Http\Controllers\PublicHomeController::class, 'index'])->name('public.home');

// F1 (2026-09-29): SATU alamat kanonik per halaman. Alamat lama tetap hidup
// sebagai 301 supaya QR/stiker/tautan lama tidak mati.
Route::redirect('/beranda', '/', 301);

// Frontend aplikasi jemaah DKM-HUB (web app / PWA)
Route::get('/app', [\App\Http\Controllers\PublicAppController::class, 'index'])->name('public.app');

// F0 (2026-09-28): `GET /ui` (menampilkan view bawaan Laravel `welcome`)
// DIHAPUS — tidak ada tautan/konsumen; penggantinya `/` (beranda) & `/ui/*`.
// =========================================================================
// FITUR APLIKASI MOBILE (PWA / /app)
// =========================================================================
Route::prefix('app')->group(function () {
    Route::get('/', [MobileAppController::class, 'index'])->name('app.home');
    Route::get('/agenda', [MobileAppController::class, 'agenda'])->name('app.agenda');
    Route::get('/quran', [MobileAppController::class, 'quran'])->name('app.quran');
    Route::get('/quran/{id}', [MobileAppController::class, 'quranSurah'])->name('app.quran.surah');
    Route::get('/quran/juz/{id}', [MobileAppController::class, 'quranJuz'])->name('app.quran.juz');
    Route::get('/kiblat', [MobileAppController::class, 'kiblat'])->name('app.kiblat');
    Route::get('/tasbih', [MobileAppController::class, 'tasbih'])->name('app.tasbih');
    Route::get('/doa', [MobileAppController::class, 'doa'])->name('app.doa');
    Route::get('/donasi', [MobileAppController::class, 'donasi'])->name('app.donasi');
    Route::get('/jadwal-sholat', [MobileAppController::class, 'jadwalSholat'])->name('app.jadwal-sholat');
    Route::get('/laporan/acara', [MobileAppController::class, 'laporanAcara'])->name('app.laporan.acara');
    Route::get('/laporan/kas', [MobileAppController::class, 'laporanKas'])->name('app.laporan.kas');
    Route::get('/laporan/zis', [MobileAppController::class, 'laporanZis'])->name('app.laporan.zis');
});

// =========================================================================
// 1. ROUTE DENGAN PROTEKSI MULTI-ROLE (Super Admin & Marbot)
//    Revisi PRD v1.1 (20.4): Marbot = INFO ONLY.
//    - GET (lihat rekap/jadwal)        : super_admin | marbot
//    - POST/PUT/DELETE (input/ubah)    : SUPER ADMIN saja
//
//    D2 (2026-09-29, keputusan owner): ranah marbot punya GERBANG SENDIRI,
//    terpisah dari panel pengurus `/admin/*` → semua halaman marbot pindah ke
//    `/posko/*` (nama route TIDAK berubah; alamat lamanya jadi 301 di ujung berkas).
// =========================================================================
// D3 (temuan owner, 2026-10-15): admin TIDAK boleh lagi masuk gerbang posko
// hanya dengan mengetik URL -- admin punya panel sendiri di /admin/* untuk
// SEMUA fungsi ini. Diperketat dari 'super_admin|marbot' jadi 'marbot' saja.
Route::middleware(['role:marbot'])->group(function () {
    // Gerbang utama marbot/posko: 5 tombol tugas (lihat PoskoController).
    Route::get('/posko', [PoskoController::class, 'index'])->name('posko.index');

    // Lihat: jadwal petugas & rekap infak (informasi utk Marbot).
    Route::get('/posko/petugas', [JumatanController::class, 'indexPetugas'])->name('petugas.index');
    Route::get('/posko/jumatan', [JumatanController::class, 'indexInfak'])->name('infak.index');
});

// D2 (2026-09-29): tulis jadwal petugas & input infak ikut ranah posko
// (halaman `/posko/petugas` dan `/posko/jumatan`) supaya halaman & aksinya satu
// alamat. Tetap HANYA Super Admin — marbot hanya boleh melihat.
Route::prefix('posko')->middleware(['role:super_admin'])->group(function () {
    // Tulis: kelola petugas (FR-JUM-01) & input infak (FR-JUM-03 Revisi) — Super Admin saja.
    Route::post('/petugas', [JumatanController::class, 'storePetugas'])->name('petugas.store');
    Route::put('/petugas/{id}', [JumatanController::class, 'updatePetugas'])->name('petugas.update');
    Route::delete('/petugas/{id}', [JumatanController::class, 'destroyPetugas'])->name('petugas.destroy');
    Route::post('/jumatan', [JumatanController::class, 'storeInfak'])->name('infak.store');
});

// =========================================================================
// 2. ROUTE DENGAN PROTEKSI KHUSUS SUPER ADMIN
// =========================================================================
// F0 (2026-09-28): `/web/admin-only` (halaman contoh "Welcome, Super Admin")
// DIHAPUS — scaffolding tanpa konsumen di UI maupun tes.

Route::middleware(['role:super_admin'])->group(function () {
    // Management User (CRUD) dipindah ke Route::prefix('admin') di bawah.

    // (Input Transaksi Kas sekarang pindah ke /admin/kas)
});

// Kategori Mustahik (FR-MUS-01) — ranah Super Admin (bukan publik!)
Route::middleware(['role:super_admin'])->group(function () {
    Route::get('/admin/kategori-mustahik', [\App\Http\Controllers\KategoriMustahikController::class, 'index'])->name('admin.kategori-mustahik.index');
    Route::post('/admin/kategori-mustahik', [\App\Http\Controllers\KategoriMustahikController::class, 'store'])->name('admin.kategori-mustahik.store');
    Route::put('/admin/kategori-mustahik/{kategoriMustahik}', [\App\Http\Controllers\KategoriMustahikController::class, 'update'])->name('admin.kategori-mustahik.update');
    Route::delete('/admin/kategori-mustahik/{kategoriMustahik}', [\App\Http\Controllers\KategoriMustahikController::class, 'destroy'])->name('admin.kategori-mustahik.destroy');
});

// =========================================================================
// 3. ROUTE PUBLIK / JEAAAH (Tanpa Login)
// =========================================================================
// Webhook WhatsApp Integrasi
Route::post('/whatsapp/inbound', [WhatsappController::class, 'parseInbound'])->name('whatsapp.inbound');
Route::post('/whatsapp/faq', [WhatsappController::class, 'faqReply'])->name('whatsapp.faq');

// [BARU] Magic Login Link via WhatsApp — diklik user dari pesan WA
// Middleware 'signed' memvalidasi URL signature + expiry secara otomatis.
// Jika signature invalid/expired → Laravel return 403 tanpa masuk controller.
Route::get('/login/magic', [\App\Http\Controllers\Api\MasjidApiController::class, 'loginViaLink'])
    ->name('login.magic')
    ->middleware('signed');

// [BARU] Verifikasi OTP setelah klik magic link (menggunakan URL yang sama agar signature tetap valid)
Route::post('/login/magic', [\App\Http\Controllers\Api\MasjidApiController::class, 'verifyMagicOtp'])
    ->name('login.magic.verify')
    ->middleware('signed');

// [BARU] Login KEDUA berbasis kontak + password — jalur TAMBAHAN yang hidup
// berdampingan dengan magic-link/OTP di atas (TIDAK menggantikan/melemahkan
// jalur itu). Dibuat untuk pihak eksternal (mis. pembimbing proyek) yang
// tidak bisa menerima OTP via bot WA. Reusable untuk semua role yang
// akunnya punya password_hash (di-set manual lewat tool `dkm_pengguna`).
// Route PUBLIC/guest — sengaja di luar grup `role:*` supaya orang yang
// belum login bisa mengaksesnya.
Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])
    ->name('login');
Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login'])
    ->name('login.attempt')
    ->middleware('throttle:5,1');

// SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): unduh laporan kas
// (PDF/Excel) & kuitansi zakat. Sebelumnya berkas disimpan statis di
// public/exports/ (predictable filename, tanpa auth apa pun, ikut ter-commit
// git). Sekarang disimpan di storage/app/private (tidak diserve webserver)
// dan hanya bisa diunduh lewat signed URL berumur pendek yang dibentuk oleh
// MasjidApiController::exportKasPdf/exportKasExcel &
// McpZakatApiController::kuitansi. Middleware 'signed' menolak signature
// invalid/kedaluwarsa dengan 403 SEBELUM masuk controller (pola sama dengan
// /login/magic di atas). Regex {file} membatasi nama berkas (whitelist) agar
// tidak bisa dipakai untuk path traversal.
Route::get('/exports/kas/{file}', [\App\Http\Controllers\Api\MasjidApiController::class, 'downloadKasExport'])
    ->name('kas.export.download')
    ->middleware('signed')
    ->where('file', '[A-Za-z0-9_\-]+\.(pdf|xlsx|xls)');

Route::get('/exports/kuitansi/{file}', [\App\Http\Controllers\Api\McpZakatApiController::class, 'downloadKuitansi'])
    ->name('kuitansi.export.download')
    ->middleware('signed')
    ->where('file', '[A-Za-z0-9_\-]+\.pdf');

// [BARU] Logout — dipakai link "Keluar/Logout" di layout admin & marbot.
// Memakai GET karena pemanggilnya <a href>; sesi di-invalidate + token di-regenerate.
Route::get('/auth/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/')->with('success', 'Kamu telah keluar dari akun.');
})->name('logout');



// Pengajuan Pembayaran Zakat Transfer (FR-ZKT-03)
Route::post('/api/zakat/transfer/ajukan', [ZakatController::class, 'ajukan']);

// Pendaftaran Shohibul Qurban (FR-KRB-02)
Route::post('/api/kurban/pendaftaran', [KurbanController::class, 'store']);

// FR-JUM-02: Halaman Publik Jadwal Petugas Jumatan (Minggu Berjalan)
// F1 (2026-09-29): kanonik = /jadwal-jumatan; dua alamat lama → 301 (nama route
// dipertahankan supaya tautan lama tetap hidup).
Route::get('/jadwal-jumatan', [JumatanController::class, 'publicJadwal'])->name('public.jumatan.index');
Route::redirect('/jumatan/jadwal', '/jadwal-jumatan', 301)->name('public.jumatan.jadwal');
Route::redirect('/ui/jadwal-jumatan', '/jadwal-jumatan', 301)->name('ui.jumatan.jadwal');

// FR-KRB-05: Scanner QR kupon kurban — SATU alamat kanonik publik `/scanner`.
// F1 (2026-09-29): halaman ini HANYA untuk MEMERIKSA kupon (baca-saja).
// Penyerahan daging (redeem) hanya oleh panitia di `/ui/kurban/scanner`.
Route::get('/scanner', [KurbanController::class, 'publicScanner'])->name('public.scanner');
Route::redirect('/kurban/scanner-publik', '/scanner', 301)->name('public.kurban.scanner');

// =========================================================================
// Scanner kupon kurban — AKSI PANITIA/POSKO (wajib peran) — F1 2026-09-29
//
// Temuan 2026-09-29 (live): halaman scanner terbuka + aksi kupon dijalankan
// lewat API tanpa penjaga sama sekali → siapa pun bisa (a) membaca daftar
// kupon berisi nama/nomor HP/alamat mustahik, (b) menerbitkan kupon massal,
// (c) menandai kupon orang lain sudah diambil. Sekarang halaman & aksinya
// wajib sesi pengurus terdaftar (super_admin / marbot).
// =========================================================================
Route::middleware('role:super_admin|marbot')->group(function () {
    // Kanonik: scanner PENYERAHAN daging (panitia/posko).
    Route::get('/posko/scanner', [KurbanController::class, 'scanner'])->name('kurban.scanner');

    // Aksi panitia dari halaman di atas (JSON + sesi + CSRF).
    Route::post('/posko/scanner/validate', [\App\Http\Controllers\Api\MasjidApiController::class, 'validateKurbanCoupon'])
        ->name('kurban.scanner.validate');
    Route::post('/posko/scanner/redeem', [\App\Http\Controllers\Api\MasjidApiController::class, 'redeemKurbanCoupon'])
        ->name('kurban.scanner.redeem');

    // Alamat lama tetap hidup (301) supaya tautan/QR lama tidak mati.
    Route::redirect('/admin/kurban/scanner', '/posko/scanner', 301)->name('admin.kurban.scanner');
});

// Halaman Publik Transparansi & Rekap Uang Kas
Route::get('/kas', [KasController::class, 'index'])->name('public.kas.index');

// Halaman Publik Agenda Kegiatan Masjid
Route::get('/agenda', [PublicEventController::class, 'index'])->name('public.events.index');
Route::get('/agenda/{slug}', [PublicEventController::class, 'show'])->name('public.events.show');
Route::get('/ramadhan', function () {
    $visibility = app(\App\Services\AgendaSettingsService::class)->pageVisibility();
    if (!($visibility['ramadhan'] ?? true)) {
        abort(404, 'Halaman Ramadhan sedang tidak diaktifkan.');
    }
    return view('pages.ramadhan');
})->name('public.ramadhan.index');

Route::get('/idul-fitri', function () {
    $visibility = app(\App\Services\AgendaSettingsService::class)->pageVisibility();
    if (!($visibility['idul_fitri'] ?? true)) {
        abort(404, 'Halaman Idul Fitri sedang tidak diaktifkan.');
    }
    return view('pages.idul-fitri');
})->name('public.idul-fitri.index');

// =========================================================================
// 4. MOCK ROUTES FOR FRONTEND UI SLICING PREVIEW
// =========================================================================
// B16 (2026-09-15): CRUD Event = ranah Super Admin (FR-EVT-01). Sebelumnya
// `Route::resource('events')` TANPA middleware → anon bisa create/update/delete.
// Panel agenda resmi tetap di /admin/modul/agenda.
Route::resource('events', EventController::class)->middleware(['role:super_admin']);

Route::prefix('ui')->group(function () {


    // 2. Kas — Tampilan & Export (semua role bisa lihat)
    // F1 (2026-09-29): halaman kas publik kini punya SATU alamat kanonik, yaitu
    // `/kas` (rute publik di atas). Karena blok ini ber-prefix `ui`, baris di
    // bawah berarti: `/ui/kas` → 301 → `/kas` (nama route lama tetap dipakai
    // supaya tautan lama tidak mati).
    Route::redirect('/kas', '/kas', 301)->name('kas.index');

    // Export Laporan Kas
    Route::get('/kas/export/pdf', [KasController::class, 'exportPdf'])->name('kas.export.pdf');
    Route::get('/kas/export/excel', [KasController::class, 'exportExcel'])->name('kas.export.excel');

    // 3. Zakat
    Route::get('/zakat', [ZakatController::class, 'create'])->name('zakat.create');
    Route::post('/zakat', [ZakatController::class, 'createPaymentRequest'])->name('zakat.store');  // Kompatibilitas rute lama → alur two-step saat ini

    // FR-ZKT-03 #82: Two-Step Payment Flow
    Route::post('/zakat/payment-request', [ZakatController::class, 'createPaymentRequest'])->name('zakat.payment-request');
    Route::get('/zakat/payment-instruction/{id}', [ZakatController::class, 'paymentInstruction'])->name('zakat.payment-instruction');
    Route::get('/zakat/upload-bukti/{id}', [ZakatController::class, 'formUploadBukti'])->name('zakat.upload-bukti');
    Route::post('/zakat/upload-bukti/{id}', [ZakatController::class, 'uploadBukti'])->name('zakat.upload-bukti.submit');

    // 4. Kurban (pendaftaran & kalkulator jemaah — publik)
    // Nama route mengikuti view owner (public/kurban/create.blade.php memanggil
    // kurban.public.store; transfer-info memakai kurban.public.saveTransfer /
    // uploadProof). URI tetap /ui/kurban* — hanya NAMA route yang diselaraskan.
    Route::get('/kurban', [KurbanController::class, 'create'])->name('kurban.public.create');
    Route::post('/kurban', [KurbanController::class, 'store'])->name('kurban.public.store');

    // Alur bukti transfer (direkomendasikan & disetujui owner):
    // daftar → instruksi transfer (rekening resmi + unggah bukti) → halaman sukses.
    Route::get('/kurban/transfer/{code}', [KurbanController::class, 'transferInfo'])->name('kurban.public.transferInfo');
    Route::post('/kurban/transfer', [KurbanController::class, 'saveTransfer'])->name('kurban.public.saveTransfer');
    Route::post('/kurban/bukti', [KurbanController::class, 'uploadProof'])->name('kurban.public.uploadProof');
    Route::get('/kurban/berhasil', [KurbanController::class, 'uploadSuccess'])->name('kurban.public.uploadSuccess');

    // Pentest #4 (22-23 Okt 2026): rute ini TIDAK punya rate-limit (30 request
    // beruntun dalam 11 detik semua lolos 200) → kode tracking kurban/kupon
    // bisa dienumerasi tanpa hambatan. Disamakan dengan gerbang
    // `/api/v1/masjid/kurban/validate-coupon` (throttle:30,1) di
    // routes/api_mcp/04_kurban.php supaya konsisten.
    Route::get('/kurban/tracking', [KurbanController::class, 'tracking'])
        ->middleware('throttle:30,1')
        ->name('kurban.tracking');
    // F1 (2026-09-29): `/ui/kurban/scanner` = scanner PENYERAHAN daging →
    // dipindah ke grup ber-peran (lihat "Scanner kupon kurban — aksi panitia"),
    // sebab sebelumnya halaman ini terbuka untuk siapa saja.

    // Math Engine Kalkulator Kurban
    Route::get('/kurban/kalkulator', [KurbanController::class, 'kalkulator'])->name('kurban.kalkulator');

    // 5. Ramadhan
    Route::get('/ramadhan', function () {
        return view('pages.ramadhan');
    })->name('ramadhan.index');

    // 6. Idul Fitri
    Route::get('/idul-fitri', function () {
        return view('pages.idul-fitri');
    })->name('idul-fitri.index');
    // Jadwal Reminder routes

    // F5/FR-RMD-04: kelola jadwal reminder = ranah Super Admin (dulu publik).
    Route::post('/jadwal-reminder', [JadwalReminderController::class, 'store'])
        ->middleware('role:super_admin')
        ->name('jadwal.reminder.store');

    // FR-JUM-04: Flyer PDF Jumat — PUBLIK (dibagikan ke jemaah via WA/website)
    Route::get('/jumatan/{tanggal}/flyer', [JumatanController::class, 'downloadFlyerPdf'])
        ->name('jumatan.flyer.pdf')
        ->where('tanggal', '\d{4}-\d{2}-\d{2}');

}); // <<< F1: tutup grup prefix('ui') DI SINI. Sebelumnya blok di bawah ikut
// ter-prefix 'ui' → URI jadi /ui/admin/* & /ui/ui/* (404 dari semua dokumen/tes).

// =========================================================================
// GERBANG MARBOT / POSKO — TERKUNCI (role:super_admin|marbot)
// D2 (2026-09-29): ranah marbot dipindah dari `/ui/*` ke `/posko/*` supaya
// gerbangnya jelas terpisah dari panel pengurus `/admin/*`. Nama route tidak
// berubah → seluruh tampilan/tes tetap memakai nama yang sama; alamat lama
// `/ui/*` tetap hidup sebagai 301 (lihat blok alias di ujung berkas ini).
// Hanya bisa diakses setelah login (magic login via WhatsApp).
// =========================================================================
// D3 (temuan owner, 2026-10-15): halaman-halaman POSKO murni (admin selalu
// punya padanan sendiri di /admin/* untuk semuanya di bawah ini -- diverifikasi
// grep referensi route di seluruh resources/views/admin/**) -- dikunci marbot saja.
Route::prefix('posko')->middleware(['role:marbot'])->group(function () {
    Route::get('/kurban/manajemen', [KurbanController::class, 'adminIndex'])->name('kurban.admin');
    Route::get('/kurban/pelacakan', [KurbanController::class, 'trackingAdmin'])->name('posko.kurban.tracking');
    Route::get('/kurban/kalkulator', [KurbanController::class, 'kalkulator'])->name('posko.kurban.kalkulator');

    // FR-KRB-12: status/alokasi slot sapi — lihat (termasuk usulan) boleh
    // marbot; mutasi-nya HANYA super_admin (lihat grup di bawah).
    Route::get('/kurban/slot-sapi', [KurbanSlotController::class, 'index'])->name('kurban.slot-sapi');

    // 9. Mustahik (Admin) -- admin punya CRUD sendiri di admin.mustahik.*
    Route::get('/mustahik', [MustahikController::class, 'index'])->name('mustahik.index');
    Route::post('/mustahik', [MustahikController::class, 'store'])->name('mustahik.store');
    Route::put('/mustahik/{id}', [MustahikController::class, 'update'])->name('mustahik.update');
    Route::delete('/mustahik/{id}', [MustahikController::class, 'destroy'])->name('mustahik.destroy');
    Route::get('/mustahik/{id}/cetak-kupon', [MustahikController::class, 'cetakKupon'])->name('mustahik.cetak-kupon');

    // 10. Manajemen Agenda Marbot
    Route::get('/agenda', function () {
        return view('admin.agenda.index');
    })->name('marbot.agenda.index');

    // Verifikasi Transfer Amil -- posko-side. Admin punya halaman sendiri
    // (admin.zakat.verifikasi), jadi aman dikunci marbot saja sekarang.
    Route::get('/zakat/verifikasi', [ZakatController::class, 'halamanVerifikasi'])->name('zakat.verifikasi');
    Route::post('/zakat/verifikasi/{id}', [ZakatController::class, 'prosesVerifikasi'])->name('zakat.prosesVerifikasi');

    // Override Verifikasi Manual (Super Admin Only)
    Route::post('/zakat/override/{id}', [ZakatController::class, 'overrideVerifikasi'])->name('zakat.override')->middleware(['role:super_admin']);

    // Cetak Kuitansi PDF
    Route::get('/zakat/kuitansi/{id}', [ZakatController::class, 'cetakKuitansi'])->name('zakat.kuitansi');

    // ------------------------------------------------------------------
    // Revisi 2026-09-16 — RANAH MARBOT
    // ------------------------------------------------------------------
    // 1. Catat Zakat / Infak TATAP MUKA (jemaah datang bawa uang tunai/beras).
    //    Admin punya padanan sendiri: admin.zakat.tatap-muka / store-direct.
    Route::get('/zakat/tatap-muka', [\App\Http\Controllers\AdminZakatController::class, 'formTatapMuka'])
        ->name('marbot.zakat.tatap-muka');
    Route::post('/zakat/tatap-muka', [\App\Http\Controllers\AdminZakatController::class, 'storeDirect'])
        ->name('marbot.zakat.tatap-muka.store');
    Route::post('/zakat/tatap-muka/{id}/verifikasi', [\App\Http\Controllers\AdminZakatController::class, 'verifikasiTatapMuka'])
        ->name('marbot.zakat.tatap-muka.verifikasi');
    Route::post('/zakat/tatap-muka/{id}/tolak', [\App\Http\Controllers\AdminZakatController::class, 'tolakTatapMuka'])
        ->name('marbot.zakat.tatap-muka.tolak');
});

// D3 (temuan owner, 2026-10-15): route DI BAWAH INI terverifikasi dipakai
// BERSAMA oleh halaman admin asli (form di admin/kurban/index.blade.php dan
// admin/kas/tunai.blade.php mengirim langsung ke route ini, tidak ada padanan
// /admin/* terpisah) -- TETAP super_admin|marbot, JANGAN dikunci marbot saja.
Route::prefix('posko')->middleware(['role:super_admin|marbot'])->group(function () {
    // FR-KRB-07: update status hewan -- dipakai admin/kurban/index.blade.php
    // TANPA syarat peran (route('admin.kurban.updateStatus') langsung).
    Route::put('/kurban/{id}/status', [KurbanController::class, 'updateStatus'])->name('admin.kurban.updateStatus');

    // 2. Kas TUNAI (dompet tunai/infak Jumatan) -- dipakai LANGSUNG oleh
    // admin/kas/tunai.blade.php (tidak ada /admin/kas-tunai terpisah).
    // Controller tetap memfilter data per peran, bukan per middleware.
    Route::get('/kas-tunai', [\App\Http\Controllers\MarbotKasController::class, 'index'])
        ->name('marbot.kas.index');
    Route::post('/kas-tunai', [\App\Http\Controllers\MarbotKasController::class, 'store'])
        ->name('marbot.kas.store');
    Route::put('/kas-tunai/{id}', [\App\Http\Controllers\MarbotKasController::class, 'update'])
        ->name('marbot.kas.update');
    Route::delete('/kas-tunai/{id}', [\App\Http\Controllers\MarbotKasController::class, 'destroy'])
        ->name('marbot.kas.destroy');

    // 3. Verifikasi / tolak pembayaran kurban -- dipakai LANGSUNG oleh
    // admin/kurban/index.blade.php (transfer tetap wewenang super_admin,
    // tunai boleh marbot; dibatasi di controller, bukan di sini).
    Route::put('/kurban/{id}/verifikasi', [KurbanController::class, 'verifikasiPembayaran'])
        ->name('kurban.verifikasi-pembayaran');
    Route::put('/kurban/{id}/tolak-pembayaran', [KurbanController::class, 'tolakPembayaran'])
        ->name('kurban.tolak-pembayaran');
});

// Override hasil verifikasi (FR-ZKT-06) — HANYA Super Admin.
// CATATAN (ditemukan 2026-10-18 saat uji route:cache produksi): blok ini
// BUKAN alias/redirect seperti pola F1 di atas (Route::redirect 301) --
// ini REGISTRASI PENUH kedua untuk controller yang sama, dipertahankan
// karena `resources/views/admin/zakat/verifikasi.blade.php` masih hardcode
// literal '/ui/zakat/override/' sebagai fallback non-admin (bukan lewat
// route() helper) -- JANGAN dihapus tanpa mengubah blade itu dulu. Nama
// rute diberi akhiran '.legacy' (beda dari 'zakat.override' punya posko/*)
// supaya tidak lagi bentrok nama -- dulu dua definisi berbeda pakai nama
// PERSIS SAMA, lolos diam-diam (Laravel cuma pakai definisi terakhir utk
// route()) tapi `php artisan route:cache` (langkah wajib produksi) GAGAL
// HARD. Tidak ada route('zakat.override') di app ini (dicek: 0 hasil grep),
// jadi aman diganti nama tanpa breaking apa pun.
Route::prefix('ui')->middleware(['role:super_admin'])->group(function () {
    Route::post('/zakat/override/{id}', [ZakatController::class, 'overrideVerifikasi'])->name('zakat.override.legacy');

    // Verifikasi pembayaran kurban: route ada di grup super_admin|marbot
    // (revisi 2026-09-16). Controller membatasi — MARBOT hanya boleh untuk
    // pembayaran TUNAI; TRANSFER tetap super_admin.
});

// D2 (2026-09-29): mutasi jatah/slot sapi pindah ke ranah posko (halaman
// `/posko/kurban/slot-sapi`) — halaman & aksinya satu alamat. Tetap HANYA
// Super Admin; marbot cukup melihat usulan & status.
Route::prefix('posko/kurban/slot-sapi')->middleware(['role:super_admin'])->group(function () {
    Route::post('/alokasi', [KurbanSlotController::class, 'alokasi'])->name('kurban.slot-sapi.alokasi');
    Route::post('/subsidi', [KurbanSlotController::class, 'subsidi'])->name('kurban.slot-sapi.subsidi');
    Route::post('/konversi', [KurbanSlotController::class, 'konversi'])->name('kurban.slot-sapi.konversi');
    Route::post('/reshuffle', [KurbanSlotController::class, 'reshuffle'])->name('kurban.slot-sapi.reshuffle');
});

// =========================================================================
// 6. API DOCUMENTATION (FR-API-01) — Swagger/OpenAPI, HANYA untuk admin
//    [FIX 2026-10-23, temuan pentest #6] Rute ini dulu terbuka PUBLIK tanpa
//    autentikasi — membocorkan ~80 endpoint internal, nama header/env
//    rahasia (X-Admin-Key/KAS_ADMIN_KEY, X-Bridge-Secret/WA_BRIDGE_SECRET),
//    dan riwayat celah lama ke siapa saja. Sekarang wajib login sebagai
//    super_admin, konsisten dengan rute /admin lain di berkas ini.
//    - /api/docs            : Swagger UI (spec dari resources/docs/openapi.yaml)
//    - /docs/openapi.yaml   : spec OpenAPI mentah, disajikan lewat rute ini
//                             (BUKAN berkas statis di public/ lagi — berkas
//                             statis di public/ tidak ikut middleware apa pun)
// =========================================================================
Route::middleware(['role:super_admin'])->group(function () {
    Route::get('/api/docs', function () {
        return view('api_docs');
    })->name('api.docs');

    Route::get('/docs/openapi.yaml', function () {
        return response(file_get_contents(resource_path('docs/openapi.yaml')), 200, [
            'Content-Type' => 'application/yaml',
        ]);
    })->name('api.docs.spec');
});

// =========================================================================
// 5. ADMIN PANEL ROUTES (Sidebar Layout)
//    [FIX 2026-08-31] Seluruh panel admin dikunci: wajib login + role
//    super_admin. Sebelumnya terbuka publik (celah keamanan).
// =========================================================================
Route::prefix('admin')->middleware(['role:super_admin'])->group(function () {

    // Redirect /admin → /admin/dashboard
    Route::redirect('/', '/admin/dashboard');

    // ---- Dashboard ----
    Route::get('/dashboard', [\App\Http\Controllers\AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard/chart-data', [\App\Http\Controllers\AdminDashboardController::class, 'getChartData'])->name('admin.dashboard.chart');

    Route::get('/dashboard/statistik', [\App\Http\Controllers\AdminDashboardController::class, 'index'])->name('admin.dashboard.statistik')->defaults('tab', 'statistik');

    Route::get('/dashboard/aktivitas', [\App\Http\Controllers\AdminDashboardController::class, 'index'])->name('admin.dashboard.aktivitas')->defaults('tab', 'aktivitas');

    // ---- Manajemen Pengguna ----
    // Halaman khusus JAMAHAH MUKIM (data jemaah yang bermukim di lingkungan masjid).
    // Didaftarkan SEBELUM resource `pengguna` supaya tidak tertelan rute /pengguna/{pengguna}.
    Route::get('/pengguna/mukim', [\App\Http\Controllers\AdminJemaahMukimController::class, 'index'])->name('admin.mukim.index');
    Route::get('/pengguna/mukim/create', [\App\Http\Controllers\AdminJemaahMukimController::class, 'create'])->name('admin.mukim.create');
    Route::post('/pengguna/mukim', [\App\Http\Controllers\AdminJemaahMukimController::class, 'store'])->name('admin.mukim.store');
    Route::get('/pengguna/mukim/{jemaah}/edit', [\App\Http\Controllers\AdminJemaahMukimController::class, 'edit'])->name('admin.mukim.edit');
    Route::put('/pengguna/mukim/{jemaah}', [\App\Http\Controllers\AdminJemaahMukimController::class, 'update'])->name('admin.mukim.update');
    Route::delete('/pengguna/mukim/{jemaah}', [\App\Http\Controllers\AdminJemaahMukimController::class, 'destroy'])->name('admin.mukim.destroy');

    Route::redirect('pengguna/tambah', 'pengguna/create');
    Route::resource('pengguna', AdminUserController::class)
        ->names('admin.pengguna')
        ->parameters(['pengguna' => 'pengguna']);



    // ---- Modul Pengelolaan: Jumatan ----
    Route::get('/jumatan', [JumatanController::class, 'indexInfak'])->name('admin.jumatan.index');
    Route::post('/jumatan', [JumatanController::class, 'storeInfak'])->name('admin.jumatan.store');
    // Poin 2 (2026-09-17): rekap infak Jumat otomatis dari kas tunai
    Route::post('/jumatan/rekap/hitung-ulang', [JumatanController::class, 'hitungUlangRekap'])
        ->name('admin.jumatan.rekap.hitung-ulang');
    Route::get('/petugas', [JumatanController::class, 'indexPetugas'])->name('admin.petugas.index');
    Route::post('/petugas', [JumatanController::class, 'storePetugas'])->name('admin.petugas.store');
    Route::put('/petugas/{id}', [JumatanController::class, 'updatePetugas'])->name('admin.petugas.update');
    Route::delete('/petugas/{id}', [JumatanController::class, 'destroyPetugas'])->name('admin.petugas.destroy');

    // ---- Modul Pengelolaan: Agenda & Reminder ----
    Route::get('/modul/agenda', function (Request $request) {
        $query = \App\Models\Event::query();

        // Filter search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('jenis', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        // Filter jenis
        if ($request->filled('jenis') && $request->jenis !== 'semua') {
            $query->where('jenis', $request->jenis);
        }

        // Filter status
        if ($request->filled('status_filter') && $request->status_filter !== 'semua') {
            $query->where('status', $request->status_filter);
        }

        // Filter publik
        if ($request->filled('publik') && $request->publik !== 'semua') {
            $isPublic = $request->publik === 'ya' ? 1 : 0;
            $query->where('tampil_di_publik', $isPublic);
        }

        // Filter tanggal
        if ($request->filled('tanggal_dari')) {
            try {
                $tanggalDari = str_contains($request->tanggal_dari, '/')
                    ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->tanggal_dari)->startOfDay()
                    : \Carbon\Carbon::parse($request->tanggal_dari)->startOfDay();
            } catch (\Throwable) {
                $tanggalDari = \Carbon\Carbon::parse($request->tanggal_dari)->startOfDay();
            }
            $query->where('tanggal_mulai', '>=', $tanggalDari);
        }

        if ($request->filled('tanggal_sampai')) {
            try {
                $tanggalSampai = str_contains($request->tanggal_sampai, '/')
                    ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->tanggal_sampai)->endOfDay()
                    : \Carbon\Carbon::parse($request->tanggal_sampai)->endOfDay();
            } catch (\Throwable) {
                $tanggalSampai = \Carbon\Carbon::parse($request->tanggal_sampai)->endOfDay();
            }
            $query->where('tanggal_mulai', '<=', $tanggalSampai);
        }

        $events = $query->orderBy('tanggal_mulai', 'desc')->paginate(15)->withQueryString();

        // Use canonical event types list instead of distinct from database
        $jenisOptions = collect(config('event_types.types', []));

        // Get public events for display cards
        // F-PERF-1 (audit UI): dulu ->get() tanpa batas — begitu data event
        // nambah banyak (sudah 40+ setelah migrasi CMS lama), halaman ini jadi
        // >28.000px tinggi dan load 9+ detik karena tiap event dirender jadi
        // kartu detail besar (9 field grid). Dipaginasi biar DOM-nya wajar.
        $publicEvents = \App\Models\Event::where('status', 'aktif')
            ->where('tampil_di_publik', true)
            ->orderBy('tanggal_mulai', 'desc')
            ->paginate(8, ['*'], 'publicEvents_page')
            ->withQueryString();

        return view('admin.modul.agenda', compact('events', 'jenisOptions', 'publicEvents'));
    })->name('admin.modul.agenda');

    Route::post('/modul/agenda', function (Request $request) {
        $service = app(\App\Services\AgendaSettingsService::class);
        $payload = $request->input('agenda', []);
        $pageVisibility = $request->input('page_visibility', []);
        $catalog = $service->catalog();

        foreach ($catalog as $index => $item) {
            $slug = $item['slug'] ?? null;

            if (!$slug || !isset($payload[$slug])) {
                continue;
            }

            $catalog[$index] = array_merge($item, $payload[$slug]);
            $catalog[$index]['status'] = ($payload[$slug]['status'] ?? 'draft') === 'tampil' ? 'tampil' : 'draft';
        }

        $service->save($catalog, $pageVisibility);

        return redirect()->route('admin.modul.agenda')->with('success', 'Agenda berhasil disimpan.');
    })->name('admin.modul.agenda.update');

    Route::get('/modul/reminder', [JadwalReminderController::class, 'index'])->name('admin.modul.reminder');
    Route::post('/modul/reminder', [JadwalReminderController::class, 'store'])->name('admin.modul.reminder.store');
    Route::put('/modul/reminder/{id}', [JadwalReminderController::class, 'update'])->name('admin.modul.reminder.update');
    Route::post('/modul/reminder/{id}/toggle', [JadwalReminderController::class, 'toggle'])->name('admin.modul.reminder.toggle');
    Route::post('/modul/reminder/{id}/kirim-test', [JadwalReminderController::class, 'kirimTest'])->name('admin.modul.reminder.kirim-test');
    Route::delete('/modul/reminder/{id}', [JadwalReminderController::class, 'destroy'])->name('admin.modul.reminder.destroy');

    // ---- Modul Pengelolaan: Kas & Dompet ----
    Route::get('/kas', [AdminKasController::class, 'index'])->name('admin.kas.index');
    Route::get('/kas/export/pdf', [AdminKasController::class, 'exportPdf'])->name('admin.kas.export.pdf');
    Route::get('/kas/export/excel', [AdminKasController::class, 'exportExcel'])->name('admin.kas.export.excel');
    Route::post('/kas', [AdminKasController::class, 'store'])->name('admin.kas.store');

    // ---- FR-EVT-03: Rekap Keuangan per Event & Kategori ----
    Route::get('/rekap-keuangan', [RekapKeuanganEventController::class, 'index'])->name('admin.rekap-keuangan.index');

    // CRUD Dompet
    Route::post('/kas/dompet', [AdminKasController::class, 'storeDompet'])->name('admin.kas.dompet.store');
    Route::put('/kas/dompet/{id}', [AdminKasController::class, 'updateDompet'])->name('admin.kas.dompet.update');
    Route::delete('/kas/dompet/{id}', [AdminKasController::class, 'destroyDompet'])->name('admin.kas.dompet.destroy');

    // CRUD Master Akun Kas
    // F0 (2026-09-29): `show` dibuang — tidak ada halaman Detail akun, dan
    // rutenya satu-satunya yang tanpa rujukan di seluruh aplikasi.
    Route::resource('kas_akun', \App\Http\Controllers\KasAkunController::class)
        ->names('admin.kas_akun')
        ->except(['show']);

    // ---- Integrasi (FR-ADM-02) ----
    Route::get('/integrasi', [\App\Http\Controllers\AdminIntegrasiController::class, 'index'])
        ->name('admin.integrasi.index');

    // Detail agenda: laporan keuangan & dokumentasi dipisah per event (FR-EVT-03)
    Route::get('/modul/agenda/{event}', [\App\Http\Controllers\EventDetailController::class, 'show'])
        ->whereNumber('event')
        ->name('admin.modul.agenda.show');

    // Unggah & hapus DOKUMENTASI agenda (foto kegiatan) dari halaman detail
    Route::post('/modul/agenda/{event}/dokumentasi', [\App\Http\Controllers\EventDetailController::class, 'unggahDokumentasi'])
        ->whereNumber('event')
        ->name('admin.modul.agenda.dokumentasi.unggah');
    Route::delete('/modul/agenda/{event}/dokumentasi', [\App\Http\Controllers\EventDetailController::class, 'hapusDokumentasi'])
        ->whereNumber('event')
        ->name('admin.modul.agenda.dokumentasi.hapus');

        // Halaman utama Bot WhatsApp (dipakai sidebar + tujuan redirect setelah simpan).
        // URI sama dengan POST /integrasi/whatsapp, metode berbeda → tidak bentrok.
        Route::get('/integrasi/whatsapp', [\App\Http\Controllers\AdminIntegrasiController::class, 'index'])
            ->name('admin.integrasi.whatsapp')
            ->defaults('tab', 'whatsapp');

        Route::post('/integrasi/whatsapp', [\App\Http\Controllers\AdminIntegrasiController::class, 'store'])
            ->name('admin.integrasi.whatsapp.save');

        Route::post('/integrasi/whatsapp/apply', [\App\Http\Controllers\AdminIntegrasiController::class, 'applyToGateway'])
            ->name('admin.integrasi.whatsapp.apply');

        Route::get('/integrasi/whatsapp/status', [\App\Http\Controllers\AdminIntegrasiController::class, 'statusJson'])
            ->name('admin.integrasi.whatsapp.status');

        Route::get('/integrasi/verifikasi-transfer', [\App\Http\Controllers\AdminIntegrasiController::class, 'index'])
            ->name('admin.integrasi.verifikasi')
            ->defaults('tab', 'verifikasi');

        // ---- Broadcast WhatsApp: ke Grup + Anggota (FR-WA-03 manual) ----
        Route::get('/broadcast', [\App\Http\Controllers\AdminBroadcastController::class, 'index'])
            ->name('admin.broadcast.index');
        Route::post('/broadcast/preview', [\App\Http\Controllers\AdminBroadcastController::class, 'preview'])
            ->name('admin.broadcast.preview');
        Route::post('/broadcast/send', [\App\Http\Controllers\AdminBroadcastController::class, 'send'])
            ->name('admin.broadcast.send');
        Route::post('/broadcast/settings', [\App\Http\Controllers\AdminBroadcastController::class, 'storeSettings'])
            ->name('admin.broadcast.settings');
        Route::post('/broadcast/reminder/run', [\App\Http\Controllers\AdminBroadcastController::class, 'runReminder'])
            ->name('admin.broadcast.reminder.run');

        Route::get('/integrasi/status', [\App\Http\Controllers\AdminIntegrasiController::class, 'index'])
            ->name('admin.integrasi.status')
            ->defaults('tab', 'status');

        Route::get('/zakat', [\App\Http\Controllers\AdminZakatController::class, 'index'])->name('admin.zakat.index');
        Route::get('/zakat/data', [\App\Http\Controllers\AdminZakatController::class, 'data'])->name('admin.zakat.data');
        Route::get('/zakat/tatap-muka', [\App\Http\Controllers\AdminZakatController::class, 'formTatapMuka'])->name('admin.zakat.tatap-muka');
        Route::post('/zakat/direct', [\App\Http\Controllers\AdminZakatController::class, 'storeDirect'])->name('admin.zakat.store-direct');
        Route::post('/zakat/tatap-muka/{id}/verifikasi', [\App\Http\Controllers\AdminZakatController::class, 'verifikasiTatapMuka'])->name('admin.zakat.tatap-muka.verifikasi');
        Route::post('/zakat/tatap-muka/{id}/tolak', [\App\Http\Controllers\AdminZakatController::class, 'tolakTatapMuka'])->name('admin.zakat.tatap-muka.tolak');
        Route::get('/zakat/verifikasi', [\App\Http\Controllers\AdminZakatController::class, 'verifikasi'])->name('admin.zakat.verifikasi');
        Route::post('/zakat/verifikasi/{id}', [\App\Http\Controllers\ZakatController::class, 'prosesVerifikasi'])->name('admin.zakat.prosesVerifikasi');
        Route::post('/zakat/override/{id}', [\App\Http\Controllers\ZakatController::class, 'overrideVerifikasi'])->name('admin.zakat.override');

        // ---- Mustahik (Admin) ----
        Route::get('/mustahik', [MustahikController::class, 'index'])->name('admin.mustahik.index');
        Route::post('/mustahik', [MustahikController::class, 'store'])->name('admin.mustahik.store');
        Route::put('/mustahik/{id}', [MustahikController::class, 'update'])->name('admin.mustahik.update');
        Route::delete('/mustahik/{id}', [MustahikController::class, 'destroy'])->name('admin.mustahik.destroy');
        Route::get('/mustahik/{id}/cetak-kupon', [MustahikController::class, 'cetakKupon'])->name('admin.mustahik.cetak-kupon');

        // ---- Modul Kurban (cermin panel admin dari halaman /ui/kurban/*) ----
        // View kurban owner memakai pola `request()->is('admin*') ? route('admin.kurban.x')
        // : route('kurban.x')` supaya SATU view bisa disajikan di dua konteks —
        // grup ini yang melayani sisi /admin/* (super_admin).
        Route::get('/kurban', [KurbanController::class, 'adminIndex'])->name('admin.kurban.index');
        Route::get('/kurban/kalkulator', [KurbanController::class, 'kalkulator'])->name('admin.kurban.kalkulator');
        // F-UI-4 (audit): halaman pelacakan kupon khusus admin, digerbang
        // super_admin — dulu tombol "Pelacakan" malah membuka halaman PUBLIK
        // (kurban.tracking) tanpa login sama sekali.
        Route::get('/kurban/pelacakan', [KurbanController::class, 'trackingAdmin'])->name('admin.kurban.tracking');
        // F1: `/admin/kurban/scanner` kini 301 → kanonik `/ui/kurban/scanner`
        // (lihat "Scanner kupon kurban — aksi panitia"); nama route dipertahankan
        // supaya tautan sidebar & tautan lama tetap hidup.
        Route::get('/kurban/slot-sapi', [KurbanSlotController::class, 'index'])->name('admin.kurban.slot-sapi');

        // ---- Penerima kurban dari JAMA'AH MUKIM (2026-09-22) ----
        // Warga mukim (tabel `jemaah`) ikut bisa menerima kupon/jatah daging kurban,
        // tidak lagi hanya mustahik.
        Route::get('/kurban/penerima-mukim', [\App\Http\Controllers\KurbanPenerimaMukimController::class, 'index'])
            ->name('admin.kurban.penerima');
        Route::post('/kurban/penerima-mukim/terbitkan', [\App\Http\Controllers\KurbanPenerimaMukimController::class, 'terbitkan'])
            ->name('admin.kurban.penerima.terbitkan');

        // ---- Pengaturan ----
        // FIX 2026-09-15: closure lama mengembalikan view('admin.pengaturan.sistem')
        // TANPA $periodeMulai/$periodeSelesai/$periodInfo → halaman 500.
        // Arahkan ke SettingController@profil (satu-satunya penyedia data view ini).
        Route::get('/pengaturan/sistem', [\App\Http\Controllers\SettingController::class, 'profil'])
            ->name('admin.pengaturan.sistem');
        Route::post('/pengaturan/sistem', [\App\Http\Controllers\SettingController::class, 'updateSistem'])
            ->name('admin.pengaturan.sistem.update');

        Route::get('/pengaturan/profil', [\App\Http\Controllers\SettingController::class, 'profil'])->name('admin.pengaturan.profil');
        Route::post('/pengaturan/keamanan/token/{nama}/generate', [\App\Http\Controllers\SettingController::class, 'keamananTokenGenerate'])
            ->name('admin.pengaturan.keamanan.token.generate');
        Route::put('/pengaturan/periode-fitrah', [\App\Http\Controllers\SettingController::class, 'updatePeriodeFitrah'])->name('admin.pengaturan.periode-fitrah.update');

        // Revisi 2026-09-17: tombol "Zona Berbahaya" di Pengaturan Sistem.
        // Dulu tombol mati (tanpa route/aksi) — sekarang benar-benar berjalan.
        Route::post('/pengaturan/reset-queue', [\App\Http\Controllers\SettingController::class, 'resetQueue'])
            ->name('admin.pengaturan.reset-queue');
        Route::post('/pengaturan/bersihkan-cache', [\App\Http\Controllers\SettingController::class, 'bersihkanCache'])
            ->name('admin.pengaturan.bersihkan-cache');

        // Revisi 2026-09-17: tanggal Hari Besar Islam bisa diedit pemilik
        // (dulu hardcode di kode → banyak tanggal meleset ~2 minggu).
        Route::post('/pengaturan/hari-besar', [\App\Http\Controllers\SettingController::class, 'updateHariBesar'])
            ->name('admin.pengaturan.hari-besar.update');
        Route::post('/pengaturan/hari-besar/reset', [\App\Http\Controllers\SettingController::class, 'resetHariBesar'])
            ->name('admin.pengaturan.hari-besar.reset');

        // FR-TEMA-01: Tema Warna Dinamis (Material You / M3 Dynamic Color).
        // Semua JSON (dipanggil fetch() dari sistem.blade.php), bukan form biasa.
        Route::prefix('pengaturan/tema-dinamis')->group(function () {
            Route::get('/status', [\App\Http\Controllers\TemaDinamisController::class, 'status'])
                ->name('admin.pengaturan.tema-dinamis.status');
            Route::post('/generate', [\App\Http\Controllers\TemaDinamisController::class, 'generate'])
                ->name('admin.pengaturan.tema-dinamis.generate');
            Route::post('/generate-manual', [\App\Http\Controllers\TemaDinamisController::class, 'generateManual'])
                ->name('admin.pengaturan.tema-dinamis.generate-manual');
            Route::post('/terapkan', [\App\Http\Controllers\TemaDinamisController::class, 'terapkan'])
                ->name('admin.pengaturan.tema-dinamis.terapkan');
            Route::post('/buang', [\App\Http\Controllers\TemaDinamisController::class, 'buang'])
                ->name('admin.pengaturan.tema-dinamis.buang');
            Route::post('/aktifkan', [\App\Http\Controllers\TemaDinamisController::class, 'aktifkan'])
                ->name('admin.pengaturan.tema-dinamis.aktifkan');
            Route::post('/nonaktifkan', [\App\Http\Controllers\TemaDinamisController::class, 'nonaktifkan'])
                ->name('admin.pengaturan.tema-dinamis.nonaktifkan');
        });

        // F4: closure lama hanya mengirim ['tab' => 'hak-akses'] sehingga view
        // kehilangan $periodeMulai/$periodeSelesai/$periodInfo → 500. Arahkan ke
        // SettingController@profil (satu-satunya penyedia data view ini).
        Route::get('/pengaturan/hak-akses', [\App\Http\Controllers\SettingController::class, 'profil'])
            ->name('admin.pengaturan.hak-akses');

        // FR-ZKT-08: Pengaturan Kalkulator Zakat Maal
        Route::get('/pengaturan/zakat-maal', [\App\Http\Controllers\SettingZakatMaalController::class, 'index'])->name('admin.pengaturan.zakat-maal');
        Route::put('/pengaturan/zakat-maal', [\App\Http\Controllers\SettingZakatMaalController::class, 'update'])->name('admin.pengaturan.zakat-maal.update');
});

// =========================================================================
// ALIAS ALAMAT LAMA RANAH MARBOT — 301 ke `/posko/*` (D2, 2026-09-29)
//
// Semua halaman marbot dulu ada di `/ui/*`; sekarang gerbangnya `/posko/*`.
// Tautan, QR, bookmark, dan dokumen lama tetap hidup lewat 301 di bawah.
// Diletakkan di UJUNG berkas supaya rute asli yang sudah terdaftar lebih dulu
// (mis. `POST /ui/jumatan` untuk input infak) tetap menang — rute redirect ini
// menerima semua metode, jadi urutan pendaftaran itu penting.
// =========================================================================
Route::redirect('/ui/jumatan', '/posko/jumatan', 301);
Route::redirect('/ui/petugas', '/posko/petugas', 301);
Route::redirect('/ui/kas-tunai', '/posko/kas-tunai', 301);
Route::redirect('/ui/kurban/manajemen', '/posko/kurban/manajemen', 301);
Route::redirect('/ui/kurban/slot-sapi', '/posko/kurban/slot-sapi', 301);
Route::redirect('/ui/kurban/scanner', '/posko/scanner', 301);
Route::redirect('/ui/mustahik', '/posko/mustahik', 301);
Route::redirect('/ui/agenda', '/posko/agenda', 301);
Route::redirect('/ui/zakat/verifikasi', '/posko/zakat/verifikasi', 301);
Route::redirect('/ui/zakat/tatap-muka', '/posko/zakat/tatap-muka', 301);
Route::redirect('/kurban', '/ui/kurban', 301)->name('kurban.create');
// Halaman Fallback Offline PWA
// Halaman Fallback Offline PWA & Berkas Service Worker / Manifest
Route::view('/offline', 'offline')->name('offline');

Route::get('/manifest.json', function () {
    return response(file_get_contents(public_path('manifest.json')), 200, [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->name('pwa.manifest');

Route::get('/sw.js', function () {
    return response(file_get_contents(public_path('sw.js')), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.sw');
