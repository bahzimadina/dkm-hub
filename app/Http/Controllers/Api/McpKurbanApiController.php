<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Models\Event;
use App\Models\JadwalReminder;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\User;
use App\Services\IntegrationConfigService;
use App\Services\KurbanDistribusiService;
use App\Services\KurbanService;
use App\Services\WhatsAppBridgeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Batch 4 — Paritas fitur panel admin & marbot lewat bot WhatsApp (klien MCP).
 *
 * Modul: KURBAN (admin + marbot), REMINDER, BROADCAST, DOKUMENTASI AGENDA.
 *
 * Acuan (dibaca lalu ditiru, TIDAK diubah): KurbanController, KurbanService,
 * KurbanDistribusiService, JadwalReminderController, AdminBroadcastController,
 * EventDetailController, EventController::simpanDokumentasi().
 *
 * Batas peran mengikuti halaman web sumber:
 *  - Rute /v1/masjid/admin/*  → middleware `kas.write.admin` (super admin
 *    terverifikasi: X-Admin-Key + X-Caller-Kontak super_admin terdaftar).
 *  - Rute /v1/masjid/kurban/* (daftar tunai & verifikasi tunai) → middleware
 *    `kas.write.tunai` (super admin ATAU marbot), cermin /ui/kurban/manajemen.
 *    Marbot DILARANG menyentuh kurban non-tunai (transfer) → 403.
 *
 * Konvensi balasan: { status, message, data, wa_reply } seperti
 * HermesAdminApiController & MarbotKasApiController.
 */
class McpKurbanApiController extends Controller
{
    public function __construct(
        protected KurbanService $kurbanService,
        protected KurbanDistribusiService $distribusiService,
    ) {
    }

