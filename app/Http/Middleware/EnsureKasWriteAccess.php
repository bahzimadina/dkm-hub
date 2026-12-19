<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-WA-01 (Revisi PRD v1.1 — 20.4): Marbot hanya boleh MEMINTA & MENERIMA
 * informasi kas via WhatsApp, TANPA hak input/ubah/hapus transaksi.
 *
 * Dua mode:
 *  - 'kas.write' (default)       : wajib X-Admin-Key. Jika X-Caller-Kontak
 *                                  diberikan dan terdaftar sebagai user
 *                                  non-super_admin (marbot/jemaah) → 403.
 *                                  Dipakai untuk operasi sistem (auto-entry,
 *                                  verify-payment) yang dipicu bot atas nama
 *                                  sistem, bukan atas nama pengguna.
 *  - 'kas.write.admin'           : wajib X-Admin-Key DAN X-Caller-Kontak yang
 *                                  terdaftar sebagai user super_admin.
 *                                  Tanpa header / nomor tak terdaftar / marbot
 *                                  → ditolak (fail-closed). Dipakai untuk
 *                                  SEMUA input/ubah/hapus transaksi kas.
 *
 * Alasan: gateway WhatsApp mengirim ID @lid, bukan nomor HP, jadi bot tidak
 * otomatis tahu nomor pengirim. Backend wajibkan caller super_admin agar
 * permintaan tulis kas yang tidak disertai identitas admin tidak mungkin lolos.
 */
class EnsureKasWriteAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'key'): Response
    {
        // 1) Kunci admin (fail-closed: tanpa kunci / kunci kosong → ditolak)
        // Dicek lewat SecurityTokenService (DB dulu, baru .env sebagai fallback
        // migrasi) -- SAMA seperti VerifyBridgeSecret. Sebelumnya middleware ini
        // membandingkan langsung ke config('services.kas_admin_key') (nilai statis
        // .env), padahal DkmHub::kirim() sudah lama menyuntik nilai dari DB kalau
        // admin pernah regenerate dari UI -- begitu token diregenerasi, setiap
        // panggilan AI/MCP SELALU ditolak 401 di sini walau key yang dikirim benar
        // (bug nyata ditemukan 2026-10-20, FR-WA-01 jadi gagal total utk AI).
        $providedKey = (string) $request->header('X-Admin-Key', '');
        $valid = app(\App\Services\SecurityTokenService::class)
            ->verify(\App\Services\SecurityTokenService::KAS_ADMIN_KEY, $providedKey);

        if (! $valid) {
            Log::warning('[KasWriteAccess] Ditolak: kunci admin tidak valid.', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Operasi tulis kas memerlukan kunci admin (X-Admin-Key).',
            ], 401);
        }

        $kontak = $this->normalizeKontak($request->header('X-Caller-Kontak', ''));
        $user = $kontak !== '' ? User::where('kontak', $kontak)->first() : null;

        // Mode KEYONLY: hanya validasi kunci admin (dipakai endpoint yang
        // mengirim X-Caller-Kontak untuk keperluan lain, mis. request-login
        // yang mencocokkan body vs header di controller). Tanpa cek role caller.
        if ($mode === 'keyonly') {
            return $next($request);
        }

        // Mode ADMIN: caller WAJIB ada dan harus super_admin.
        if ($mode === 'admin') {
            if (! $user) {
                Log::warning('[KasWriteAccess] Ditolak (admin mode): caller tidak teridentifikasi.', [
                    'ip' => $request->ip(),
                    'kontak' => $kontak,
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Header X-Caller-Kontak wajib diisi dengan nomor terdaftar milik Super Admin untuk operasi tulis kas.',
                ], 403);
            }

            if (! $user->hasRole('super_admin')) {
                Log::warning('[KasWriteAccess] Ditolak (admin mode): caller bukan super_admin.', [
                    'user_id' => $user->id,
                    'nama' => $user->nama,
                    'kontak' => $kontak,
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Akun Marbot tidak memiliki hak input/ubah/hapus transaksi kas. Hanya informasi kas yang dapat diakses (FR-WA-01).',
                ], 403);
            }

            return $next($request);
        }

        // Mode TUNAI (FR-WA-05, revisi 2026-09-17) / MARBOT (D4, 2026-10-15):
        // caller boleh super_admin ATAU marbot. TUNAI dipakai endpoint kas
        // TUNAI / infak Jumatan & zakat-infak tatap muka; MARBOT dipakai
        // tambah/ubah data mustahik (konsisten dgn akses web /posko/mustahik,
        // marbot tetap tidak bisa hapus/kirim ulang QR -- itu tetap admin).
        // Batas dompet/data ditegakkan di controller masing-masing.
        if ($mode === 'tunai' || $mode === 'marbot') {
            if (! $user || (! $user->hasRole('super_admin') && ! $user->hasRole('marbot'))) {
                Log::warning('[KasWriteAccess] Ditolak (mode ' . $mode . '): caller bukan super_admin/marbot.', [
                    'kontak' => $kontak,
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Operasi ini hanya untuk pengurus (Admin/Marbot) terdaftar.',
                ], 403);
            }

            return $next($request);
        }

        // Mode KEY: cek peran hanya jika caller disertakan (opsional).
        if ($user && ! $user->hasRole('super_admin')) {
            Log::warning('[KasWriteAccess] Ditolak: akun non-super_admin mencoba menulis kas.', [
                'user_id' => $user->id,
                'nama' => $user->nama,
                'kontak' => $kontak,
                'path' => $request->path(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Akun Marbot tidak memiliki hak input/ubah/hapus transaksi kas. Hanya informasi kas yang dapat diakses (FR-WA-01).',
            ], 403);
        }

        return $next($request);
    }

    /**
     * Normalisasi nomor kontak: buang karakter non-digit, ubah awalan 0 → 62.
     */
    protected function normalizeKontak(string $kontak): string
    {
        $kontak = preg_replace('/\D+/', '', $kontak) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        return $kontak;
    }
}
