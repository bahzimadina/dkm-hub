<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriMustahik;
use App\Models\KasDompet;
use App\Models\TransaksiTransfer;
use App\Models\Zakat;
use App\Services\KasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Batch 3 kontrak MCP Parity (2026-09-23): ZAKAT & KATEGORI MUSTAHIK lewat chat.
 *
 * Latar: fitur zakat di panel admin (`/admin/zakat/*`) dan ranah marbot
 * (`/ui/zakat/*`) belum bisa dijalankan dari chat WhatsApp. Controller ini
 * menyediakan jalur yang SAMA lewat API (klien MCP), dengan batas peran yang
 * sama seperti halaman web sumber:
 *
 *   - Seluruh endpoint dilindungi middleware `kas.write.admin` (X-Admin-Key +
 *     X-Caller-Kontak super_admin terdaftar, fail-closed). Marbot/anon → 401/403.
 *   - Zakat/infak masuk kas HANYA setelah berstatus `terverifikasi` — persis
 *     seperti `AdminZakatController@verifikasiTatapMuka` & `@storeDirect`
 *     (uang tunai masuk dompet TUNAI, baris kas cermin).
 *   - Verifikasi transfer mengikuti `ZakatController@prosesVerifikasi`
 *     (status menyimpan bahasa lama `pending|terverifikasi|ditolak`; kontrak
 *     MCP boleh memakai istilah `valid|ditolak|perlu_tinjauan`).
 *
 * Kosakata `zakat.jenis` = nilai PENDEK ('fitrah' | 'maal' | 'infak') seperti
 * pada panel admin, API marbot, dan SOUL bot.
 */
class McpZakatApiController extends Controller
{
    /**
     * Pemetaan istilah status verifikasi transfer dari kontrak MCP ke
     * kosakata yang tersimpan di sistem (`transaksi_transfer.status_verifikasi`).
     */
    protected const STATUS_VERIFIKASI_MAP = [
        'valid'          => 'terverifikasi',
        'terverifikasi'  => 'terverifikasi',
        'ditolak'        => 'ditolak',
        'perlu_tinjauan' => 'pending',
        'pending'        => 'pending',
    ];

    public function __construct(protected KasService $kasService)
    {
    }

    // =====================================================================
    // 1) DAFTAR ZAKAT
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/zakat
     *
     * Filter: `jenis` (fitrah|maal|infak), `status_verifikasi`
     * (menunggu|terverifikasi|ditolak|no_transfer), `q` (nama/alamat),
     * `tahun` (YYYY), `limit` (1..200, default 50).
     *
     * `data.daftar`  = baris zakat (semua jenis, termasuk infak tatap muka).
     * `data.infak_transfer` = pengajuan INFAK via transfer (tabel transfer) —
     *   dilampirkan bila `jenis` kosong atau `infak`, karena infak transfer
     *   tidak pernah membuat baris di tabel zakat (sama seperti panel admin).
     */
    public function index(Request $request): JsonResponse
    {
        $jenis = null;
        if ($request->filled('jenis')) {
            $jenis = strtolower(trim((string) $request->query('jenis')));
            if (! in_array($jenis, ['fitrah', 'maal', 'infak'], true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Jenis harus salah satu: fitrah, maal, atau infak.',
                ], 422);
            }
        }