    // =====================================================================
    // KURBAN — ADMIN (super admin)
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/kurban
     * Filter: q, status_pembayaran, payment_method, jenis_hewan, limit.
     */
    public function kurbanIndex(Request $request): JsonResponse
    {
        $query = Kurban::query();

        if ($request->filled('q')) {
            $cari = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('atas_nama', 'like', '%' . $cari . '%')
                    ->orWhere('tracking_code', 'like', '%' . $cari . '%')
                    ->orWhere('nomor_whatsapp', 'like', '%' . $cari . '%')
                    ->orWhere('nomor_kelompok', 'like', '%' . $cari . '%');
            });
        }

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', (string) $request->query('status_pembayaran'));
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->query('payment_method'));
        }

        if ($request->filled('jenis_hewan')) {
            $query->where('jenis_hewan', (string) $request->query('jenis_hewan'));
        }

        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $daftar = $query->orderByDesc('id')->limit($limit)->get();

        // ---- Ringkasan (seluruh data, bukan hasil filter) -----------------
        $semua = Kurban::all();

        $perStatusPembayaran = [];
        foreach ($semua->groupBy(fn (Kurban $k) => (string) ($k->status_pembayaran ?: 'belum_bayar')) as $status => $baris) {
            $perStatusPembayaran[$status] = $baris->count();
        }

        $ringkasan = [
            'total_pendaftar'      => $semua->count(),
            'total_ekor'           => $semua->count(),
            'total_sapi'           => $semua->where('jenis_hewan', 'sapi')->count(),
            'total_kambing'        => $semua->where('jenis_hewan', 'kambing')->count(),
            'total_lunas'          => $semua->where('status_pembayaran', 'lunas')->count(),
            'total_menunggu_verifikasi' => $semua->where('status_pembayaran', 'menunggu_verifikasi')->count(),
            'total_belum_bayar'    => $semua->where('status_pembayaran', 'belum_bayar')->count(),
            'total_tidak_terverifikasi' => $semua->where('status_pembayaran', 'pembayaran_tidak_terverifikasi')->count(),
            'total_nominal'        => (float) $semua->sum('nominal'),
            'per_status_pembayaran' => $perStatusPembayaran,
        ];

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar pendaftaran kurban berhasil diambil.',
            'data'    => [
                'ringkasan' => $ringkasan,
                'total'     => $daftar->count(),
                'daftar'    => $daftar->map(fn (Kurban $k) => $this->ringkasKurban($k))->values(),
            ],
            'wa_reply' => "*Data Kurban*\n\n"
                . "Pendaftar: *{$ringkasan['total_pendaftar']}* ekor\n"
                . "  – Sapi: {$ringkasan['total_sapi']} • Kambing: {$ringkasan['total_kambing']}\n"
                . "Lunas: *{$ringkasan['total_lunas']}*\n"
                . "Menunggu verifikasi: {$ringkasan['total_menunggu_verifikasi']}\n"
                . 'Belum terverifikasi: ' . $ringkasan['total_tidak_terverifikasi'] . "\n"
                . 'Total dana: *Rp ' . number_format($ringkasan['total_nominal'], 0, ',', '.') . '*',
        ]);
    }

    /**
     * PUT /api/v1/masjid/admin/kurban/{id}
     * Ubah data kurban: berat_bersih, hak_persen, hak_paha_cap_kg,
     * jatah_per_jiwa_gram, opsi_daging, organ_detail, nomor_kelompok,
     * nomor_whatsapp, atas_nama.
     */
    public function kurbanUpdate(Request $request, $id): JsonResponse
    {
        $kurban = Kurban::find($id);

        if (! $kurban) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kurban #{$id} tidak ditemukan.",
            ], 404);
        }

        $request->validate([
            'berat_bersih'          => 'nullable|numeric|min:0',
            'hak_persen'            => 'nullable|numeric|min:0|max:100',
            'hak_paha_cap_kg'       => 'nullable|numeric|min:0',
            'jatah_per_jiwa_gram'   => 'nullable|integer|min:0',
            'opsi_daging'           => 'nullable|in:sepertiga,paha,diserahkan',
            'organ_detail'          => 'nullable|string|max:255',
            'nomor_kelompok'        => 'nullable|string|max:50',
            'nomor_whatsapp'        => 'nullable|string|max:30',
            'atas_nama'             => 'nullable|string|max:150',
        ], [
            'hak_persen.max'      => 'Persentase hak pekurban maksimal 100.',
            'jatah_per_jiwa_gram.integer' => 'Jatah per jiwa (gram) harus berupa angka bulat.',
        ]);

        // Field angka pembagian daging: dikirim walau kosong → disimpan apa
        // adanya (admin boleh mengosongkan override → kembali ke setelan global).
        // Perilaku sama dengan KurbanController@updateStatus.
        foreach (['berat_bersih', 'hak_persen', 'hak_paha_cap_kg', 'jatah_per_jiwa_gram'] as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $nilai = $request->input($field);

            $kurban->{$field} = ($nilai === null || $nilai === '')
                ? null
                : ($field === 'jatah_per_jiwa_gram' ? (int) $nilai : (float) $nilai);
        }

        // Field teks: hanya disimpan bila benar-benar dikirim.
        foreach (['opsi_daging', 'organ_detail', 'nomor_kelompok', 'nomor_whatsapp'] as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $nilai = $request->input($field);
            $kurban->{$field} = ($nilai === null || $nilai === '') ? null : (string) $nilai;
        }

        // Nama pekurban tidak boleh kosong (kolom NOT NULL di skema).
        if ($request->filled('atas_nama')) {
            $kurban->atas_nama = (string) $request->input('atas_nama');
        }

        $kurban->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Data kurban berhasil diperbarui.',
            'data'     => $this->ringkasKurban($kurban->fresh()),
            'wa_reply' => "*Data kurban diperbarui*\n\n"
                . "{$kurban->atas_nama} ({$kurban->tracking_code})\n"
                . ucfirst((string) $kurban->jenis_hewan) . ' — ' . (string) $kurban->tipe_paket . "\n"
                . 'Berat bersih: ' . ($kurban->berat_bersih !== null ? $kurban->berat_bersih . ' kg' : 'belum diisi') . "\n"
                . 'Opsi daging: ' . (string) ($kurban->opsi_daging ?: '-')
                . ($kurban->jatah_per_jiwa_gram ? "\nJatah per jiwa: {$kurban->jatah_per_jiwa_gram} gram" : ''),
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/{id}/verifikasi
     * Tandai pembayaran LUNAS (cermin KurbanController@verifikasiPembayaran).
     */
    public function kurbanVerifikasi(Request $request, $id): JsonResponse
    {
        $kurban = Kurban::find($id);

        if (! $kurban) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kurban #{$id} tidak ditemukan.",
            ], 404);
        }

        // Cermin pengaman web: verifikasi pembayaran TRANSFER hanya Super Admin.
        // Rute ini sudah di balik `kas.write.admin`, jadi caller pasti super_admin —
        // pengaman dipertahankan supaya perilaku identik bila middleware berubah.
        if (! $this->isSuperAdmin($request) && ! $this->bermetodeTunai($kurban)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Verifikasi pembayaran transfer hanya untuk Super Admin.',
            ], 403);
        }

        $kurban->status_pembayaran = 'lunas';
        $kurban->save();

        $jumlahKupon = KurbanKupon::where('kurban_id', $kurban->id)->count();
        $kuponAktif = KurbanKupon::where('kurban_id', $kurban->id)->where('status', 'aktif')->count();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Pembayaran kurban ditandai LUNAS.',
            'data'     => $this->ringkasKurban($kurban->fresh()) + [
                'kupon_terbit'      => $jumlahKupon,
                'kupon_aktif'       => $kuponAktif,
            ],
            'wa_reply' => "*Pembayaran kurban LUNAS*\n\n"
                . "{$kurban->atas_nama}\n"
                . "Kode: {$kurban->tracking_code}\n"
                . 'Rp ' . number_format((float) $kurban->nominal, 0, ',', '.') . "\n\n"
                . "Kupon/QR pengambilan daging kini *TERBUKA* untuk pekurban ini.\n"
                . 'Bisa diterbitkan lewat menu kurban (terbitkan kupon) bila belum ada.',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/{id}/tolak
     * Tandai "pembayaran tidak terverifikasi" + alasan (opsional).
     */
    public function kurbanTolak(Request $request, $id): JsonResponse
    {
        $kurban = Kurban::find($id);

        if (! $kurban) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kurban #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'alasan' => 'nullable|string|max:255',
        ]);

        if (! $this->isSuperAdmin($request) && ! $this->bermetodeTunai($kurban)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Penolakan pembayaran transfer hanya untuk Super Admin.',
            ], 403);
        }

        // Catatan: skema `kurban` tidak punya kolom alasan penolakan — alasan
        // hanya dikembalikan di balasan (web pun hanya mengubah status).
        $alasan = trim((string) ($validated['alasan'] ?? ''));

        $kurban->status_pembayaran = 'pembayaran_tidak_terverifikasi';
        $kurban->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Pembayaran kurban ditandai TIDAK TERVERIFIKASI.',
            'data'     => $this->ringkasKurban($kurban->fresh()) + [
                'alasan' => $alasan !== '' ? $alasan : null,
            ],
            'wa_reply' => "*Pembayaran tidak terverifikasi*\n\n"
                . "{$kurban->atas_nama} ({$kurban->tracking_code})\n"
                . ($alasan !== '' ? "Alasan: {$alasan}\n" : '')
                . "\nKupon pengambilan daging *belum dibuka*. Mohon hubungi amil/DKM untuk pengecekan.",
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/{id}/status
     * Ubah status proses: pendaftaran|tiba|penyembelihan|siap_diambil|selesai.
     * ('disembelih' diterima sebagai alias 'penyembelihan' agar bot tidak salah
     *  menyimpan nilai yang tidak dikenal halaman web.)
     */
    public function kurbanStatus(Request $request, $id): JsonResponse
    {
        $kurban = Kurban::find($id);

        if (! $kurban) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kurban #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'status'       => 'required|in:pendaftaran,tiba,penyembelihan,disembelih,siap_diambil,selesai',
            'opsi_daging'  => 'nullable|in:sepertiga,paha,diserahkan',
            'organ_detail' => 'nullable|string|max:255',
            'berat_bersih' => 'nullable|numeric|min:0',
        ], [
            'status.required' => 'Status kurban wajib diisi.',
            'status.in'       => 'Status harus salah satu: pendaftaran, tiba, penyembelihan, siap_diambil, selesai.',
        ]);

        $status = $validated['status'] === 'disembelih' ? 'penyembelihan' : $validated['status'];

        $kurban->status = $status;

        if (! empty($validated['opsi_daging'])) {
            $kurban->opsi_daging = $validated['opsi_daging'];
        }

        if ($request->has('organ_detail')) {
            $kurban->organ_detail = $validated['organ_detail'] ?? null;
        }

        if ($request->has('berat_bersih')) {
            $nilai = $request->input('berat_bersih');
            $kurban->berat_bersih = ($nilai === null || $nilai === '') ? null : (float) $nilai;
        }

        if ($status === 'tiba' && ! $kurban->waktu_tiba) {
            $kurban->waktu_tiba = now();
        } elseif ($status === 'penyembelihan' && ! $kurban->waktu_sembelih) {
            $kurban->waktu_sembelih = now();
        }

        $kurban->save();

        $label = [
            'pendaftaran'   => 'Pendaftaran',
            'tiba'          => 'Hewan Tiba',
            'penyembelihan' => 'Penyembelihan',
            'siap_diambil'  => 'Siap Diambil',
            'selesai'       => 'Selesai',
        ][$status] ?? $status;

        return response()->json([
            'status'   => 'success',
            'message'  => 'Status proses kurban berhasil diperbarui.',
            'data'     => $this->ringkasKurban($kurban->fresh()),
            'wa_reply' => "*Status kurban diperbarui*\n\n"
                . "{$kurban->atas_nama} ({$kurban->tracking_code})\n"
                . "Status: *{$label}*",
        ]);
    }

    /**
     * GET /api/v1/masjid/admin/kurban/kalkulator
     * Opsional: kurban_id, berat_bersih, jatah_per_jiwa_gram (SIMULASI —
     * nilai override TIDAK disimpan; dihitung di dalam transaksi yang di-rollback).
     */
    public function kurbanKalkulator(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kurban_id'           => 'nullable|integer',
            'berat_bersih'        => 'nullable|numeric|min:0',
            'jatah_per_jiwa_gram' => 'nullable|integer|min:0',
        ], [
            'kurban_id.integer'           => 'ID kurban harus berupa angka.',
            'jatah_per_jiwa_gram.integer' => 'Jatah per jiwa (gram) harus berupa angka bulat.',
        ]);

        $adaSimulasi = $request->filled('kurban_id')
            || $request->filled('berat_bersih')
            || $request->filled('jatah_per_jiwa_gram');

        $target = null;

        if ($request->filled('kurban_id')) {
            $target = Kurban::find($validated['kurban_id']);

            if (! $target) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Data kurban #{$validated['kurban_id']} tidak ditemukan.",
                ], 404);
            }
        }

        $hasil = null;

        // Override hanya untuk SIMULASI → dibungkus transaksi lalu di-rollback
        // supaya tidak ada satu pun perubahan yang tersimpan. (Bila sudah ada
        // transaksi luar, Laravel memakai savepoint sehingga aman.)
        DB::beginTransaction();

        try {
            if ($adaSimulasi) {
                $sasaran = $target ? collect([$target]) : Kurban::all();

                foreach ($sasaran as $kurban) {
                    if ($request->filled('berat_bersih')) {
                        $kurban->berat_bersih = (float) $validated['berat_bersih'];
                    }
                    if ($request->filled('jatah_per_jiwa_gram')) {
                        $kurban->jatah_per_jiwa_gram = (int) $validated['jatah_per_jiwa_gram'];
                    }
                    $kurban->save();
                }
            }

            $hasil = $this->kurbanService->hitungKalkulasiDaging();
        } finally {
            DB::rollBack();
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Kalkulasi distribusi daging kurban berhasil dihitung.',
            'data'    => $hasil + [
                'simulasi'   => (bool) $adaSimulasi,
                'kurban_id'  => $target?->id,
                'disimpan'   => false,
            ],
            'wa_reply' => "*Kalkulasi Daging Kurban*\n\n"
                . "Total hewan: *{$hasil['total_hewan']} ekor*\n"
                . "Karkas: *{$hasil['total_daging_karkas_kg']} kg*\n"
                . "Hak pekurban: *{$hasil['total_hak_pekurban_kg']} kg*\n"
                . "Untuk penerima: *{$hasil['total_daging_mustahik_kg']} kg*\n"
                . "Penerima: {$hasil['total_penerima_kk']} KK ({$hasil['total_penerima_jiwa']} jiwa)\n"
                . "  – Mustahik: {$hasil['total_mustahik_kk']} KK • Jemaah mukim: {$hasil['total_jemaah_kk']} KK\n"
                . "Jatah/Jiwa: *{$hasil['jatah_per_poin_gram']} gram*"
                . ($adaSimulasi ? "\n\nℹAngka di atas hasil SIMULASI (tidak disimpan)." : ''),
        ]);
    }

    /**
     * GET /api/v1/masjid/kurban/kalkulator-publik
     * Versi PUBLIK (tanpa login/admin key) dari kalkulator distribusi daging
     * kurban untuk jemaah via bot WhatsApp. Sengaja TIDAK menerima `kurban_id`
     * (beda dari kurbanKalkulator() di atas) supaya tidak ada yang bisa
     * mem-probe/ubah data kurban spesifik milik orang lain lewat endpoint
     * tanpa autentikasi ini — hanya simulasi agregat seluruh masjid yang
     * diizinkan (sama seperti saat kurban_id dikosongkan di versi admin).
     */
    public function kurbanKalkulatorPublik(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'berat_bersih'        => 'nullable|numeric|min:0|max:2000',
            'jatah_per_jiwa_gram' => 'nullable|integer|min:0|max:10000',
        ], [
            'jatah_per_jiwa_gram.integer' => 'Jatah per jiwa (gram) harus berupa angka bulat.',
        ]);

        $adaSimulasi = $request->filled('berat_bersih') || $request->filled('jatah_per_jiwa_gram');

        $hasil = null;

        // Simulasi (kalau ada) dibungkus transaksi lalu di-rollback — sama
        // persis prinsipnya dengan kurbanKalkulator(): tidak ada satu pun
        // perubahan yang pernah benar-benar tersimpan.
        DB::beginTransaction();

        try {
            if ($adaSimulasi) {
                foreach (Kurban::all() as $kurban) {
                    if ($request->filled('berat_bersih')) {
                        $kurban->berat_bersih = (float) $validated['berat_bersih'];
                    }
                    if ($request->filled('jatah_per_jiwa_gram')) {
                        $kurban->jatah_per_jiwa_gram = (int) $validated['jatah_per_jiwa_gram'];
                    }
                    $kurban->save();
                }
            }

            $hasil = $this->kurbanService->hitungKalkulasiDaging();
        } finally {
            DB::rollBack();
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Kalkulasi distribusi daging kurban berhasil dihitung.',
            'data'    => $hasil + [
                'simulasi' => (bool) $adaSimulasi,
                'disimpan' => false,
            ],
            'wa_reply' => "Kalkulasi daging kurban masjid\n\n"
                . "Total hewan: {$hasil['total_hewan']} ekor\n"
                . "Karkas: {$hasil['total_daging_karkas_kg']} kg\n"
                . "Hak pekurban: {$hasil['total_hak_pekurban_kg']} kg\n"
                . "Untuk penerima: {$hasil['total_daging_mustahik_kg']} kg\n"
                . "Penerima: {$hasil['total_penerima_kk']} KK ({$hasil['total_penerima_jiwa']} jiwa) "
                . "- mustahik {$hasil['total_mustahik_kk']} KK, jemaah mukim {$hasil['total_jemaah_kk']} KK\n"
                . "Jatah per jiwa: {$hasil['jatah_per_poin_gram']} gram"
                . ($adaSimulasi ? "\n\nAngka di atas hasil simulasi, belum tentu angka final tahun ini." : ''),
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/terbitkan-kupon
     * Penerbitan kupon penerima (mustahik / jemaah mukim / keduanya).
     */
    public function kurbanTerbitkanKupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kurban_id'           => 'required|integer|exists:kurban,id',
            'sumber_penerima'     => 'nullable|in:mustahik,jemaah,semua',
            'mustahik_ids'        => 'nullable|array',
            'mustahik_ids.*'      => 'integer',
            'jemaah_ids'          => 'nullable|array',
            'jemaah_ids.*'        => 'integer',
            'masa_berlaku_hari'   => 'nullable|integer|min:1|max:60',
            'expired_at'          => 'nullable|date',
            'force_regenerate'    => 'nullable|boolean',
        ], [
            'kurban_id.required' => 'Pilih dulu hewan kurban yang dibagikan (kurban_id).',
            'kurban_id.exists'   => 'Data kurban yang dipilih tidak ditemukan.',
        ]);

        $kurban = Kurban::find($validated['kurban_id']);

        if ((float) ($kurban->berat_bersih ?? 0) <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Berat bersih daging kurban "' . $kurban->tracking_code . '" belum diisi. Isi dulu berat bersih sebelum menerbitkan kupon.',
            ], 422);
        }

        try {
            $hasil = $this->distribusiService->distributeCoupons($validated);
        } catch (Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menerbitkan kupon kurban: ' . $e->getMessage(),
            ], 500);
        }

        if (($hasil['status'] ?? null) !== 'success') {
            return response()->json([
                'status'  => 'error',
                'message' => $hasil['message'] ?? 'Gagal menerbitkan kupon kurban.',
            ], 422);
        }

        return response()->json([
            'status'  => 'success',
            'message' => $hasil['message'],
            'data'    => [
                'kurban'                  => $kurban->only(['id', 'tracking_code', 'jenis_hewan', 'tipe_paket', 'atas_nama']),
                'total_penerima'          => $hasil['total_penerima'] ?? $hasil['total_kupon'],
                'total_mustahik'          => $hasil['total_mustahik'] ?? 0,
                'total_jemaah'            => $hasil['total_jemaah'] ?? 0,
                'jatah_per_penerima_gram' => $hasil['jatah_per_penerima_gram'] ?? null,
                'mode_jatah'              => $hasil['mode_jatah'] ?? 'rata',
                'jatah_per_jiwa_gram'     => $hasil['jatah_per_jiwa_gram'] ?? null,
                'total_kupon'             => $hasil['total_kupon'] ?? 0,
                'expired_at'              => $hasil['expired_at'] ?? null,
                'kupon_list'              => $hasil['kupon_list'] ?? [],
                'whatsapp_broadcast'      => $hasil['whatsapp_broadcast'] ?? [],
            ],
            'wa_reply' => "*Kupon kurban diterbitkan*\n\n"
                . $kurban->tracking_code . " — {$kurban->atas_nama}\n"
                . 'Total penerima: *' . ($hasil['total_penerima'] ?? $hasil['total_kupon']) . "*\n"
                . '  – Mustahik: ' . ($hasil['total_mustahik'] ?? 0) . ' • Jemaah mukim: ' . ($hasil['total_jemaah'] ?? 0) . "\n"
                . 'Jatah/penerima: ' . number_format((float) ($hasil['jatah_per_penerima_gram'] ?? 0), 0, ',', '.') . " gram\n"
                . '⏰ Berlaku sampai: ' . ($hasil['expired_at'] ?? '-') . "\n\n"
                . 'Kode kupon siap dikirim ke masing-masing penerima.',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/scan
     * Validasi kupon (kode) — logika sama dengan validate-coupon.
     */
    public function kurbanScan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required_without:kode|nullable|string|max:60',
            'kode' => 'required_without:code|nullable|string|max:60',
        ], [
            'code.required_without' => 'Kode kupon wajib diisi.',
        ]);

        $kode = trim((string) ($validated['code'] ?? $validated['kode'] ?? ''));
        $hasil = $this->distribusiService->validateCoupon($kode);

        if (($hasil['status'] ?? null) === 'not_found') {
            return response()->json([
                'status'        => 'error',
                'valid'         => false,
                'coupon_status' => 'not_found',
                'message'       => $hasil['message'],
                'wa_reply'      => "*Kupon tidak ditemukan*\n\nKode `{$kode}` tidak terdaftar. Periksa kembali penulisan kodenya.",
            ], 404);
        }

        $valid = (bool) ($hasil['valid'] ?? false);
        $kupon = $hasil['kupon'] ?? null;

        $payload = [
            'status'        => $valid ? 'success' : 'error',
            'valid'         => $valid,
            'coupon_status' => $hasil['status'] ?? null,
            'message'       => $hasil['message'],
            'data'          => $kupon ? [
                'id'         => $kupon->id,
                'code'       => $kupon->code,
                'status'     => $kupon->status,
                'expired_at' => $kupon->expired_at?->toIso8601String(),
                'berat_daging_gram' => (float) ($kupon->berat_daging_gram ?? 0),
                'penerima'   => $hasil['penerima'] ?? $kupon->penerima(),
                'kurban'     => $kupon->kurban ? [
                    'id'            => $kupon->kurban->id,
                    'tracking_code' => $kupon->kurban->tracking_code,
                    'jenis_hewan'   => $kupon->kurban->jenis_hewan,
                ] : null,
            ] : null,
        ];

        if ($valid) {
            $nama = $payload['data']['penerima']['nama'] ?? '-';
            $label = $payload['data']['penerima']['label'] ?? 'Penerima';

            $payload['wa_reply'] = "*Kupon VALID*\n\n"
                . "{$nama} ({$label})\n"
                . $kupon->code . "\n"
                . 'Jatah: ' . number_format((float) ($kupon->berat_daging_gram ?? 0), 0, ',', '.') . " gram\n\n"
                . 'Silakan serahkan jatah daging kurban.';
        } else {
            $payload['wa_reply'] = '*Kupon tidak bisa dipakai*' . "\n\n" . $hasil['message'];
        }

        return response()->json($payload, $valid ? 200 : 422);
    }

    /**
     * POST /api/v1/masjid/admin/kurban/redeem
     * Tukar kupon (berat opsional → memperbarui jatah kupon sebelum ditukar).
     */
    public function kurbanRedeem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'              => 'required_without:kode|nullable|string|max:60',
            'kode'              => 'required_without:code|nullable|string|max:60',
            'berat_daging_gram' => 'nullable|numeric|min:0',
            'berat'             => 'nullable|numeric|min:0',
        ], [
            'code.required_without' => 'Kode kupon wajib diisi.',
        ]);

        $kode = trim((string) ($validated['code'] ?? $validated['kode'] ?? ''));
        $berat = $validated['berat_daging_gram'] ?? $validated['berat'] ?? null;

        // Berat opsional: perbarui jatah kupon ini sebelum penukaran dicatat.
        if ($berat !== null) {
            $kupon = KurbanKupon::where('code', $kode)->first();

            if (! $kupon) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Kode kupon kurban tidak ditemukan dalam sistem.',
                ], 404);
            }

            $kupon->berat_daging_gram = (float) $berat;
            $kupon->save();
        }

        $hasil = $this->distribusiService->redeemCoupon($kode);

        if (($hasil['status'] ?? null) === 'not_found') {
            return response()->json([
                'status'   => 'error',
                'message'  => $hasil['message'],
                'wa_reply' => "*Kupon tidak ditemukan*\n\nKode `{$kode}` tidak terdaftar.",
            ], 404);
        }

        if (empty($hasil['valid'])) {
            return response()->json([
                'status'   => 'error',
                'message'  => $hasil['message'],
                'wa_reply' => '*Penukaran kupon gagal*' . "\n\n" . $hasil['message'],
            ], 422);
        }

        $penerima = $hasil['penerima'] ?? null;
        $kupon = $hasil['kupon'] ?? null;

        return response()->json([
            'status'  => 'success',
            'message' => $hasil['message'],
            'data'    => [
                'id'                => $kupon?->id,
                'code'              => $kupon?->code,
                'status'            => $kupon?->status,
                'berat_daging_gram' => (float) ($kupon->berat_daging_gram ?? 0),
                'penerima'          => $penerima,
            ],
            'wa_reply' => "*Kupon ditukar*\n\n"
                . ($penerima['nama'] ?? '-') . ' (' . ($penerima['label'] ?? 'Penerima') . ")\n"
                . ($kupon?->code ?? $kode) . "\n"
                . 'Jatah tercatat: ' . number_format((float) ($kupon->berat_daging_gram ?? 0), 0, ',', '.') . " gram\n\n"
                . 'Distribusi daging berhasil dicatat. Jazakumullah khairan.',
        ]);
    }

    // =====================================================================
    // KURBAN — MARBOT (super admin atau marbot) — cermin /ui/kurban/manajemen
    // =====================================================================

    /**
     * GET /api/v1/masjid/kurban/daftar-tunai
     * Kurban pembayaran TUNAI yang belum lunas (daftar tugas verifikasi marbot).
     */
    public function kurbanDaftarTunai(Request $request): JsonResponse
    {
        $query = Kurban::query()
            ->whereIn('payment_method', ['cash', 'tunai'])
            ->where(function ($sub) {
                $sub->whereNull('status_pembayaran')
                    ->orWhere('status_pembayaran', '!=', 'lunas');
            });

        if ($request->filled('q')) {
            $cari = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('atas_nama', 'like', '%' . $cari . '%')
                    ->orWhere('tracking_code', 'like', '%' . $cari . '%')
                    ->orWhere('nomor_whatsapp', 'like', '%' . $cari . '%');
            });
        }

        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $daftar = $query->orderBy('id')->limit($limit)->get();

        $totalNominal = (float) $daftar->sum('nominal');

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar kurban tunai yang belum lunas berhasil diambil.',
            'data'    => [
                'total'         => $daftar->count(),
                'total_nominal' => $totalNominal,
                'daftar'        => $daftar->map(fn (Kurban $k) => $this->ringkasKurban($k))->values(),
            ],
            'wa_reply' => "*Kurban tunai belum lunas*\n\n"
                . "Jumlah: *{$daftar->count()}* pendaftar\n"
                . 'Total tagihan: *Rp ' . number_format($totalNominal, 0, ',', '.') . '*'
                . ($daftar->isNotEmpty() ? "\n\nDaftar:\n" . $daftar->take(10)->map(fn (Kurban $k, $i) => ($i + 1) . ". {$k->atas_nama} ({$k->tracking_code})")->implode("\n") : ''),
        ]);
    }

    /**
     * POST /api/v1/masjid/kurban/{id}/verifikasi-tunai
     * Marbot menandai lunas HANYA bila payment_method tunai (bukan transfer) → 403.
     */
    public function kurbanVerifikasiTunai(Request $request, $id): JsonResponse
    {
        $kurban = Kurban::find($id);

        if (! $kurban) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kurban #{$id} tidak ditemukan.",
            ], 404);
        }

        // Pengaman inti batch ini: marbot DILARANG memverifikasi pembayaran non-tunai.
        if (! $this->bermetodeTunai($kurban)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pembayaran kurban ini bukan TUNAI (transfer). Verifikasi bukti transfer hanya boleh dilakukan Super Admin dari panel.',
            ], 403);
        }

        $kurban->status_pembayaran = 'lunas';
        $kurban->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Pembayaran tunai kurban ditandai LUNAS.',
            'data'     => $this->ringkasKurban($kurban->fresh()),
            'wa_reply' => "*Pembayaran tunai diterima*\n\n"
                . "{$kurban->atas_nama}\n"
                . "{$kurban->tracking_code}\n"
                . 'Rp ' . number_format((float) $kurban->nominal, 0, ',', '.') . "\n\n"
                . 'Pembayaran LUNAS — kupon/QR pengambilan daging bisa dicetak untuk pekurban ini.',
        ]);
    }

    // =====================================================================
    // REMINDER (cermin JadwalReminderController)
    // =====================================================================

    /** GET /api/v1/masjid/admin/reminder */
    public function reminderIndex(): JsonResponse
    {
        // Cermin halaman web: tabel kosong → isi contoh default dulu.
        $this->seedDefaultReminder();

        $reminders = JadwalReminder::orderBy('id')->get();
        $aktif = $reminders->where('status_aktif', true)->count();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar jadwal reminder berhasil diambil.',
            'data'    => [
                'total'  => $reminders->count(),
                'aktif'  => $aktif,
                'daftar' => $reminders->map(fn (JadwalReminder $r) => $this->ringkasReminder($r))->values(),
                'grup_reminder' => $this->daftarGrupReminder(),
            ],
            'wa_reply' => "*Jadwal Reminder*\n\n"
                . "Total: *{$reminders->count()}* jadwal (aktif: {$aktif})\n"
                . ($reminders->isNotEmpty()
                    ? "\n" . $reminders->take(8)->map(fn (JadwalReminder $r, $i) => ($i + 1) . '. ' . $r->jenis
                        . ' — ' . ($r->waktu_kirim ? Carbon::parse($r->waktu_kirim)->translatedFormat('d M Y H:i') : '-')
                        . ' (' . ($r->status_aktif ? 'aktif' : 'nonaktif') . ')')->implode("\n")
                    : 'Belum ada jadwal reminder.'),
        ]);
    }

    /** POST /api/v1/masjid/admin/reminder */
    public function reminderStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis'        => 'required|string|max:255',
            'waktu_kirim'  => 'required|date',
            'status_aktif' => 'nullable|boolean',
            'isi_pesan'    => 'required|string',
        ], [
            'jenis.required'      => 'Jenis reminder wajib diisi.',
            'waktu_kirim.required' => 'Waktu kirim wajib diisi.',
            'waktu_kirim.date'    => 'Waktu kirim harus berupa tanggal/jam yang valid.',
            'isi_pesan.required'  => 'Isi pesan reminder wajib diisi.',
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif', true);

        $reminder = JadwalReminder::create($validated);

        // Cermin web: reminder aktif → antrekan pesan ke grup reminder terdaftar.
        $target = $this->antrekanKeGrupReminder($reminder, 'reminder');

        return response()->json([
            'status'   => 'success',
            'message'  => 'Jadwal reminder berhasil ditambahkan.',
            'data'     => $this->ringkasReminder($reminder) + ['target_antrean' => $target],
            'wa_reply' => "*Reminder tersimpan*\n\n"
                . "{$reminder->jenis}\n"
                . Carbon::parse($reminder->waktu_kirim)->translatedFormat('d F Y H:i') . " WIB\n"
                . 'Status: ' . ($reminder->status_aktif ? 'Aktif' : 'Nonaktif') . "\n"
                . 'Antrean grup: ' . ($target > 0 ? "{$target} grup" : 'belum ada grup terdaftar'),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/reminder/{id} */
    public function reminderUpdate(Request $request, $id): JsonResponse
    {
        $reminder = JadwalReminder::find($id);

        if (! $reminder) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jadwal reminder #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'jenis'        => 'required|string|max:255',
            'waktu_kirim'  => 'required|date',
            'status_aktif' => 'nullable|boolean',
            'isi_pesan'    => 'required|string',
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif', false);

        $reminder->update($validated);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Jadwal reminder berhasil diperbarui.',
            'data'     => $this->ringkasReminder($reminder->fresh()),
            'wa_reply' => "*Reminder diperbarui*\n\n"
                . "{$reminder->jenis}\n"
                . Carbon::parse($reminder->waktu_kirim)->translatedFormat('d F Y H:i') . " WIB\n"
                . 'Status: ' . ($reminder->status_aktif ? 'Aktif' : 'Nonaktif'),
        ]);
    }

    /** POST /api/v1/masjid/admin/reminder/{id}/toggle */
    public function reminderToggle($id): JsonResponse
    {
        $reminder = JadwalReminder::find($id);

        if (! $reminder) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jadwal reminder #{$id} tidak ditemukan.",
            ], 404);
        }

        $reminder->status_aktif = ! $reminder->status_aktif;
        $reminder->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Status reminder diubah menjadi ' . ($reminder->status_aktif ? 'Aktif' : 'Nonaktif') . '.',
            'data'     => $this->ringkasReminder($reminder),
            'wa_reply' => ($reminder->status_aktif ? '' : '') . " *Reminder {$reminder->jenis}* kini "
                . ($reminder->status_aktif ? 'AKTIF' : 'NONAKTIF') . '.',
        ]);
    }

    /** DELETE /api/v1/masjid/admin/reminder/{id} */
    public function reminderDestroy($id): JsonResponse
    {
        $reminder = JadwalReminder::find($id);

        if (! $reminder) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jadwal reminder #{$id} tidak ditemukan.",
            ], 404);
        }

        $jenis = $reminder->jenis;
        $reminder->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Jadwal reminder berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'jenis' => $jenis],
            'wa_reply' => "*Reminder dihapus*\n\n{$jenis}",
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/reminder/{id}/kirim-test
     * Uji kirim HANYA ke nomor pengirim sendiri (tidak menyentuh grup/jemaah).
     */
    public function reminderKirimTest(Request $request, $id): JsonResponse
    {
        $reminder = JadwalReminder::find($id);

        if (! $reminder) {
            return response()->json([
                'status'  => 'error',
                'message' => "Jadwal reminder #{$id} tidak ditemukan.",
            ], 404);
        }

        $kontak = $this->callerKontak($request);

        if ($kontak === '') {
            // Tanpa identitas pengirim yang jelas → jangan kirim ke siapa pun.
            return response()->json([
                'status'   => 'success',
                'message'  => 'Uji kirim butuh nomor pengirim yang terdaftar; silakan lakukan dari panel admin.',
                'data'     => ['terkirim' => false, 'alasan' => 'nomor_pengirim_tidak_dikenal'],
                'wa_reply' => "ℹ*Uji kirim tidak dijalankan*\n\nNomor pengirim tidak dikenali, jadi pesan uji tidak dikirim ke grup mana pun. Silakan lakukan uji kirim dari panel admin.",
            ]);
        }

        $log = BroadcastLog::create([
            'jadwal_reminder_id' => $reminder->id,
            'nomor_tujuan'       => $kontak,
            'pesan'              => '[UJI] ' . (string) $reminder->isi_pesan,
            'status'             => 'queued',
            'sumber'             => 'reminder_test',
            'tipe_target'        => 'pribadi',
        ]);

        $terkirim = false;

        try {
            KirimBroadcastWhatsapp::dispatch($log->id);
            $terkirim = true;
        } catch (Throwable $e) {
            // Antrean gagal dibuat → jangan gagalkan seluruh request.
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Pesan uji reminder diantrekan ke nomor pengirim.',
            'data'     => [
                'terkirim'      => $terkirim,
                'nomor_tujuan'  => $kontak,
                'log_id'        => $log->id,
                'status_log'    => $log->fresh()->status ?? 'queued',
            ],
            'wa_reply' => "*Uji kirim reminder*\n\n"
                . "{$reminder->jenis}\n"
                . "Tujuan: nomor pengirim sendiri\n\n"
                . ($terkirim
                    ? 'Pesan uji sedang dikirim. Cara ini TIDAK mengirim ke grup pengingat.'
                    : 'Antrean pesan uji gagal dibuat — silakan uji kirim dari panel admin.'),
        ]);
    }

    // =====================================================================
    // BROADCAST (cermin AdminBroadcastController)
    // =====================================================================

    /**
     * POST /api/v1/masjid/admin/broadcast/preview
     * Pratinjau penerima (dari bridge) + ringkasan isi pesan.
     */
    public function broadcastPreview(Request $request, WhatsAppBridgeService $bridge): JsonResponse
    {
        $validated = $request->validate([
            'grup_jid' => 'nullable|string|max:60',
            'pesan'    => 'nullable|string|max:4000',
        ]);

        $grupReminder = $this->daftarGrupReminder();
        $jid = $validated['grup_jid'] ?? '';

        // Tanpa grup → kembalikan daftar grup tujuan terdaftar supaya bot bisa
        // menawarkan pilihan (tidak perlu menebak).
        if (trim((string) $jid) === '') {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pilih salah satu grup tujuan untuk melihat daftar penerima.',
                'data'    => [
                    'grup_jid'      => null,
                    'nama_grup'     => null,
                    'total_penerima' => 0,
                    'peserta'       => [],
                    'pesan'         => (string) ($validated['pesan'] ?? ''),
                    'bridge_tersedia' => null,
                    'grup_reminder' => $grupReminder,
                ],
                'wa_reply' => "*Pratinjau broadcast*\n\nPilih grup tujuan lebih dulu.\n"
                    . (empty($grupReminder) ? 'Belum ada grup terdaftar — atur lewat menu pengaturan broadcast.' : "Grup terdaftar:\n• " . implode("\n• ", $grupReminder)),
            ]);
        }

        $grupJid = $this->normalizeGroupJid($jid);

        try {
            $grup = $bridge->fetchGroup($grupJid);
        } catch (Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Bridge tidak terjangkau atau grup tidak ditemukan. Pastikan ID grup benar & gateway WhatsApp hidup.',
                'data'    => ['grup_jid' => $grupJid, 'grup_reminder' => $grupReminder],
                'wa_reply' => '*Grup tidak bisa dijangkau*\n\nCek ID grup dan pastikan gateway WhatsApp hidup, lalu coba lagi.',
            ], 422);
        }

        $jumlah = count($grup['participants']);
        $pesan = (string) ($validated['pesan'] ?? '');
        $token = null;

        // Token konfirmasi HANYA diterbitkan kalau pesan sudah diisi di preview ini --
        // broadcastKirim nanti WAJIB menyertakan token yang sama & pesan identik,
        // supaya 'kirim' tidak pernah bisa dieksekusi tanpa ada pratinjau nyata
        // sebelumnya untuk isi pesan yang persis sama (lihat callerKontak() dan
        // broadcastConfirmCacheKey() di bawah).
        if (trim($pesan) !== '') {
            $kontak = $this->callerKontak($request);
            $token = Str::upper(Str::random(6));

            Cache::put(
                $this->broadcastConfirmCacheKey($kontak, $grupJid),
                ['token' => $token, 'pesan_hash' => sha1($pesan)],
                now()->addMinutes(10),
            );
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pratinjau broadcast berhasil diambil.',
            'data'    => [
                'grup_jid'          => $grupJid,
                'nama_grup'         => $grup['name'] ?? null,
                'total_penerima'    => $jumlah + 1,
                'jumlah_anggota'    => $jumlah,
                'peserta'           => array_slice($grup['participants'], 0, 10),
                'pesan'             => $pesan,
                'bridge_tersedia'   => true,
                'grup_reminder'     => $grupReminder,
                'konfirmasi_token'  => $token,
                'konfirmasi_berlaku_menit' => $token ? 10 : null,
            ],
            'wa_reply' => "*Pratinjau broadcast*\n\n"
                . 'Grup: *' . ($grup['name'] ?? '-') . "*\n"
                . "Anggota: *{$jumlah}* (+1 pesan ke grup)\n\n"
                . ($token
                    ? "Kalau sudah sesuai, konfirmasi dulu ke pengirim sebelum kirim (token berlaku 10 menit)."
                    : 'Isi pesan broadcast-nya dulu untuk lanjut ke konfirmasi kirim.'),
        ]);
    }

    /** Kunci cache token konfirmasi broadcast, khusus per-pengirim + per-grup tujuan. */
    protected function broadcastConfirmCacheKey(string $kontak, string $grupJid): string
    {
        return "broadcast_confirm:{$kontak}:{$grupJid}";
    }

    /**
     * POST /api/v1/masjid/admin/broadcast/kirim
     * Kirim ke grup +/atau anggotanya. Setiap penerima jadi 1 baris
     * `broadcast_log` berstatus `queued` lalu diantrekan (hormati jeda anti-ban).
     */
    public function broadcastKirim(Request $request, WhatsAppBridgeService $bridge): JsonResponse
    {
        $validated = $request->validate([
            'grup_jid'         => 'required|string|max:60',
            'pesan'            => 'required|string|min:3|max:4000',
            'token'            => 'required|string|max:20',
            'sertakan_grup'    => 'nullable|boolean',
            'sertakan_anggota' => 'nullable|boolean',
        ], [
            'grup_jid.required' => 'ID grup tujuan wajib diisi.',
            'pesan.required'    => 'Isi pesan broadcast wajib diisi.',
            'pesan.min'         => 'Isi pesan terlalu pendek.',
            'token.required'    => 'Token konfirmasi wajib diisi — lakukan pratinjau (preview) dulu untuk dapatkan token.',
        ]);

        $grupJid = $this->normalizeGroupJid($validated['grup_jid']);
        $pesan = trim((string) $validated['pesan']);
        $keGrup = $request->boolean('sertakan_grup', true);
        $keAnggota = $request->boolean('sertakan_anggota', true);
        $kontak = $this->callerKontak($request);

        // Wajib konfirmasi dulu via broadcastPreview dengan pesan PERSIS SAMA --
        // mencegah kirim langsung tanpa pratinjau nyata (lihat broadcastPreview()).
        $cacheKey = $this->broadcastConfirmCacheKey($kontak, $grupJid);
        $confirm = Cache::get($cacheKey);

        if (
            ! is_array($confirm)
            || ! hash_equals((string) ($confirm['token'] ?? ''), Str::upper(trim($validated['token'])))
            || ! hash_equals((string) ($confirm['pesan_hash'] ?? ''), sha1($pesan))
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Token konfirmasi tidak valid, kedaluwarsa (lebih dari 10 menit), atau isi pesan sudah berubah sejak pratinjau terakhir. Lakukan pratinjau (preview) lagi dengan pesan yang sama persis, lalu kirim ulang dengan token barunya.',
            ], 422);
        }

        // Sekali pakai — token tidak bisa dipakai dua kali untuk broadcast ganda.
        Cache::forget($cacheKey);

        if (! $keGrup && ! $keAnggota) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pilih minimal satu sasaran: grup dan/atau anggota.',
            ], 422);
        }

        try {
            $grup = $bridge->fetchGroup($grupJid);
        } catch (Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Grup tidak bisa dijangkau dari bridge. Cek ID grup & pastikan gateway WhatsApp hidup.',
            ], 422);
        }

        $targets = [];

        if ($keGrup) {
            $targets[] = ['chat' => $grupJid, 'tipe' => 'grup'];
        }

        if ($keAnggota) {
            foreach ($grup['participants'] as $lid) {
                $targets[] = ['chat' => (string) $lid, 'tipe' => 'pribadi'];
            }
        }

        if ($targets === []) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Grup tidak memiliki anggota yang bisa dikirimi pesan.',
            ], 422);
        }

        $jeda = max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9));
        $logIds = [];

        DB::beginTransaction();

        try {
            foreach ($targets as $t) {
                $log = BroadcastLog::create([
                    'nomor_tujuan' => $t['chat'],
                    'pesan'        => $pesan,
                    'status'       => 'queued',
                    'attempts'     => 0,
                    'sumber'       => 'mcp_broadcast',
                    'tipe_target'  => $t['tipe'],
                    'grup_jid'     => $grupJid,
                ]);

                $logIds[] = $log->id;
            }

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyiapkan antrean broadcast: ' . substr($e->getMessage(), 0, 200),
            ], 500);
        }

        $masukAntrean = 0;

        foreach ($logIds as $i => $logId) {
            try {
                KirimBroadcastWhatsapp::dispatch($logId)
                    ->onQueue('whatsapp')
                    ->delay(now()->addSeconds($i * max(1, $jeda)));

                $masukAntrean++;
            } catch (Throwable $e) {
                // Baris tetap 'queued' → bisa diproses ulang lewat command antrean.
            }
        }

        $total = count($logIds);

        return response()->json([
            'status'  => 'success',
            'message' => "Broadcast diantrekan: {$masukAntrean}/{$total} pesan.",
            'data'    => [
                'grup_jid'       => $grupJid,
                'nama_grup'      => $grup['name'] ?? null,
                'total_penerima' => $total,
                'masuk_antrean'  => $masukAntrean,
                'jeda_detik'     => $jeda,
                'log_ids'        => $logIds,
            ],
            'wa_reply' => "*Broadcast diantrekan*\n\n"
                . 'Grup: *' . ($grup['name'] ?? '-') . "*\n"
                . "Penerima: *{$total}* (grup: " . ($keGrup ? 'ya' : 'tidak') . ', anggota: ' . ($keAnggota ? 'ya' : 'tidak') . ")\n"
                . "⏳ Masuk antrean: {$masukAntrean}\n"
                . ($jeda > 0 ? "Dikirim berjeda ±{$jeda} detik (anti-ban).\n" : '')
                . "\n{$pesan}",
        ], 201);
    }

    /** GET /api/v1/masjid/admin/broadcast/pengaturan */
    public function broadcastPengaturanIndex(): JsonResponse
    {
        $grupReminder = $this->daftarGrupReminder();

        $statistik = [
            'total'  => BroadcastLog::count(),
            'sent'   => BroadcastLog::where('status', 'sent')->count(),
            'failed' => BroadcastLog::where('status', 'failed')->count(),
            'antre'  => BroadcastLog::where('status', 'queued')->count(),
        ];

        $logTerakhir = BroadcastLog::orderByDesc('id')->limit(10)->get()->map(fn (BroadcastLog $l) => [
            'id'           => $l->id,
            'nomor_tujuan' => $l->nomor_tujuan,
            'status'       => $l->status,
            'sumber'       => $l->sumber,
            'tipe_target'  => $l->tipe_target,
            'dikirim_pada' => $l->dikirim_pada?->toIso8601String(),
        ])->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan broadcast berhasil diambil.',
            'data'    => [
                'grup_reminder'      => $grupReminder,
                'broadcast_otomatis' => (bool) config('masjid.whatsapp.broadcast_otomatis', true),
                'jeda_detik'         => max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9)),
                'statistik'          => $statistik,
                'log_terakhir'       => $logTerakhir,
            ],
            'wa_reply' => "*Pengaturan Broadcast*\n\n"
                . 'Grup tujuan: *' . count($grupReminder) . "*\n"
                . (empty($grupReminder) ? "  (belum ada grup terdaftar)\n" : '  • ' . implode("\n  • ", array_slice($grupReminder, 0, 8)) . "\n")
                . "Riwayat: {$statistik['total']} total • {$statistik['sent']} terkirim • {$statistik['failed']} gagal • {$statistik['antre']} antre\n"
                . 'Jeda anti-ban: ' . max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9)) . ' detik',
        ]);
    }

    /** POST /api/v1/masjid/admin/broadcast/pengaturan */
    public function broadcastPengaturanSimpan(Request $request, IntegrationConfigService $cfg): JsonResponse
    {
        $validated = $request->validate([
            'grup_reminder'   => 'nullable',
            'grup_reminder.*' => 'string|max:60',
        ]);

        $mentah = $request->input('grup_reminder', []);

        if (is_string($mentah)) {
            $mentah = preg_split('/[\r\n,]+/', $mentah) ?: [];
        }

        $jids = array_values(array_filter(array_map(
            fn ($baris) => $this->normalizeGroupJid((string) $baris),
            is_array($mentah) ? $mentah : []
        )));

        $cfg->set(IntegrationConfigService::KEY_WA_GRUP_REMINDER, $jids, false, 'Grup penerima reminder WhatsApp otomatis');

        return response()->json([
            'status'   => 'success',
            'message'  => count($jids) . ' grup broadcast tersimpan.',
            'data'     => ['grup_reminder' => $jids, 'total' => count($jids)],
            'wa_reply' => "*Grup broadcast diperbarui*\n\n"
                . 'Total grup: *' . count($jids) . "*\n"
                . (empty($jids) ? 'Daftar grup dikosongkan.' : '• ' . implode("\n• ", $jids)),
        ]);
    }

    // =====================================================================
    // DOKUMENTASI AGENDA (cermin EventDetailController + EventController)
    // =====================================================================

    /**
     * POST /api/v1/masjid/admin/agenda/{id}/dokumentasi
     * Multipart, 1..n foto pada field `foto[]` (alias `dokumentasi[]`).
     * Foto pertama otomatis jadi sampul bila agenda belum punya sampul.
     */
    public function agendaDokumentasiUnggah(Request $request, $id): JsonResponse
    {
        $event = Event::find($id);

        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => "Agenda #{$id} tidak ditemukan.",
            ], 404);
        }

        $request->validate([
            'foto'              => 'nullable|array',
            'foto.*'            => 'image|mimes:jpeg,jpg,png,webp,heic,heif|max:6144',
            'dokumentasi'       => 'nullable|array',
            'dokumentasi.*'     => 'image|mimes:jpeg,jpg,png,webp,heic,heif|max:6144',
        ], [
            'foto.*.image'         => 'Berkas dokumentasi harus berupa gambar.',
            'foto.*.max'           => 'Ukuran tiap foto maksimal 6 MB.',
            'dokumentasi.*.image'  => 'Berkas dokumentasi harus berupa gambar.',
            'dokumentasi.*.max'    => 'Ukuran tiap foto maksimal 6 MB.',
        ]);

        $berkasList = $request->file('foto') ?: $request->file('dokumentasi') ?: [];

        if (empty($berkasList)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada foto yang diterima. Kirim minimal satu foto pada field foto[].',
            ], 422);
        }

        $galeri = collect($event->galeri ?? []);
        $jumlah = 0;

        foreach ($berkasList as $berkas) {
            if (! $berkas || ! $berkas->isValid()) {
                continue;
            }

            $nama = time() . '_' . uniqid() . '.' . strtolower($berkas->getClientOriginalExtension() ?: 'jpg');
            $path = $berkas->storeAs('dokumentasi-kegiatan/' . $event->id, $nama, 'public');
            $galeri->push($path);
            $jumlah++;
        }

        if ($jumlah > 0) {
            $galeri = $galeri->unique()->values();
            $event->galeri = $galeri->all();

            if (! $event->gambar_url) {
                $event->gambar_url = $galeri->first();   // foto pertama jadi sampul
            }

            $event->save();
        }

        return response()->json([
            'status'   => 'success',
            'message'  => "{$jumlah} foto dokumentasi ditambahkan.",
            'data'     => [
                'agenda_id'       => (int) $event->id,
                'nama_agenda'     => $event->nama,
                'jumlah_ditambah' => $jumlah,
                'total_galeri'    => count($event->galeri ?? []),
                'sampul'          => $event->gambar_url,
                'galeri'          => $event->galeri ?? [],
                'url_galeri'      => collect($event->galeri ?? [])->map(fn ($g) => asset('storage/' . $g))->values(),
            ],
            'wa_reply' => "*Dokumentasi agenda tersimpan*\n\n"
                . ($event->nama ?? '-') . "\n"
                . "Foto ditambahkan: *{$jumlah}*\n"
                . 'Total dokumentasi: ' . count($event->galeri ?? []),
        ], 201);
    }

    /**
     * DELETE /api/v1/masjid/admin/agenda/{id}/dokumentasi
     * Hapus satu foto: `foto` = path (alias `berkas`).
     */
    public function agendaDokumentasiHapus(Request $request, $id): JsonResponse
    {
        $event = Event::find($id);

        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => "Agenda #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'foto'   => 'required_without:berkas|nullable|string|max:255',
            'berkas' => 'required_without:foto|nullable|string|max:255',
        ], [
            'foto.required_without' => 'Sebutkan berkas foto yang akan dihapus (foto).',
        ]);

        $berkas = (string) ($validated['foto'] ?? $validated['berkas'] ?? '');
        $galeri = collect($event->galeri ?? []);

        if ($berkas === '' || ! $galeri->contains($berkas)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Foto tersebut tidak ada pada galeri dokumentasi agenda ini.',
                'data'    => ['galeri' => $galeri->values()],
            ], 404);
        }

        Storage::disk('public')->delete($berkas);

        $galeri = $galeri->reject(fn ($g) => $g === $berkas)->values();

        $event->galeri = $galeri->all();

        if ($event->gambar_url === $berkas) {
            $event->gambar_url = $galeri->first();   // sampul pindah ke foto berikutnya
        }

        $event->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Foto dokumentasi dihapus.',
            'data'     => [
                'agenda_id'    => (int) $event->id,
                'nama_agenda'  => $event->nama,
                'total_galeri' => $galeri->count(),
                'sampul'       => $event->gambar_url,
                'galeri'       => $galeri,
            ],
            'wa_reply' => "*Foto dokumentasi dihapus*\n\n"
                . ($event->nama ?? '-') . "\n"
                . 'Sisa dokumentasi: ' . $galeri->count(),
        ]);
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    /** Ringkasan data kurban untuk konsumsi bot. */
    protected function ringkasKurban(Kurban $k): array
    {
        return [
            'id'                  => (int) $k->id,
            'tracking_code'       => $k->tracking_code,
            'atas_nama'           => $k->atas_nama,
            'jenis_hewan'          => $k->jenis_hewan,
            'tipe_paket'          => $k->tipe_paket,
            'nominal'             => (float) $k->nominal,
            'nomor_whatsapp'      => $k->nomor_whatsapp,
            'nomor_kelompok'      => $k->nomor_kelompok,
            'opsi_daging'         => $k->opsi_daging,
            'organ_detail'        => $k->organ_detail,
            'status'              => $k->status,
            'status_pembayaran'   => $k->status_pembayaran,
            'payment_method'      => $k->payment_method,
            'berat_bersih'        => $k->berat_bersih !== null ? (float) $k->berat_bersih : null,
            'hak_persen'          => $k->hak_persen !== null ? (float) $k->hak_persen : null,
            'hak_paha_cap_kg'     => $k->hak_paha_cap_kg !== null ? (float) $k->hak_paha_cap_kg : null,
            'jatah_per_jiwa_gram' => $k->jatah_per_jiwa_gram !== null ? (int) $k->jatah_per_jiwa_gram : null,
            'waktu_pendaftaran'   => $this->waktuIso($k->waktu_pendaftaran),
            'waktu_tiba'          => $this->waktuIso($k->waktu_tiba),
            'waktu_sembelih'      => $this->waktuIso($k->waktu_sembelih),
        ];
    }

    /** Ringkasan jadwal reminder. */
    protected function ringkasReminder(JadwalReminder $r): array
    {
        return [
            'id'           => (int) $r->id,
            'jenis'        => $r->jenis,
            'waktu_kirim'  => $r->waktu_kirim ? Carbon::parse($r->waktu_kirim)->toIso8601String() : null,
            'status_aktif' => (bool) $r->status_aktif,
            'isi_pesan'    => $r->isi_pesan,
        ];
    }

    /** Nilai waktu apa pun → ISO8601 (null bila kosong/tak bisa diparse). */
    protected function waktuIso($nilai): ?string
    {
        if (empty($nilai)) {
            return null;
        }

        try {
            return Carbon::parse($nilai)->toIso8601String();
        } catch (Throwable $e) {
            return null;
        }
    }

    /** True bila pembayaran kurban bertipe TUNAI (cash/tunai). */
    protected function bermetodeTunai(Kurban $kurban): bool
    {
        return in_array(strtolower((string) ($kurban->payment_method ?? '')), ['cash', 'tunai'], true);
    }

    /** Kontak pengirim (X-Caller-Kontak) yang sudah dinormalkan ke format 62… */
    protected function callerKontak(Request $request): string
    {
        $kontak = preg_replace('/\D+/', '', (string) $request->header('X-Caller-Kontak', '')) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        return $kontak;
    }

    /** True bila pengirim terdaftar sebagai super_admin. */
    protected function isSuperAdmin(Request $request): bool
    {
        $kontak = $this->callerKontak($request);

        if ($kontak === '') {
            return false;
        }

        $user = User::where('kontak', $kontak)->first();

        return $user ? $user->hasRole('super_admin') : false;
    }

    /** Normalisasi JID grup (angka/nama tanpa domain → @g.us). */
    protected function normalizeGroupJid(string $raw): string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return '';
        }

        return str_contains($raw, '@') ? $raw : $raw . '@g.us';
    }

    /** Daftar grup tujuan reminder/broadcast dari konfigurasi integrasi. */
    protected function daftarGrupReminder(): array
    {
        try {
            $raw = app(IntegrationConfigService::class)
                ->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);

            $list = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;

            return is_array($list)
                ? array_values(array_filter(array_map('strval', $list)))
                : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Antrekan pesan reminder ke setiap grup tujuan terdaftar (cermin
     * JadwalReminderController@store). Kembalikan jumlah baris antrean.
     */
    protected function antrekanKeGrupReminder(JadwalReminder $reminder, string $sumber): int
    {
        if (! $reminder->status_aktif) {
            return 0;
        }

        $target = 0;

        foreach ($this->daftarGrupReminder() as $grupJid) {
            try {
                $log = BroadcastLog::create([
                    'jadwal_reminder_id' => $reminder->id,
                    'nomor_tujuan'       => $grupJid,
                    'pesan'              => (string) $reminder->isi_pesan,
                    'status'             => 'queued',
                    'sumber'             => $sumber,
                    'tipe_target'        => 'grup',
                    'grup_jid'           => $grupJid,
                ]);

                KirimBroadcastWhatsapp::dispatch($log->id);

                $target++;
            } catch (Throwable $e) {
                // Antrean gagal → jangan gagalkan penyimpanan reminder.
            }
        }

        return $target;
    }

    /**
     * Isi contoh jadwal reminder saat tabel masih kosong.
     * Cermin JadwalReminderController@index (halaman web melakukan hal sama).
     */
    protected function seedDefaultReminder(): void
    {
        if (JadwalReminder::count() > 0) {
            return;
        }

        $defaults = [
            ['jenis' => 'jumatan_h1', 'waktu_kirim' => now()->next('Thursday')->setTime(20, 0), 'status_aktif' => true, 'isi_pesan' => 'Pengingat Sholat Jumat H-1: Besok hari Jumat, mari bersiap melaksanakan Sholat Jumat dan memperbanyak shalawat.'],
            ['jenis' => 'jumatan_pagi', 'waktu_kirim' => now()->next('Friday')->setTime(6, 0), 'status_aktif' => true, 'isi_pesan' => 'Pengingat Jumat Pagi: Jangan lupa baca Surat Al-Kahfi dan perbanyak sedekah Jumat.'],
            ['jenis' => 'zakat_fitrah', 'waktu_kirim' => now()->addDays(5)->setTime(8, 0), 'status_aktif' => true, 'isi_pesan' => 'Pengingat Zakat Fitrah: Mari tunaikan zakat fitrah Anda melalui DKM Masjid.'],
            ['jenis' => 'idul_fitri', 'waktu_kirim' => now()->addDays(10)->setTime(19, 0), 'status_aktif' => true, 'isi_pesan' => 'Selamat Hari Raya Idul Fitri. Taqabbalallahu minna wa minkum.'],
            ['jenis' => 'idul_adha', 'waktu_kirim' => now()->addDays(60)->setTime(19, 0), 'status_aktif' => true, 'isi_pesan' => 'Selamat Hari Raya Idul Adha. Mari persiapkan hewan kurban terbaik kita.'],
            ['jenis' => '1_muharram', 'waktu_kirim' => now()->addDays(90)->setTime(7, 0), 'status_aktif' => true, 'isi_pesan' => 'Selamat Tahun Baru Islam 1 Muharram. Semoga tahun ini membawa kebaikan.'],
            ['jenis' => 'ramadhan_awal', 'waktu_kirim' => now()->addDays(180)->setTime(19, 0), 'status_aktif' => false, 'isi_pesan' => 'Marhaban ya Ramadhan. Marilah kita sambut bulan suci dengan penuh ketakwaan.'],
            ['jenis' => 'ramadhan_akhir', 'waktu_kirim' => now()->addDays(200)->setTime(21, 0), 'status_aktif' => false, 'isi_pesan' => 'Malam Lailatul Qadr: Mari tingkatkan ibadah di 10 malam terakhir Ramadhan.'],
        ];

        foreach ($defaults as $d) {
            JadwalReminder::create($d);
        }
    }
}