        $status = null;
        if ($request->filled('status_verifikasi')) {
            $status = strtolower(trim((string) $request->query('status_verifikasi')));
            if (! in_array($status, ['menunggu', 'terverifikasi', 'ditolak', 'no_transfer'], true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Status verifikasi harus salah satu: menunggu, terverifikasi, ditolak, atau no_transfer.',
                ], 422);
            }
        }

        $tahun = null;
        if ($request->filled('tahun')) {
            $tahun = (int) $request->query('tahun');
            if ($tahun < 2000 || $tahun > 2200) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Tahun tidak valid. Contoh: 2026.',
                ], 422);
            }
        }

        $keyword = trim((string) $request->query('q', ''));
        $limit = max(1, min((int) $request->query('limit', 50), 200));

        $query = Zakat::query()->with('transaksiTransfer');

        if ($jenis !== null) {
            $query->where('jenis', $jenis);
        }

        if ($status !== null) {
            $this->terapkanFilterStatusZakat($query, $status);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_jiwa_keluarga', 'like', '%' . $keyword . '%')
                    ->orWhere('alamat', 'like', '%' . $keyword . '%');
            });
        }

        if ($tahun !== null) {
            // Rentang tanggal (portabel MySQL & SQLite; hindari YEAR()/DATE_FORMAT()).
            $query->where('tanggal', '>=', $tahun . '-01-01')
                ->where('tanggal', '<=', $tahun . '-12-31');
        }

        // Ringkasan dihitung dari SELURUH hasil filter (bukan hanya halaman limit).
        $ringkasanQuery = clone $query;
        $totalBaris = (clone $ringkasanQuery)->count();
        $totalNominal = (float) (clone $ringkasanQuery)->sum('nominal');
        $totalJiwa = (int) (clone $ringkasanQuery)->sum('jumlah_jiwa');

        $daftar = $query->orderByDesc('id')->limit($limit)->get();

        // Infak via transfer tidak ada di tabel zakat → lampirkan terpisah.
        $infakTransfer = collect();
        $totalInfakTransfer = 0;
        $nominalInfakTransfer = 0.0;

        if ($jenis === null || $jenis === 'infak') {
            $qTransfer = TransaksiTransfer::where('jenis_pembayaran', 'infak');

            if ($status !== null && $status !== 'no_transfer') {
                $qTransfer->where('status_verifikasi', $status);
            }

            if ($keyword !== '') {
                $qTransfer->where(function ($q) use ($keyword) {
                    $q->where('nomor_referensi', 'like', '%' . $keyword . '%')
                        ->orWhere('rekening_tujuan', 'like', '%' . $keyword . '%');
                });
            }

            if ($tahun !== null) {
                $qTransfer->where(function ($q) use ($tahun) {
                    $q->whereBetween('created_at', [$tahun . '-01-01 00:00:00', $tahun . '-12-31 23:59:59'])
                        ->orWhereBetween('waktu_transaksi', [$tahun . '-01-01 00:00:00', $tahun . '-12-31 23:59:59']);
                });
            }

            $totalInfakTransfer = (clone $qTransfer)->count();
            $nominalInfakTransfer = (float) (clone $qTransfer)->sum('nominal');
            $infakTransfer = $qTransfer->orderByDesc('id')->limit($limit)->get()
                ->map(fn (TransaksiTransfer $t) => $this->transferRingkas($t))
                ->values();
        }

        $waReply = "*Ringkasan Zakat/Infak*\n\n"
            . $totalBaris . " catatan zakat\n"
            . 'Total: *Rp ' . number_format($totalNominal, 0, ',', '.') . "*\n"
            . $totalJiwa . " jiwa\n";

        if ($jenis === null || $jenis === 'infak') {
            $waReply .= 'Pengajuan infak transfer: ' . $totalInfakTransfer
                . ' (Rp ' . number_format($nominalInfakTransfer, 0, ',', '.') . ")\n";
        }

        $waReply .= "\nDitampilkan: " . $daftar->count() . ' catatan terbaru.';
        if ($jenis !== null) {
            $waReply .= "\nJenis: " . ucfirst($jenis);
        }
        if ($status !== null) {
            $waReply .= "\nStatus: " . $this->labelStatus($status);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'ringkasan' => [
                    'total_baris'              => $totalBaris,
                    'total_nominal'            => $totalNominal,
                    'total_jiwa'               => $totalJiwa,
                    'total_infak_transfer'     => $totalInfakTransfer,
                    'nominal_infak_transfer'   => $nominalInfakTransfer,
                ],
                'total'          => $daftar->count(),
                'daftar'         => $daftar->map(fn (Zakat $z) => $this->zakatRingkas($z))->values(),
                'infak_transfer' => $infakTransfer,
            ],
            'wa_reply' => $waReply,
        ]);
    }

    // =====================================================================
    // 2) INPUT ZAKAT LANGSUNG (DIRECT) OLEH ADMIN
    // =====================================================================

    /**
     * POST /api/v1/masjid/admin/zakat/direct
     *
     * Cermin `AdminZakatController@storeDirect`. Default status `menunggu`
     * (uang belum masuk kas). Bila `status_verifikasi=terverifikasi` dan ada
     * nominal, uang tunai langsung dicatat ke dompet TUNAI.
     *
     * `nilai_beras` dihitung otomatis bila `berat_beras_kg` + `harga_beras_per_kg` diisi.
     */
    public function storeDirect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis'              => 'required|in:fitrah,maal,infak',
            'nama_jiwa_keluarga' => 'required|string|max:150',
            'alamat'             => 'nullable|string|max:500',
            'nominal'            => 'nullable|numeric|min:0',
            'berat_beras_kg'     => 'nullable|numeric|min:0',
            'harga_beras_per_kg' => 'nullable|numeric|min:0',
            'jumlah_jiwa'        => 'nullable|integer|min:1',
            'tanggal'            => 'nullable|date',
            'keterangan'         => 'nullable|string|max:500',
            'status_verifikasi'  => 'nullable|in:menunggu,terverifikasi',
        ], [
            'jenis.required'             => 'Jenis zakat wajib diisi.',
            'jenis.in'                   => 'Jenis harus salah satu: fitrah, maal, atau infak.',
            'nama_jiwa_keluarga.required' => 'Nama muzakki wajib diisi.',
            'nominal.numeric'            => 'Nominal harus berupa angka (tanpa titik/koma pemisah ribuan).',
            'status_verifikasi.in'       => 'Status verifikasi harus menunggu atau terverifikasi.',
        ]);

        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $status = $validated['status_verifikasi'] ?? 'menunggu';
        $nominal = (float) ($validated['nominal'] ?? 0);
        $beratBeras = (float) ($validated['berat_beras_kg'] ?? 0);
        $hargaBeras = (float) ($validated['harga_beras_per_kg'] ?? 0);
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));
        $userId = $this->callerId($request);

        $zakat = Zakat::create([
            'jenis'              => $validated['jenis'], // nilai pendek: fitrah|maal|infak
            'nama_jiwa_keluarga' => $validated['nama_jiwa_keluarga'],
            'alamat'             => $validated['alamat'] ?? '-',
            'nominal'            => $nominal,
            'berat_beras_kg'     => $beratBeras > 0 ? $beratBeras : null,
            'harga_beras_per_kg' => $hargaBeras > 0 ? $hargaBeras : null,
            'nilai_beras'        => ($hargaBeras > 0 && $beratBeras > 0) ? round($hargaBeras * $beratBeras, 2) : null,
            'jumlah_jiwa'        => $validated['jumlah_jiwa'] ?? null,
            'tanggal'            => $tanggal,
            'transaksi_transfer_id' => null,
            'created_by'         => $userId,
            'status_verifikasi'  => $status,
        ]);

        $dompet = null;

        if ($status === 'terverifikasi' && $nominal > 0) {
            $dompet = KasDompet::dompetTunai();

            $this->kasService->autoEntry(
                $tanggal,
                $nominal,
                'Penerimaan Zakat ' . ucfirst($zakat->jenis) . ' Tunai dari ' . $zakat->nama_jiwa_keluarga
                    . ($keterangan !== '' ? ' — ' . $keterangan : ''),
                'marbot_direct_' . $zakat->id,
                $userId,
                'pemasukan',
                $dompet->id
            );
        }

        $rincian = '' . $zakat->nama_jiwa_keluarga . "\n"
            . ucfirst($zakat->jenis) . "\n"
            . ($nominal > 0 ? 'Rp ' . number_format($nominal, 0, ',', '.') . "\n" : '')
            . ($zakat->berat_beras_kg ? '' . $this->angkaRapi((float) $zakat->berat_beras_kg) . " kg beras\n" : '')
            . ($zakat->nilai_beras ? 'Nilai beras: Rp ' . number_format((float) $zakat->nilai_beras, 0, ',', '.')
                . ' (Rp ' . number_format($hargaBeras, 0, ',', '.') . "/kg)\n" : '')
            . ($zakat->jumlah_jiwa ? '' . $zakat->jumlah_jiwa . " jiwa\n" : '')
            . $this->tanggalIndo($tanggal);

        if ($status === 'terverifikasi') {
            $waReply = "*Zakat/Infak tercatat & masuk kas tunai*\n\n" . $rincian
                . ($dompet ? "\n\nMasuk ke: {$dompet->nama_dompet}"
                    . "\nSaldo kas tunai: *Rp " . number_format((float) $dompet->fresh()->saldo, 0, ',', '.') . '*' : '');
        } else {
            $waReply = "*Zakat/Infak tercatat (menunggu verifikasi)*\n\n" . $rincian
                . "\n\nUang/beras BELUM masuk kas sampai diverifikasi pengurus.";
        }

        return response()->json([
            'status'   => 'success',
            'message'  => $status === 'terverifikasi'
                ? 'Zakat/infak tercatat dan langsung masuk kas dompet tunai.'
                : 'Zakat/infak tercatat dengan status menunggu verifikasi.',
            'data'     => $this->zakatRingkas($zakat->fresh('transaksiTransfer')),
            'wa_reply' => $waReply,
        ], 201);
    }

    // =====================================================================
    // 3) VERIFIKASI / TOLAK ZAKAT TATAP MUKA
    // =====================================================================

    /**
     * POST /api/v1/masjid/admin/zakat/tatap-muka/{id}/verifikasi
     *
     * Cermin `AdminZakatController@verifikasiTatapMuka`. `{id}` = ID catatan
     * zakat (bukan ID pengajuan transfer).
     */
    public function verifikasiTatapMuka(Request $request, $id): JsonResponse
    {
        $zakat = Zakat::find($id);

        if (! $zakat) {
            return response()->json([
                'status'  => 'error',
                'message' => "Catatan zakat dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($zakat->transaksi_transfer_id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Catatan ini berasal dari pengajuan TRANSFER. Verifikasi lewat proses verifikasi transfer (status valid/ditolak/perlu tinjauan).',
                'data'    => ['id' => $zakat->id, 'transaksi_transfer_id' => $zakat->transaksi_transfer_id],
            ], 422);
        }

        if ($zakat->status_verifikasi === 'terverifikasi') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Catatan zakat dari ' . $zakat->nama_jiwa_keluarga . ' sudah diverifikasi sebelumnya.',
            ], 422);
        }

        $nominal = (float) ($zakat->nominal ?? 0);
        $userId = $this->callerId($request);
        $dompet = null;

        DB::transaction(function () use ($zakat, $nominal, $userId, &$dompet) {
            $zakat->status_verifikasi = 'terverifikasi';
            $zakat->save();

            if ($nominal > 0) {
                $dompet = KasDompet::dompetTunai();

                $this->kasService->autoEntry(
                    $zakat->tanggal instanceof \DateTimeInterface
                        ? $zakat->tanggal->format('Y-m-d')
                        : (string) ($zakat->tanggal ?? now()->toDateString()),
                    $nominal,
                    'Penerimaan Zakat/Infak ' . ucfirst((string) $zakat->jenis) . ' Tunai dari ' . $zakat->nama_jiwa_keluarga,
                    'zakat_tatapmuka',
                    $userId,
                    'pemasukan',
                    $dompet->id
                );
            }
        });

        $waReply = "*Zakat/Infak diverifikasi*\n\n"
            . $zakat->nama_jiwa_keluarga . "\n"
            . ucfirst((string) $zakat->jenis) . "\n"
            . ($nominal > 0 ? 'Rp ' . number_format($nominal, 0, ',', '.') . "\n" : '')
            . ($zakat->berat_beras_kg ? '' . $this->angkaRapi((float) $zakat->berat_beras_kg) . " kg beras\n" : '')
            . "\n";

        if ($nominal > 0 && $dompet) {
            $waReply .= 'Uang tunai masuk kas *' . $dompet->nama_dompet . "*\n"
                . 'Saldo kas tunai: *Rp ' . number_format((float) $dompet->fresh()->saldo, 0, ',', '.') . '*';
        } else {
            $waReply .= 'Tidak ada uang tunai pada catatan ini — cukup tercatat (beras/barang) di gudang.';
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Zakat/Infak dari ' . $zakat->nama_jiwa_keluarga . ' berhasil diverifikasi.',
            'data'     => $this->zakatRingkas($zakat->fresh('transaksiTransfer')),
            'wa_reply' => $waReply,
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/zakat/tatap-muka/{id}/tolak
     *
     * Cermin `AdminZakatController@tolakTatapMuka` + catatan alasan.
     * Tabel `zakat` tidak punya kolom catatan (perilaku web lama hanya
     * mengubah status), jadi alasan dikembalikan di `data.alasan`/`wa_reply`
     * supaya bot bisa meneruskan pesannya ke pengurus.
     */
    public function tolakTatapMuka(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'alasan' => 'nullable|string|max:500',
        ]);

        $zakat = Zakat::find($id);

        if (! $zakat) {
            return response()->json([
                'status'  => 'error',
                'message' => "Catatan zakat dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($zakat->transaksi_transfer_id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Catatan ini berasal dari pengajuan TRANSFER. Tolak lewat proses verifikasi transfer (status ditolak + catatan).',
                'data'    => ['id' => $zakat->id, 'transaksi_transfer_id' => $zakat->transaksi_transfer_id],
            ], 422);
        }

        $alasan = trim((string) ($validated['alasan'] ?? ''));

        // Catatan: `zakat` tidak punya kolom catatan, jadi alasan hanya
        // dikembalikan lewat `data.alasan` + `wa_reply` (lihat docblock).
        $zakat->status_verifikasi = 'ditolak';
        $zakat->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Zakat/Infak dari ' . $zakat->nama_jiwa_keluarga . ' ditandai TIDAK TERVERIFIKASI.',
            'data'     => $this->zakatRingkas($zakat->fresh('transaksiTransfer')) + ['alasan' => $alasan ?: null],
            'wa_reply' => "*Zakat/Infak tidak diverifikasi*\n\n"
                . $zakat->nama_jiwa_keluarga . "\n"
                . ucfirst((string) $zakat->jenis) . "\n"
                . 'Rp ' . number_format((float) ($zakat->nominal ?? 0), 0, ',', '.') . "\n"
                . ($alasan !== '' ? "\nAlasan: {$alasan}\n" : '')
                . "\nData ini TIDAK masuk ke kas maupun gudang.",
        ]);
    }

    // =====================================================================
    // 4) ANTREAN VERIFIKASI TRANSFER
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/zakat/antrean-transfer
     *
     * Daftar pengajuan transfer untuk ditinjau amil (baca-saja).
     * Parameter: `status` (default `pending`; boleh `terverifikasi|ditolak|semua`),
     * `jenis` (zakat|infak), `hanya_bukti` (1 = hanya yang sudah ada bukti,
     * seperti halaman Verifikasi panel), `q` (nama muzakki/nomor referensi), `limit`.
     */
    public function antreanTransfer(Request $request): JsonResponse
    {
        $status = strtolower(trim((string) $request->query('status', 'pending')));
        if (! in_array($status, ['pending', 'terverifikasi', 'ditolak', 'semua'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Status harus salah satu: pending, terverifikasi, ditolak, atau semua.',
            ], 422);
        }

        $jenis = null;
        if ($request->filled('jenis')) {
            $jenis = strtolower(trim((string) $request->query('jenis')));
            if (! in_array($jenis, ['zakat', 'infak'], true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Jenis pengajuan harus zakat atau infak.',
                ], 422);
            }
        }

        $keyword = trim((string) $request->query('q', ''));
        $limit = max(1, min((int) $request->query('limit', 50), 200));

        $query = TransaksiTransfer::query()->with('zakat');

        if ($status !== 'semua') {
            $query->where('status_verifikasi', $status);
        }

        if ($jenis !== null) {
            $query->where('jenis_pembayaran', $jenis);
        }

        if ($request->boolean('hanya_bukti')) {
            $query->whereNotNull('bukti_transfer_url');
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_referensi', 'like', '%' . $keyword . '%')
                    ->orWhere('rekening_tujuan', 'like', '%' . $keyword . '%')
                    ->orWhereHas('zakat', function ($q2) use ($keyword) {
                        $q2->where('nama_jiwa_keluarga', 'like', '%' . $keyword . '%')
                            ->orWhere('alamat', 'like', '%' . $keyword . '%');
                    });
            });
        }

        $total = (clone $query)->count();
        $nominalTotal = (float) (clone $query)->sum('nominal');

        $daftar = $query->orderByDesc('id')->limit($limit)->get();

        $waReply = "*Antrean pengajuan transfer*\n\n"
            . $total . " pengajuan\n"
            . 'Total: *Rp ' . number_format($nominalTotal, 0, ',', '.') . "*\n";

        if ($daftar->isEmpty()) {
            $waReply .= "\nTidak ada pengajuan yang cocok.";
        } else {
            $waReply .= "\n" . $daftar->take(5)->map(function (TransaksiTransfer $t) {
                $nama = $t->zakat->nama_jiwa_keluarga ?? 'Donatur Infak';

                return '• ' . $nama . ' — Rp ' . number_format((float) $t->nominal, 0, ',', '.')
                    . ' (kode ' . $t->kode_unik . ')' . ($t->bukti_transfer_url ? ' ada bukti' : ' ⏳ belum ada bukti');
            })->implode("\n");

            if ($daftar->count() > 5) {
                $waReply .= "\n… dan " . ($daftar->count() - 5) . ' pengajuan lain.';
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'ringkasan' => [
                    'total'         => $total,
                    'nominal_total' => $nominalTotal,
                    'status'        => $status,
                ],
                'total'  => $daftar->count(),
                'daftar' => $daftar->map(fn (TransaksiTransfer $t) => $this->transferRingkas($t))->values(),
            ],
            'wa_reply' => $waReply,
        ]);
    }

    // =====================================================================
    // 5) PROSES VERIFIKASI TRANSFER
    // =====================================================================

    /**
     * POST /api/v1/masjid/admin/zakat/verifikasi/{id}
     *
     * Cermin `ZakatController@prosesVerifikasi` (FR-ZKT-04). `{id}` = ID pengajuan
     * transfer (lihat `antrean-transfer`).
     *
     * Body: `status` = valid | ditolak | perlu_tinjauan (alias lama:
     * terverifikasi | pending), `catatan` (wajib saat ditolak/perlu_tinjauan).
     * Saat `valid`, kas tercatat otomatis (`auto_transfer`) — seperti web.
     */
    public function prosesVerifikasi(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'status'  => 'required|in:valid,terverifikasi,ditolak,perlu_tinjauan,pending',
            'catatan' => 'required_if:status,ditolak,perlu_tinjauan|nullable|string|max:1000',
        ], [
            'status.required'     => 'Status verifikasi wajib diisi: valid, ditolak, atau perlu_tinjauan.',
            'status.in'           => 'Status harus salah satu: valid, ditolak, atau perlu_tinjauan.',
            'catatan.required_if' => 'Catatan wajib diisi bila menolak atau menandai perlu tinjauan.',
        ]);

        $transaksi = TransaksiTransfer::with('zakat')->find($id);

        if (! $transaksi) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pengajuan transfer dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $statusBaru = self::STATUS_VERIFIKASI_MAP[$validated['status']] ?? 'pending';
        $catatan = trim((string) ($validated['catatan'] ?? ''));
        $userId = $this->callerId($request);

        // Menyetujui pengajuan tanpa bukti transfer = tidak ada yang diverifikasi.
        if ($statusBaru === 'terverifikasi' && empty($transaksi->bukti_transfer_url)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengajuan #' . $transaksi->id . ' belum memiliki bukti transfer — minta jemaah mengunggah bukti dulu.',
            ], 422);
        }

        if ($transaksi->status_verifikasi === 'terverifikasi' && $statusBaru === 'terverifikasi') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengajuan ' . ($transaksi->nomor_referensi ?: '#' . $transaksi->id) . ' sudah pernah diverifikasi.',
            ], 422);
        }

        $nominal = (float) $transaksi->nominal;

        DB::transaction(function () use ($transaksi, $statusBaru, $catatan, $userId, $nominal) {
            $transaksi->update([
                'status_verifikasi'  => $statusBaru,
                'catatan_verifikasi' => $catatan !== '' ? $catatan : $transaksi->catatan_verifikasi,
                'overridden_by'      => $userId,
                'overridden_at'      => now(),
            ]);

            // Selaraskan status baris zakat terkait agar daftar zakat di chat
            // tidak menampilkan "menunggu" padahal transfernya sudah diputus.
            if ($transaksi->zakat) {
                $transaksi->zakat->update(['status_verifikasi' => $statusBaru]);
            }

            if ($statusBaru === 'terverifikasi') {
                $this->kasService->autoEntry(
                    now()->toDateString(),
                    $nominal,
                    'Penerimaan Transfer ' . ucfirst((string) $transaksi->jenis_pembayaran) . ' (Ref: ' . $transaksi->nomor_referensi . ')',
                    'auto_transfer',
                    $userId
                );
            }
        });

        $transaksi->refresh()->load('zakat');
        $nama = $transaksi->zakat->nama_jiwa_keluarga ?? 'Donatur Infak';

        if ($statusBaru === 'terverifikasi') {
            $waReply = "*Pembayaran transfer diverifikasi*\n\n"
                . $nama . "\n"
                . 'Rp ' . number_format($nominal, 0, ',', '.') . "\n"
                . 'Ref: ' . ($transaksi->nomor_referensi ?: '-') . "\n"
                . ($catatan !== '' ? '' . $catatan . "\n" : '')
                . "\nAlhamdulillah, pembayaran sudah lunas dan tercatat di kas masjid. Jazakumullahu khairan";
        } elseif ($statusBaru === 'ditolak') {
            $waReply = "*Pembayaran transfer tidak terverifikasi*\n\n"
                . $nama . "\n"
                . 'Rp ' . number_format($nominal, 0, ',', '.') . "\n"
                . ($catatan !== '' ? "\nAlasan: {$catatan}\n" : '')
                . "\nMohon cek kembali bukti transfer yang dikirim.";
        } else {
            $waReply = "*Pengajuan transfer perlu ditinjau ulang*\n\n"
                . $nama . "\n"
                . 'Rp ' . number_format($nominal, 0, ',', '.') . "\n"
                . ($catatan !== '' ? "\nCatatan: {$catatan}\n" : '')
                . "\nBelum masuk kas sampai diverifikasi ulang oleh amil.";
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Status pengajuan transfer diperbarui menjadi ' . $this->labelStatus($statusBaru) . '.',
            'data'     => $this->transferRingkas($transaksi),
            'wa_reply' => $waReply,
        ]);
    }

    // =====================================================================
    // 6) KUITANSI PDF
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/zakat/kuitansi/{id}
     *
     * Membuat berkas kuitansi PDF (siap dikirim bot ke jemaah) dan
     * mengembalikan tautannya — pola sama dengan cetak kupon mustahik.
     *
     * `{id}` mengikuti `KuitansiZakatPdfService`: dicoba sebagai ID pengajuan
     * transfer, lalu sebagai ID catatan zakat. Parameter opsional
     * `sumber=transfer|zakat` bila ID-nya ambigu.
     */
    public function kuitansi(Request $request, $id): JsonResponse
    {
        $sumber = strtolower(trim((string) $request->query('sumber', '')));

        if (! in_array($sumber, ['', 'transfer', 'zakat'], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Parameter sumber harus transfer atau zakat.',
            ], 422);
        }

        $transaksi = null;
        $zakat = null;

        if ($sumber === 'zakat') {
            $zakat = Zakat::with('transaksiTransfer')->find($id);
            $transaksi = $zakat?->transaksiTransfer;
        } elseif ($sumber === 'transfer') {
            $transaksi = TransaksiTransfer::with('zakat')->find($id);
            $zakat = $transaksi?->zakat;
        } else {
            $transaksi = TransaksiTransfer::with('zakat')->find($id);

            if ($transaksi) {
                $zakat = $transaksi->zakat;
            } else {
                $zakat = Zakat::with('transaksiTransfer')->find($id);
                $transaksi = $zakat?->transaksiTransfer;
            }
        }

        if (! $transaksi && ! $zakat) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data kuitansi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if (! $transaksi) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kuitansi hanya diterbitkan untuk pembayaran lewat transfer. Catatan tatap muka (tunai/beras) buktinya adalah transaksi kas tunai.',
                'data'    => ['zakat_id' => $zakat->id, 'jenis' => $zakat->jenis],
            ], 422);
        }

        try {
            $pdf = Pdf::loadView('pdf.kuitansi_zakat', [
                'transaksi' => $transaksi,
                'warnaPdf'  => app(\App\Services\DynamicThemeService::class)->warnaUntukPdf(),
                'zakat'     => $zakat ?: (object) [
                    'nama_jiwa_keluarga' => 'Hamba Allah',
                    'alamat'             => '-',
                    'jenis'              => $transaksi->jenis_pembayaran ?? 'zakat',
                    'nominal'            => $transaksi->nominal,
                    'berat_beras_kg'     => null,
                    'tanggal'            => $transaksi->waktu_transaksi ?? now(),
                ],
            ]);

            // SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): sebelumnya
            // disimpan ke public_path('exports/kuitansi/...') -- disajikan
            // statis oleh webserver TANPA auth sama sekali. Token acak di nama
            // berkas membantu, tapi berkas tetap bisa diunduh selamanya oleh
            // siapa pun yang mendapat URL-nya. Sekarang disimpan di
            // storage/app/private (disk `local`, tidak diserve webserver) dan
            // disajikan lewat signed URL berumur pendek (pola sama /login/magic).
            $namaBerkas = 'Kuitansi-'
                . preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($transaksi->nomor_referensi ?: $transaksi->id))
                . '-' . bin2hex(random_bytes(4)) . '.pdf';

            Storage::disk('local')->put('exports/kuitansi/' . $namaBerkas, $pdf->output());
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membuat kuitansi: ' . $e->getMessage(),
            ], 500);
        }

        $basePublik = rtrim((string) (config('masjid.base_url') ?: config('app.url', 'http://localhost')), '/');
        if ($basePublik !== '') {
            $bagian = parse_url($basePublik) ?: [];
            URL::forceRootUrl($basePublik);
            if (! empty($bagian['scheme'])) {
                URL::forceScheme($bagian['scheme']);
            }
        }

        $kuitansiUrl = URL::temporarySignedRoute(
            'kuitansi.export.download',
            now()->addMinutes(30),
            ['file' => $namaBerkas]
        );

        $nama = $zakat->nama_jiwa_keluarga ?? 'Hamba Allah';

        return response()->json([
            'status'      => 'success',
            'message'     => 'Kuitansi siap diunduh & dikirim.',
            'kuitansi_url' => $kuitansiUrl,
            'nama_berkas' => $namaBerkas,
            'data'        => [
                'transaksi_transfer_id' => $transaksi->id,
                'zakat_id'              => $zakat->id ?? null,
                'nama'                  => $nama,
                'jenis'                 => $transaksi->jenis_pembayaran ?? null,
                'nominal'               => (float) $transaksi->nominal,
                'nomor_referensi'       => $transaksi->nomor_referensi,
                'status_verifikasi'     => $transaksi->status_verifikasi,
            ],
            'wa_reply' => "*Kuitansi siap dikirim*\n\n"
                . "{$nama}\n"
                . 'Rp ' . number_format((float) $transaksi->nominal, 0, ',', '.') . "\n"
                . 'Ref: ' . ($transaksi->nomor_referensi ?: '-') . "\n\n"
                . 'Berkas kuitansi (PDF) saya kirim di bawah ini',
        ]);
    }

    /**
     * Unduh berkas kuitansi hasil method kuitansi() di atas.
     *
     * SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): pengganti URL statis
     * public/exports/kuitansi/ yang bisa diunduh siapa pun tanpa auth.
     * Middleware `signed` (lihat routes/web.php) sudah memvalidasi signature +
     * masa berlaku sebelum masuk ke sini -- signature tidak valid/kedaluwarsa
     * ditolak 403 otomatis oleh framework.
     */
    public function downloadKuitansi(Request $request, string $file)
    {
        $path = 'exports/kuitansi/' . $file;

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, 'kuitansi.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    // =====================================================================
    // 7) KATEGORI MUSTAHIK
    // =====================================================================

    /** GET /api/v1/masjid/admin/kategori-mustahik?q=&status= */
    public function kategoriIndex(Request $request): JsonResponse
    {
        $query = KategoriMustahik::query()->withCount('mustahiks');

        if ($request->filled('q')) {
            $keyword = trim((string) $request->query('q'));
            $query->where('nama', 'like', '%' . $keyword . '%');
        }

        if ($request->filled('status')) {
            $status = strtolower(trim((string) $request->query('status')));

            if (! in_array($status, ['aktif', 'nonaktif'], true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Status kategori harus aktif atau nonaktif.',
                ], 422);
            }

            $query->where('status', $status);
        }

        $kategori = $query->orderBy('nama')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'  => $kategori->count(),
                'daftar' => $kategori->map(fn (KategoriMustahik $k) => $this->kategoriRingkas($k))->values(),
                'kategori_default' => \App\Http\Controllers\KategoriMustahikController::DEFAULT_CATEGORIES,
            ],
            'wa_reply' => '*Kategori mustahik* (' . $kategori->count() . ")\n\n"
                . ($kategori->isEmpty()
                    ? 'Belum ada kategori. Tambahkan dari chat, mis. "tambah kategori Yatim".'
                    : $kategori->map(fn (KategoriMustahik $k) => '• ' . $k->nama
                        . ($k->status === 'aktif' ? '' : ' (nonaktif)'))->implode("\n")),
        ]);
    }

    /** POST /api/v1/masjid/admin/kategori-mustahik */
    public function kategoriStore(Request $request): JsonResponse
    {
        $nama = $this->namaKategoriDariRequest($request);

        if ($nama === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama kategori wajib diisi.',
                'data'    => ['kategori_default' => \App\Http\Controllers\KategoriMustahikController::DEFAULT_CATEGORIES],
            ], 422);
        }

        if (mb_strlen($nama) > 100) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama kategori maksimal 100 karakter.',
            ], 422);
        }

        if (KategoriMustahik::where('nama', $nama)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kategori '{$nama}' sudah terdaftar.",
            ], 422);
        }

        $validated = $request->validate([
            'deskripsi' => 'nullable|string|max:500',
            'status'    => 'required|in:aktif,nonaktif',
        ], [
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'status.required' => 'Status kategori wajib diisi (aktif/nonaktif).',
            'status.in'     => 'Status hanya boleh aktif atau nonaktif.',
        ]);

        $kategori = KategoriMustahik::create([
            'nama'      => $nama,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'status'    => $validated['status'],
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => "Kategori Mustahik '{$nama}' berhasil ditambahkan.",
            'data'     => $this->kategoriRingkas($kategori->fresh()->loadCount('mustahiks')),
            'wa_reply' => "*Kategori mustahik ditambahkan*\n\n{$nama} (" . $kategori->status . ')',
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/kategori-mustahik/{id} */
    public function kategoriUpdate(Request $request, $id): JsonResponse
    {
        $kategori = KategoriMustahik::find($id);

        if (! $kategori) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kategori mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $nama = $this->namaKategoriDariRequest($request);
        $nama = $nama !== '' ? $nama : $kategori->nama;

        if (mb_strlen($nama) > 100) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama kategori maksimal 100 karakter.',
            ], 422);
        }

        $duplikat = KategoriMustahik::where('nama', $nama)
            ->where('id', '!=', $kategori->id)
            ->exists();

        if ($duplikat) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kategori '{$nama}' sudah terdaftar.",
            ], 422);
        }

        $validated = $request->validate([
            'deskripsi' => 'nullable|string|max:500',
            'status'    => 'nullable|in:aktif,nonaktif',
        ], [
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'status.in'     => 'Status hanya boleh aktif atau nonaktif.',
        ]);

        $kategori->nama = $nama;

        if (array_key_exists('deskripsi', $validated) && $validated['deskripsi'] !== null) {
            $kategori->deskripsi = $validated['deskripsi'];
        }

        if (! empty($validated['status'])) {
            $kategori->status = $validated['status'];
        }

        $kategori->save();

        return response()->json([
            'status'   => 'success',
            'message'  => "Kategori Mustahik '{$nama}' berhasil diperbarui.",
            'data'     => $this->kategoriRingkas($kategori->fresh()->loadCount('mustahiks')),
            'wa_reply' => "*Kategori mustahik diperbarui*\n\n{$kategori->nama} (" . $kategori->status . ')',
        ]);
    }

    /**
     * DELETE /api/v1/masjid/admin/kategori-mustahik/{id}
     *
     * Pengaman FR-KRB-06 dipertahankan: kategori yang masih dipakai penerima
     * TIDAK boleh dihapus (cermin `KategoriMustahikController@destroy`).
     */
    public function kategoriDestroy($id): JsonResponse
    {
        $kategori = KategoriMustahik::find($id);

        if (! $kategori) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kategori mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $jumlahMustahik = $kategori->mustahiks()->count();

        if ($jumlahMustahik > 0) {
            return response()->json([
                'status'  => 'error',
                'message' => "Kategori '{$kategori->nama}' tidak dapat dihapus karena masih digunakan oleh {$jumlahMustahik} penerima. Pindahkan penerimanya dulu atau nonaktifkan kategori ini.",
                'data'    => ['id' => $kategori->id, 'jumlah_penerima' => $jumlahMustahik],
            ], 422);
        }

        $nama = $kategori->nama;
        $kategori->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Kategori Mustahik berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'nama' => $nama],
            'wa_reply' => "*Kategori mustahik dihapus*\n\n{$nama}",
        ]);
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    /**
     * Filter status verifikasi zakat: baris tanpa pengajuan transfer dinilai
     * dari `zakat.status_verifikasi`; baris transfer dinilai dari status
     * pengajuan transfernya (sama seperti `AdminZakatController@data`).
     */
    protected function terapkanFilterStatusZakat($query, string $status): void
    {
        if ($status === 'no_transfer') {
            $query->whereNull('transaksi_transfer_id');

            return;
        }

        $query->where(function ($q) use ($status) {
            $q->where(function ($q2) use ($status) {
                $q2->whereNull('transaksi_transfer_id')->where('status_verifikasi', $status);
            })->orWhereHas('transaksiTransfer', function ($q3) use ($status) {
                $q3->where('status_verifikasi', $status);
            });
        });
    }

    /** Baris zakat untuk jawaban JSON (tanpa istilah internal mentah). */
    protected function zakatRingkas(Zakat $z): array
    {
        $transfer = $z->transaksiTransfer;

        return [
            'id'                  => $z->id,
            'jenis'               => $z->jenis,
            'nama'                => $z->nama_jiwa_keluarga,
            'alamat'              => $z->alamat,
            'nominal'             => (float) ($z->nominal ?? 0),
            'berat_beras_kg'      => $z->berat_beras_kg !== null ? (float) $z->berat_beras_kg : null,
            'harga_beras_per_kg'  => $z->harga_beras_per_kg !== null ? (float) $z->harga_beras_per_kg : null,
            'nilai_beras'         => $z->nilai_beras !== null ? (float) $z->nilai_beras : null,
            'jumlah_jiwa'         => $z->jumlah_jiwa !== null ? (int) $z->jumlah_jiwa : null,
            'tanggal'             => $this->formatTanggal($z->tanggal),
            // Status yang berlaku: transfer menang bila ada pengajuan.
            'status_verifikasi'   => $transfer->status_verifikasi ?? $z->status_verifikasi,
            'sumber'              => $transfer ? 'transfer' : 'tatap_muka',
            'transaksi_transfer_id' => $z->transaksi_transfer_id ? (int) $z->transaksi_transfer_id : null,
            'nomor_referensi'     => $transfer->nomor_referensi ?? null,
        ];
    }

    /** Pengajuan transfer untuk jawaban JSON. */
    protected function transferRingkas(TransaksiTransfer $t): array
    {
        $zakat = $t->relationLoaded('zakat') ? $t->zakat : $t->zakat()->first();

        return [
            'id'               => $t->id,
            'jenis'            => $t->jenis_pembayaran,                                 // zakat | infak
            'jenis_zakat'      => $zakat->jenis ?? null,                                // fitrah | maal
            'nama'             => $zakat->nama_jiwa_keluarga ?? 'Donatur Infak',
            'alamat'           => $zakat->alamat ?? null,
            'zakat_id'         => $zakat->id ?? null,
            'nominal'          => (float) $t->nominal,
            'kode_unik'        => $t->kode_unik,
            'rekening_tujuan'  => $t->rekening_tujuan,
            'waktu_transaksi'  => $this->formatTanggal($t->waktu_transaksi, 'Y-m-d H:i'),
            'nomor_referensi'  => $t->nomor_referensi,
            'status_verifikasi' => $t->status_verifikasi,
            'catatan_verifikasi' => $t->catatan_verifikasi,
            'bukti_ada'        => ! empty($t->bukti_transfer_url),
            'bukti_url'        => $this->urlBukti($t->bukti_transfer_url),
            'dibuat_pada'      => $this->formatTanggal($t->created_at, 'Y-m-d H:i'),
        ];
    }

    protected function kategoriRingkas(KategoriMustahik $k): array
    {
        return [
            'id'               => $k->id,
            'nama'             => $k->nama,
            'deskripsi'        => $k->deskripsi,
            'status'           => $k->status,
            'jumlah_penerima'  => (int) ($k->mustahiks_count ?? $k->mustahiks()->count()),
        ];
    }

    /**
     * Nama kategori dari beberapa bentuk input yang dipakai panel:
     * `nama`, atau `kategori_pilihan` (+ `kategori_baru` bila bernilai 'custom').
     */
    protected function namaKategoriDariRequest(Request $request): string
    {
        $pilihan = $request->input('kategori_pilihan');
        $nama = $pilihan !== null && $pilihan !== '' ? $pilihan : $request->input('nama');

        if ($nama === 'custom') {
            $nama = $request->input('kategori_baru');
        }

        return trim((string) $nama);
    }

    /** Path bukti transfer → URL lengkap bila tersimpan sebagai berkas lokal. */
    protected function urlBukti(?string $bukti): ?string
    {
        if (empty($bukti)) {
            return null;
        }

        return str_starts_with($bukti, 'http') ? $bukti : url('storage/' . ltrim($bukti, '/'));
    }

    /**
     * ID user super_admin pemanggil (header X-Caller-Kontak sudah diverifikasi
     * middleware). Fallback 1 bila tak terbaca.
     */
    protected function callerId(Request $request): int
    {
        $kontak = preg_replace('/\D+/', '', (string) $request->header('X-Caller-Kontak', '')) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        if ($kontak === '') {
            return (int) (auth()->id() ?? 1);
        }

        return (int) (\App\Models\User::where('kontak', $kontak)->value('id') ?? auth()->id() ?? 1);
    }

    protected function formatTanggal($nilai, string $format = 'Y-m-d'): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if ($nilai instanceof \DateTimeInterface) {
            return $nilai->format($format);
        }

        try {
            return Carbon::parse((string) $nilai)->format($format);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function tanggalIndo($tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        try {
            return Carbon::parse((string) $tanggal)->translatedFormat('l, d F Y');
        } catch (\Throwable $e) {
            return (string) $tanggal;
        }
    }

    /** Buang nol di belakang koma: 2.50 → 2,5 */
    protected function angkaRapi(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    }

    protected function labelStatus(string $status): string
    {
        return match ($status) {
            'menunggu', 'pending'   => 'menunggu',
            'terverifikasi'         => 'terverifikasi',
            'ditolak'               => 'ditolak',
            'no_transfer'           => 'tanpa transfer',
            default                 => $status,
        };
    }
}
