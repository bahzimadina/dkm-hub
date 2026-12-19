<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KasTransaksi;
use App\Models\KurbanKupon;
use App\Models\Kurban;
use App\Models\User;
use App\Services\KasService;
use App\Services\KasExportService;
use App\Services\KurbanSlotService;
use App\Services\KurbanDistribusiService;
use App\Services\LinkAuthorizationService;
use App\Services\IntegrationConfigService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;

class MasjidApiController extends Controller
{
    protected $kasService;
    protected $kurbanDistribusiService;
    protected $linkAuthService;

    public function __construct(
        KasService $kasService,
        KurbanDistribusiService $kurbanDistribusiService,
        LinkAuthorizationService $linkAuthService
    ) {
        $this->kasService = $kasService;
        $this->kurbanDistribusiService = $kurbanDistribusiService;
        $this->linkAuthService = $linkAuthService;
    }

    /**
     * GET /api/v1/masjid/jumatan/flyer?tanggal=YYYY-MM-DD
     *
     * FR-JUM-04b (2026-09-18): info flyer Jumat (publik — sama seperti flyer-nya
     * sendiri di /ui/jumatan/{tanggal}/flyer). Dipakai bot WhatsApp untuk
     * mengirim tautan/berkas flyer siap cetak ke jemaah & pengurus.
     * Tanggal default = Jumat terdekat (hari ini bila hari ini Jumat).
     */
    public function flyerJumatInfo(Request $request)
    {
        try {
            $tanggal = trim((string) $request->query('tanggal', ''));

            if ($tanggal !== '') {
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Format tanggal harus YYYY-MM-DD.',
                    ], 422);
                }
            } else {
                $now = Carbon::now();
                $tanggal = $now->isFriday() ? $now->toDateString() : $now->next(Carbon::FRIDAY)->toDateString();
            }

            $petugas = \App\Models\PetugasJumatan::whereDate('tanggal_jadwal', $tanggal)
                ->orderByRaw("CASE jabatan WHEN 'khatib' THEN 1 WHEN 'imam' THEN 2 WHEN 'muazin' THEN 3 WHEN 'bilal' THEN 4 ELSE 99 END")
                ->get(['nama', 'jabatan']);

            $label = Carbon::parse($tanggal)->translatedFormat('l, d F Y');
            $urut = ['khatib' => 'Khatib', 'imam' => 'Imam', 'muazin' => 'Muazin', 'bilal' => 'Bilal'];
            $daftar = $petugas->map(fn ($p) => '• ' . ($urut[$p->jabatan] ?? ucfirst((string) $p->jabatan)) . ": {$p->nama}")->implode("\n");

            return response()->json([
                'status'         => 'success',
                'tanggal'        => $tanggal,
                'tanggal_label'  => $label,
                'jumlah_petugas' => $petugas->count(),
                'petugas'        => $petugas->values(),
                'flyer_url'      => url("ui/jumatan/{$tanggal}/flyer"),
                'wa_reply'       => "*Flyer Shalat Jumat*\n\n"
                    . "{$label}\n\n"
                    . ($petugas->isEmpty() ? "_(Petugas belum diatur untuk tanggal ini.)_\n\n" : "Petugas:\n{$daftar}\n\n")
                    . 'Flyer siap cetak (PDF): ' . url("ui/jumatan/{$tanggal}/flyer"),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyiapkan info flyer: ' . $e->getMessage(),
            ], 500);
        }
    }

    // 1. Endpoint Rekap Kas & Jadwal Petugas Harian (Bawaan)
    public function getSummary()
    {
        try {
            $today = Carbon::today();

            $totalSaldo = $this->kasService->hitungTotalSaldo();

            $pemasukanHariIni = KasTransaksi::whereDate('tanggal', $today)
                ->where('tipe', 'pemasukan')
                ->sum('nominal');

            $pengeluaranHariIni = KasTransaksi::whereDate('tanggal', $today)
                ->where('tipe', 'pengeluaran')
                ->sum('nominal');

            $muazin = 'Belum Ada Jadwal';
            $imam   = 'Belum Ada Jadwal';
            $khatib = 'Belum Ada Jadwal';
            $bilal  = 'Belum Ada Jadwal';

            if (Schema::hasTable('petugas_jumatan')) {
                $daftarPetugas = DB::table('petugas_jumatan')
                    ->whereDate('tanggal_jadwal', '>=', $today)
                    ->orderBy('tanggal_jadwal', 'asc')
                    ->get();

                foreach ($daftarPetugas as $petugas) {
                    $jabatan = strtolower(trim($petugas->jabatan));
                    if ($jabatan === 'muazin' && $muazin === 'Belum Ada Jadwal') {
                        $muazin = $petugas->nama;
                    } elseif ($jabatan === 'imam' && $imam === 'Belum Ada Jadwal') {
                        $imam = $petugas->nama;
                    } elseif ($jabatan === 'khatib' && $khatib === 'Belum Ada Jadwal') {
                        $khatib = $petugas->nama;
                    } elseif ($jabatan === 'bilal' && $bilal === 'Belum Ada Jadwal') {
                        $bilal = $petugas->nama;
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'saldo_kas'            => 'Rp ' . number_format($totalSaldo, 0, ',', '.'),
                    'pemasukan_hari_ini'   => 'Rp ' . number_format($pemasukanHariIni, 0, ',', '.'),
                    'pengeluaran_hari_ini' => 'Rp ' . number_format($pengeluaranHariIni, 0, ',', '.'),
                    'jadwal_petugas'       => [
                        'muazin' => $muazin,
                        'imam'   => $imam,
                        'khatib' => $khatib,
                        'bilal'  => $bilal
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // 2. [REVISI 1] Endpoint Filter Laporan Kas Fleksibel (Harian/Bulanan/Tahunan/Range)
    public function getKasReport(Request $request)
    {
        try {
            $query = KasTransaksi::query();

            // Filter periode: monthly | yearly (atau tanpa period = semua data).
            // Tahun & bulan bisa dipilih lewat ?tahun=YYYY&bulan=M — perlu karena data
            // sumber SAHABAT mencakup 2 tahun (2025 & 2026).
            $tahun = (int) ($request->query('tahun') ?: now()->year);
            $bulan = (int) ($request->query('bulan') ?: now()->month);

            if ($request->has('period')) {
                if ($request->period === 'monthly') {
                    $query->whereMonth('tanggal', $bulan)
                          ->whereYear('tanggal', $tahun);
                } elseif ($request->period === 'yearly') {
                    $query->whereYear('tanggal', $tahun);
                }
            } 
            // Filter berdasarkan Range Tanggal (start_date & end_date)
            elseif ($request->has('start_date') && $request->has('end_date')) {
                $query->whereBetween('tanggal', [$request->start_date, $request->end_date]);
            }

            $transactions = $query->orderBy('tanggal', 'desc')->get();
            $totalPemasukan = $transactions->where('tipe', 'pemasukan')->sum('nominal');
            $totalPengeluaran = $transactions->where('tipe', 'pengeluaran')->sum('nominal');

            // SECURITY FIX (2026-10-23, temuan t_b674610c): endpoint ini publik
            // tanpa auth by design (transparansi kas — dipakai tool bot WA
            // dkm_rekap_kas, "info publik"). Tapi sebelumnya mengembalikan
            // SELURUH kolom model (keterangan teks bebas sering berisi nama
            // donatur, sumber, created_by/staf pencatat) mentah sbg JSON —
            // siapapun bisa menarik riwayat kas lengkap + data pribadi jemaah
            // tanpa otorisasi. Keputusan owner: tetap publik tapi redact PII,
            // sisakan ringkasan agregat (summary, tidak berubah) + daftar
            // transaksi tanpa kolom sensitif.
            $data = $transactions->map(fn (KasTransaksi $trx) => [
                'id'       => $trx->id,
                'tanggal'  => $trx->tanggal,
                'tipe'     => $trx->tipe,
                'kategori' => $trx->kategori,
                'nominal'  => $trx->nominal,
            ])->values();

            return response()->json([
                'status' => 'success',
                'summary' => [
                    'total_pemasukan'  => 'Rp ' . number_format($totalPemasukan, 0, ',', '.'),
                    'total_pengeluaran' => 'Rp ' . number_format($totalPengeluaran, 0, ',', '.'),
                    'saldo_neto'        => 'Rp ' . number_format($totalPemasukan - $totalPengeluaran, 0, ',', '.'),
                ],
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 3. [REVISI 2] Endpoint Generate Laporan Kas ke PDF
    // [REVISI 3 - 2026-08-19] Support filter period (monthly/yearly) & range tanggal (start_date/end_date)
    // BUG FIX (2026-10-23, pentest -- GET tanpa parameter mengembalikan 500):
    // versi lama di sini membangun query & me-render PDF-nya SENDIRI (duplikat
    // dari KasExportService), jadi TIDAK ikut kena pembatasan baris/memori yang
    // sudah lebih dulu ditambahkan di KasExportService::pdf() & ::transaksi()
    // (lihat komentar "F-PERF-3" & "Dompdf kehabisan memori..." di file itu).
    // Produksi sudah 1400+ baris kas_transaksi -- tanpa filter, query lama di
    // sini menarik SEMUA baris lalu Dompdf kehabisan memori (HTTP 500, badan
    // kosong) persis seperti yang sudah pernah terjadi & diperbaiki di jalur
    // AdminKasController::exportPdf(). Sekarang delegasikan ke KasExportService
    // yang sama (default ke bulan berjalan kalau tidak ada filter, batas 500
    // baris per berkas PDF, memory_limit dinaikkan) -- konsisten dgn
    // AdminKasController::exportPdf() & exportKasExcel() di controller ini.
    public function exportKasPdf(Request $request, KasExportService $export)
    {
        // Validasi parameter DI LUAR try/catch generik di bawah -- supaya
        // ValidationException (otomatis jadi 422 dgn pesan jelas oleh
        // Laravel) tidak ikut tertangkap `catch (\Exception $e)` dan
        // dibungkus ulang jadi 500 (ValidationException adalah turunan
        // \Exception juga).
        $validated = $request->validate([
            'period'     => 'nullable|in:monthly,yearly',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'tahun'      => 'nullable|integer|min:2000|max:2100',
            'bulan'      => 'nullable|integer|min:1|max:12',
        ], [
            'period.in' => 'Parameter period harus monthly atau yearly.',
            'end_date.after_or_equal' => 'end_date tidak boleh sebelum start_date.',
        ]);

        try {
            $period = $validated['period'] ?? null;
            $startDate = $validated['start_date'] ?? null;
            $endDate = $validated['end_date'] ?? null;
            $tahun = isset($validated['tahun']) ? (int) $validated['tahun'] : null;
            $bulan = isset($validated['bulan']) ? (int) $validated['bulan'] : null;

            $riwayatKas = $export->transaksi($period, $startDate, $endDate, null, $tahun, $bulan);
            $ringkasan = $export->ringkasan($riwayatKas, (float) $this->kasService->hitungTotalSaldo());
            $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

            $pdfBinary = $export->pdf($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);

            // SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): sebelumnya
            // disimpan ke public_path('exports/...') dengan nama predictable
            // (laporan_kas_YYYYMMDD_HHMMSS) -- disajikan statis oleh webserver
            // TANPA middleware auth, dan 35 berkas lama ikut ter-commit ke
            // git (berisi data transaksi kas asli). Sekarang disimpan di
            // storage/app/private (disk `local`, tidak diserve webserver)
            // dengan nama acak kriptografis, disajikan lewat signed URL
            // berumur pendek (15 menit) -- pola sama dengan /login/magic.
            $fileName = 'laporan-kas-' . bin2hex(random_bytes(16)) . '.pdf';
            Storage::disk('local')->put('exports/kas/' . $fileName, $pdfBinary);

            $basePublik = rtrim((string) (config('masjid.base_url') ?: config('app.url', 'http://localhost')), '/');
            if ($basePublik !== '') {
                $bagian = parse_url($basePublik) ?: [];
                URL::forceRootUrl($basePublik);
                if (! empty($bagian['scheme'])) {
                    URL::forceScheme($bagian['scheme']);
                }
            }

            $pdfUrl = URL::temporarySignedRoute(
                'kas.export.download',
                now()->addMinutes(15),
                ['file' => $fileName]
            );

            return response()->json([
                'status'   => 'success',
                'pdf_url'  => $pdfUrl,
                'message'  => 'Laporan PDF berhasil dibuat'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 4. [REVISI 3 & 4] Endpoint Generic CRUD Kas Transaksi
    public function storeKas(Request $request)
    {
        $validated = $request->validate([
            'tanggal'    => 'required|date',
            'tipe'       => 'required|in:pemasukan,pengeluaran',
            'kategori'   => 'required|string',
            'nominal'    => 'required|numeric',
            'keterangan' => 'required|string',
            'dompet_id'  => 'nullable|exists:kas_dompet,id',
        ]);

        $kas = KasTransaksi::create([
            'tanggal'    => $validated['tanggal'],
            'tipe'       => $validated['tipe'],
            'kategori'   => $validated['kategori'],
            'nominal'    => $validated['nominal'],
            'keterangan' => $validated['keterangan'],
            'sumber'     => 'whatsapp_ai',
            'created_by' => 1,
            'dompet_id'  => $validated['dompet_id'] ?? $this->kasService->defaultDompetId(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data kas berhasil ditambahkan',
            'data'    => $kas
        ], 201);
    }

    public function deleteKas($id)
    {
        $kas = KasTransaksi::find($id);
        if (!$kas) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
        }

        $kas->delete();
        return response()->json(['status' => 'success', 'message' => 'Data kas berhasil dihapus']);
    }

    // 5. Endpoint Verifikasi Struk Transfer dari AI (terpadu dengan
    //    pipeline VerifikasiTransferService — satu sumber kebenaran).
    //    Bot mengirim hasil baca struk (AI) + kode unik pengajuan;
    //    sistem mencocokkan ke transaksi_transfer pending & mencatat kas
    //    HANYA setelah status 'terverifikasi' (FR-ZKT-04 + Business Rule #10).
    public function verifyPayment(Request $request)
    {
        $validated = $request->validate([
            'jenis'           => 'required|in:zakat,infak,kurban',
            'nominal'         => 'required|numeric|min:1',
            'kode_unik'       => 'required|string|max:3',
            'tanggal'         => 'nullable|string',   // waktu transaksi bank dari struk
            'nomor_referensi' => 'nullable|string|max:100',
            'rekening'        => 'nullable|string|max:30',
            'status'          => 'required|in:valid,edited,warning',
            'bukti_url'       => 'nullable|string|max:255',
            // Anti-duplikasi (alur pengajuan via chat): bot hitung SHA-256 dari
            // foto struk yang diterimanya sendiri SEBELUM memanggil endpoint
            // ini, supaya foto yang sama tidak bisa dipakai 2x.
            'bukti_hash'      => 'nullable|string|max:64',
        ]);

        $kodeUnik = str_pad((string) $validated['kode_unik'], 3, '0', STR_PAD_LEFT);

        $transaksi = \App\Models\TransaksiTransfer::where('status_verifikasi', 'pending')
            ->where('jenis_pembayaran', $validated['jenis'])
            ->where('kode_unik', $kodeUnik)
            ->orderByDesc('id')
            ->first();

        if (! $transaksi) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada pengajuan '.$validated['jenis'].' PENDING dengan kode unik '.$kodeUnik.'. Minta jemaah mengajukan transfer dulu (lewat bot: dkm_ajukan_pembayaran, atau tautan /zakat di website) agar kode unik terbit, lalu verifikasi ulang buktinya.',
            ], 422);
        }

        // Cek duplikat #1: nomor referensi bank yang sama sudah pernah dipakai
        // di transaksi LAIN yang sudah terverifikasi -> struk bekas dipakai.
        if (! empty($validated['nomor_referensi'])) {
            $refDipakai = \App\Models\TransaksiTransfer::where('nomor_referensi', $validated['nomor_referensi'])
                ->where('status_verifikasi', 'terverifikasi')
                ->where('id', '!=', $transaksi->id)
                ->exists();

            if ($refDipakai) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nomor referensi transfer ini sudah pernah dipakai & terverifikasi pada transaksi lain. Kemungkinan struk duplikat/dikirim ulang. Minta jemaah kirim struk transfer yang baru.',
                ], 422);
            }
        }

        // Cek duplikat #2: foto bukti (hash) yang sama persis sudah pernah
        // dipakai, status apapun -> foto yang sama dikirim ulang.
        if (! empty($validated['bukti_hash'])) {
            $fotoDipakai = \App\Models\TransaksiTransfer::where('bukti_hash', $validated['bukti_hash'])
                ->where('id', '!=', $transaksi->id)
                ->exists();

            if ($fotoDipakai) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Foto bukti transfer ini sudah pernah dikirim sebelumnya untuk pengajuan lain. Minta jemaah kirim ulang struk aslinya (bukan foto yang sama).',
                ], 422);
            }

            $transaksi->bukti_hash = $validated['bukti_hash'];
        }

        // Forensik visual: keputusan AI bot (sudah periksa keaslian foto)
        $forensics = match ($validated['status']) {
            'edited'  => ['decision' => 'strong_manipulation', 'anomaly_score' => 0.95, 'anomaly_details' => ['Foto terindikasi editan (AI)']],
            'warning' => ['decision' => 'warning', 'anomaly_score' => 0.6, 'anomaly_details' => ['Perlu review manual (AI)']],
            default   => ['decision' => 'no_manipulation', 'anomaly_score' => 0.0, 'anomaly_details' => []],
        };

        $waktu = $validated['tanggal'] ?? null;
        $waktuNorm = null;
        $waktuDb = null;
        if ($waktu) {
            $tzTransfer = config('services.transfer.timezone', 'Asia/Jakarta');
            foreach (['d/m/Y H:i:s', 'Y-m-d H:i:s', 'd-m-Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i'] as $format) {
                try {
                    $dt = \Carbon\Carbon::createFromFormat($format, $waktu, $tzTransfer);
                    if ($dt->year > 2000) {
                        $waktuNorm = $dt->format('d/m/Y H:i:s');
                        $waktuDb = $dt;
                        break;
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }

        $ocrData = [
            'nominal'   => (float) $validated['nominal'],
            'rekening'  => $validated['rekening'] ?? null,
            'waktu'     => $waktuNorm,
            'referensi' => $validated['nomor_referensi'] ?? null,
        ];

        $hasil = app(\App\Services\VerifikasiTransferService::class)
            ->verifikasiOtomatis($transaksi, $ocrData, $forensics);

        $kontak = $request->header('X-Caller-Kontak');
        $userId = $kontak
            ? (\App\Models\User::where('kontak', $kontak)->value('id') ?? 1)
            : 1;

        if ($hasil['status'] === 'terverifikasi') {
            \Illuminate\Support\Facades\DB::transaction(function () use ($transaksi, $hasil, $validated, $waktuDb, $userId) {
                $transaksi->update([
                    'status_verifikasi'  => 'terverifikasi',
                    'catatan_verifikasi' => $hasil['catatan'],
                    'waktu_transaksi'    => $waktuDb ?? now(),
                    'nomor_referensi'    => $validated['nomor_referensi'] ?? $transaksi->nomor_referensi,
                    'bukti_transfer_url' => $validated['bukti_url'] ?? null,
                    'bukti_hash'         => $validated['bukti_hash'] ?? $transaksi->bukti_hash,
                ]);

                // Auto-entry KAS hanya saat terverifikasi (base nominal, tanpa kode unik)
                $kasTransaksi = $this->kasService->autoEntry(
                    now()->toDateString(),
                    (float) $transaksi->nominal,
                    'Penerimaan Transfer '.ucfirst($transaksi->jenis_pembayaran).' via bot (Ref: '.$transaksi->nomor_referensi.')',
                    'auto_transfer',
                    $userId
                );

                // Tandai kas masuk ke event terkait kalau pengajuan ini donasi
                // untuk kegiatan tertentu (donasi_event dari alur chat).
                if ($transaksi->event_id) {
                    $kasTransaksi->update(['event_id' => $transaksi->event_id]);
                }
            });

            // Kontak super_admin untuk bot mengirim notifikasi + foto struk
            // sendiri (lihat DkmVerifikasiTransfer / skill dkm-hub) -- Laravel
            // sengaja TIDAK push WA dari sini supaya tidak perlu berbagi
            // filesystem lintas-container dengan bridge Node.js.
            $adminKontak = \App\Models\User::where('role', 'super_admin')
                ->whereNotNull('kontak')
                ->pluck('kontak')
                ->values();

            return response()->json([
                'status'  => 'success',
                'data'    => [
                    'verifikasi'      => 'terverifikasi',
                    'transaksi_id'    => $transaksi->id,
                    'nominal'         => (float) $transaksi->nominal,
                    'nomor_referensi' => $transaksi->nomor_referensi,
                    'catatan'         => $hasil['catatan'],
                    'nama_pengaju'    => $transaksi->nama_pengaju,
                    'kontak_pengaju'  => $transaksi->kontak_pengaju,
                    'jenis_detail'    => $transaksi->jenis_detail,
                    'admin_kontak'    => $adminKontak,
                ],
            ]);
        }

        if ($hasil['status'] === 'ditolak') {
            $transaksi->update([
                'status_verifikasi'  => 'ditolak',
                'catatan_verifikasi' => $hasil['catatan'],
            ]);

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'verifikasi'   => 'ditolak',
                    'transaksi_id' => $transaksi->id,
                    'catatan'      => $hasil['catatan'],
                ],
            ]);
        }

        // pending → butuh review manual amil
        $transaksi->update([
            'status_verifikasi'  => 'pending',
            'catatan_verifikasi' => $hasil['catatan'],
        ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'verifikasi'   => 'perlu_review_manual',
                'transaksi_id' => $transaksi->id,
                'catatan'      => $hasil['catatan'],
            ],
        ]);
    }

    // =========================================================================
    // 5b. Endpoint: Ajukan Pembayaran langsung dari chat (jemaah via bot)
    // =========================================================================
    //
    // Sebelum ini jemaah WAJIB isi form di website dulu untuk dapat kode unik.
    // Endpoint ini membuat alur yang sama sepenuhnya dari percakapan WhatsApp:
    // jemaah sebut jenis+nominal+metode -> sistem terbitkan kode unik +
    // instruksi pembayaran (rekening atau QRIS) -> jemaah transfer -> jemaah
    // kirim foto struk -> alur verifyPayment() di atas yang memprosesnya.
    //
    // Publik (tanpa X-Admin-Key), tapi dibatasi throttle di routes supaya
    // tidak dipakai untuk membanjiri pool kode_unik (lihat KodeUnikGenerator).
    public function ajukanPembayaranChat(Request $request)
    {
        $validated = $request->validate([
            'jenis'    => 'required|in:zakat_fitrah,zakat_maal,infak,kurban,donasi_event',
            'nominal'  => 'required|numeric|min:1000|max:1000000000',
            'metode'   => 'required|in:transfer,qris',
            'nama'     => 'nullable|string|max:150',
            'event_id' => 'nullable|integer|exists:events,id',
        ]);

        if ($validated['jenis'] === 'donasi_event' && empty($validated['event_id'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Donasi untuk event butuh event_id yang valid. Cek dulu agenda/event yang sedang berjalan.',
            ], 422);
        }

        // Jaga konsistensi dengan periode yang berlaku di website -- jangan
        // biarkan bot menawarkan/menerima pengajuan zakat fitrah atau kurban
        // di luar periode aktif (bug nyata ditemukan 2026-10-15: bot tetap
        // menawarkan pilihan ini walau periodenya sudah tutup/belum mulai).
        if ($validated['jenis'] === 'zakat_fitrah') {
            $periode = app(\App\Services\ZakatFitrahPeriodService::class)->getPeriodInfo();
            if (! $periode['active']) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pengajuan zakat fitrah tidak bisa diproses sekarang: '.$periode['message'].'. Cek halaman zakat di website untuk info periode terbaru.',
                ], 422);
            }
        }

        if ($validated['jenis'] === 'kurban' && ! app(\App\Services\KurbanService::class)->isRegistrationAvailable()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pendaftaran/pengajuan kurban sedang tidak dibuka (periode belum mulai, sudah berakhir, atau modulnya sedang ditutup pengurus). Cek halaman kurban di website untuk info terbaru.',
            ], 422);
        }

        // jenis_pembayaran kasar (kolom lama, dipakai verifyPayment untuk
        // mencocokkan kode unik) vs jenis_detail (kategori asli, buat
        // notifikasi admin & pelaporan supaya tetap jelas jenisnya apa).
        $jenisKasar = match ($validated['jenis']) {
            'zakat_fitrah', 'zakat_maal' => 'zakat',
            'kurban' => 'kurban',
            default => 'infak', // infak, donasi_event
        };

        $kontak = $request->header('X-Caller-Kontak');

        // Rekening resmi mengikuti Pengaturan Sistem (sama seperti halaman
        // zakat publik) supaya tidak salah menunjuk rekening saat ada >1 dompet.
        $rekeningTeks = null;
        if ($validated['metode'] === 'transfer') {
            $nomorResmi = trim((string) \App\Models\Setting::get('masjid.rekening_no', ''));
            $dompet = $nomorResmi !== ''
                ? \App\Models\KasDompet::where('tipe_akun', 'rekening')->where('is_active', true)->where('nomor_rekening', $nomorResmi)->first()
                : null;
            $dompet = $dompet ?? \App\Models\KasDompet::where('tipe_akun', 'rekening')->where('is_active', true)->first();

            if ($dompet && ! empty($dompet->nomor_rekening)) {
                $rekeningTeks = ($dompet->nama_dompet ?? 'Bank').' - '.$dompet->nomor_rekening.' ('.($dompet->atas_nama ?? 'Masjid').')';
            } else {
                $rekening = config('masjid.rekening', []);
                $rekeningTeks = $rekening['teks'] ?? null;
            }
        } else {
            // Kolom rekening_tujuan NOT NULL di DB -- untuk QRIS tetap diisi
            // teks penanda, bukan nomor rekening bank.
            $rekeningTeks = 'QRIS Standar Nasional - Masjid Al-Hikmah';
        }

        try {
            $transaksi = app(\App\Services\KodeUnikGenerator::class)->generateAndCreate([
                'jenis_pembayaran'  => $jenisKasar,
                'jenis_detail'      => $validated['jenis'],
                'nominal'           => $validated['nominal'],
                'rekening_tujuan'   => $rekeningTeks,
                'kontak_pengaju'    => $kontak,
                'nama_pengaju'      => $validated['nama'] ?? null,
                'metode_pembayaran' => $validated['metode'],
                'event_id'          => $validated['event_id'] ?? null,
                'sumber_pengajuan'  => 'whatsapp_bot',
                'status_verifikasi' => 'pending',
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 503);
        }

        $data = [
            'transaksi_id' => $transaksi->id,
            // Nama field SENGAJA verbose/aneh, bukan 'kode_unik' polos --
            // supaya AI tidak tergoda menganggapnya info biasa yang boleh
            // ditampilkan. Field ini MURNI untuk dipakai ulang sebagai
            // parameter kode_unik saat memanggil dkm_verifikasi_transfer
            // nanti, TIDAK PERNAH untuk disebut/ditulis ke jemaah (owner
            // eksplisit minta ini backend-only, insiden nyata 2026-10-15:
            // AI menulis "(kode unik 142)" di balasan WhatsApp).
            '_kode_unik_INTERNAL_jangan_ditampilkan_ke_jemaah' => $transaksi->kode_unik,
            'jenis'        => $validated['jenis'],
            'nominal'      => (float) $transaksi->nominal,
            'metode'       => $validated['metode'],
        ];

        if ($validated['metode'] === 'qris') {
            $data['qris_url'] = asset('img/qris-al-hikmah.png');
            $data['catatan'] = 'Scan QRIS ini, transfer TEPAT Rp '.number_format($transaksi->nominal, 0, ',', '.').'. Setelah bayar, kirim foto struk/bukti pembayarannya ke sini.';
        } else {
            $data['rekening_tujuan'] = $rekeningTeks;
            $data['catatan'] = 'Transfer TEPAT Rp '.number_format($transaksi->nominal, 0, ',', '.').' ke rekening di atas. Setelah bayar, kirim foto struk/bukti transfernya ke sini.';
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * GET /api/v1/masjid/ajukan-pembayaran/status
     *
     * Jenis mana saja yang BOLEH ditawarkan bot sekarang, berdasarkan
     * periode aktif yang sama dengan website (bug nyata ditemukan
     * 2026-10-15: bot sempat menawarkan zakat fitrah & kurban meski
     * periodenya sudah tutup/belum mulai di sistem). WAJIB dicek bot
     * SEBELUM menanyakan "mau bayar jenis apa" ke jemaah -- jangan
     * sodorkan pilihan yang sedang tidak tersedia.
     */
    public function statusPengajuanPembayaran(): \Illuminate\Http\JsonResponse
    {
        $zakatFitrah = app(\App\Services\ZakatFitrahPeriodService::class)->getPeriodInfo();
        $kurbanAktif = app(\App\Services\KurbanService::class)->isRegistrationAvailable();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'jenis_tersedia' => array_keys(array_filter([
                    'zakat_fitrah' => $zakatFitrah['active'],
                    'zakat_maal'   => true,
                    'infak'        => true,
                    'kurban'       => $kurbanAktif,
                    'donasi_event' => true,
                ])),
                'zakat_fitrah' => [
                    'aktif' => $zakatFitrah['active'],
                    'pesan' => $zakatFitrah['message'],
                ],
                'kurban' => [
                    'aktif' => $kurbanAktif,
                    'pesan' => $kurbanAktif ? 'Pendaftaran/pengajuan kurban sedang dibuka.' : 'Pendaftaran/pengajuan kurban sedang tidak dibuka (periode belum mulai, sudah berakhir, atau modul ditutup pengurus).',
                ],
            ],
        ]);
    }

    // =========================================================================
    // 6. Endpoint: Request Magic Login Link via WhatsApp (untuk Hermes Agent)
    // =========================================================================

    /**
     * Generate magic login link berdasarkan nomor kontak user.
     *
     * Flow:
     *  - Hermes Agent (atau WhatsApp bot) memanggil endpoint ini
     *    dengan nomor kontak pengirim WA.
     *  - Controller mencari user berdasarkan kolom `kontak`.
     *  - Jika ditemukan & aktif, generate signed URL yang expire 15 menit.
     *  - Return link + pesan WA siap kirim → Hermes meneruskan ke pengguna.
     *
     * @param  Request  $request  { kontak: "08xxx" }
     * @return \Illuminate\Http\JsonResponse
     */
    public function requestLoginLink(Request $request)
    {
        $request->validate([
            'kontak' => 'required|string|min:9|max:20',
        ]);

        // Normalise nomor: hapus karakter non-digit, ganti awalan 0 → 62
        $kontak = preg_replace('/\D/', '', $request->kontak);
        if (str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        // [FIX 2026-08-31] Anti-bocor OTP lintas role:
        // header X-Caller-Kontak WAJIB ada dan harus SAMA dengan kontak di
        // body. CATATAN JUJUR (2026-10-13): di jalur AI/MCP, header ini
        // DIISI OLEH NILAI YANG SAMA PERSIS dengan body oleh kode yang sama
        // (lihat app/Mcp/Support/DkmHub.php::kirim()) — jadi pengecekan ini
        // TIDAK melindungi dari AI yang salah menyebut nomor (itu sebabnya
        // insiden OTP super_admin bocor ke marbot tetap terjadi walau kode
        // ini sudah ada). Perlindungan NYATA sekarang ada di endpoint
        // `bridge/request-login` di bawah — dipanggil LANGSUNG oleh proses
        // WhatsApp bridge (bukan oleh model bahasa), dengan nomor pengirim
        // yang diverifikasi langsung dari Baileys. Endpoint INI (lewat MCP)
        // dipertahankan sebagai fallback percakapan, bukan jalur aman utama.
        $callerKontak = preg_replace('/\D/', '', (string) $request->header('X-Caller-Kontak', ''));
        if (str_starts_with($callerKontak, '0')) {
            $callerKontak = '62' . substr($callerKontak, 1);
        }

        if ($callerKontak === '' || $callerKontak !== $kontak) {
            return response()->json([
                'status'   => 'error',
                'message'  => 'X-Caller-Kontak wajib diisi dan harus sama dengan kontak yang diminta. Link/OTP hanya untuk nomor pengirim sendiri.',
                'wa_reply' => 'Link login hanya bisa dibuat dari nomor WhatsApp yang terdaftar itu sendiri. Silakan minta link dari nomor kamu.',
            ], 403);
        }

        return $this->buatLinkLoginUntuk($kontak, $request->kontak);
    }

    /**
     * Endpoint bridge-only (revisi 2026-10-13): dipanggil LANGSUNG oleh
     * `scripts/whatsapp-bridge/bridge.js` sebelum pesan diteruskan ke
     * LLM/MCP sama sekali — kontak di body berasal dari `senderNumber` yang
     * sudah diverifikasi Baileys, BUKAN dari argumen yang diketik model
     * bahasa. Ini jalur yang benar-benar menutup celah "AI salah sebut
     * nomor pengirim". Dilindungi middleware `bridge.secret` (kunci terpisah
     * dari KAS_ADMIN_KEY, tidak pernah dipegang proses MCP/AI).
     *
     * Route: POST /api/v1/masjid/bridge/request-login [middleware: bridge.secret]
     */
    public function requestLoginLinkFromBridge(Request $request)
    {
        $request->validate([
            'kontak' => 'required|string|min:9|max:20',
        ]);

        $kontak = preg_replace('/\D/', '', $request->kontak);
        if (str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        return $this->buatLinkLoginUntuk($kontak, $request->kontak);
    }

    /**
     * Logika inti pembuatan magic link + OTP, dipakai bersama oleh jalur
     * MCP/AI (`requestLoginLink`) dan jalur bridge terverifikasi
     * (`requestLoginLinkFromBridge`). TIDAK melakukan pengecekan identitas
     * pemanggil apa pun di sini — itu tanggung jawab masing-masing endpoint
     * pemanggil (lihat komentar di atas).
     */
    private function buatLinkLoginUntuk(string $kontak, string $kontakAsli)
    {
        // Cari user berdasarkan kolom kontak (coba format 08xxx dan 62xxx)
        $kontakAlternatif = '0' . substr($kontak, 2); // 62xxx → 08xxx

        $user = User::where('kontak', $kontak)
                    ->orWhere('kontak', $kontakAlternatif)
                    ->orWhere('kontak', $kontakAsli)
                    ->first();

        if (! $user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nomor kontak tidak terdaftar dalam sistem DKM Hub.',
                'wa_reply' => 'Maaf, nomor WhatsApp kamu belum terdaftar di sistem DKM Hub. Hubungi pengurus masjid untuk mendaftarkan nomor kamu.',
            ], 404);
        }

        if (! $user->isAktif()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun user berstatus nonaktif.',
                'wa_reply' => 'Akun kamu saat ini dinonaktifkan. Hubungi pengurus masjid untuk mengaktifkan kembali.',
            ], 403);
        }

        // ATURAN SISTEM: Hanya role marbot/super_admin yang boleh menerima link
        if (! $this->linkAuthService->isRoleAuthorized($user->role)) {
            return response()->json([
                'status'   => 'error',
                'message'  => 'User tidak memiliki otorisasi untuk menerima link.',
                'wa_reply' => 'Maaf, akun kamu tidak memiliki akses untuk menerima link login. Fitur ini hanya tersedia untuk *Marbot* dan *Admin* masjid.',
            ], 403);
        }

        // Pastikan api_key tersedia (dipakai sebagai identitas di signed URL).
        // User lama bisa saja api_key-nya NULL → generate otomatis agar link tidak gagal.
        if (empty($user->api_key)) {
            $user->api_key = bin2hex(random_bytes(16));
            $user->save();
        }

        // Tentukan redirect URL berdasarkan role user (kolom native DB):
        // super_admin → dashboard admin, marbot → ranah marbot.
        // Nomor tidak terdaftar = jamaah → akses halaman publik (tanpa login).
        // Logic diekstrak ke User::dashboardRedirectPath() supaya dipakai
        // bersama oleh jalur login password (Auth\LoginController).
        $redirectAfterLogin = $user->dashboardRedirectPath();

        // Generate 4-digit OTP keamanan untuk memverifikasi pemilik nomor WA
        $otp = (string) rand(1000, 9999);
        \Illuminate\Support\Facades\Cache::put('magic_otp_' . $user->id, $otp, now()->addMinutes(15));

        // [FIX 2026-10-13] Paksa root URL ke alamat PUBLIK (MASJID_BASE_URL,
        // mis. domain ngrok) sebelum generate signed route. Tanpa ini, link
        // dibangun dari Host request yang masuk — benar untuk jalur AI (lewat
        // DkmHub::kirim() yang sudah forceRootUrl()), tapi jalur bridge
        // (request-login dipanggil langsung oleh bridge.js ke http://localhost)
        // tidak lewat situ sama sekali, jadi link yang keluar jadi
        // http://localhost/... — tidak bisa dibuka dari HP orang lain.
        $basePublik = rtrim((string) (config('masjid.base_url') ?: config('app.url', 'http://localhost')), '/');
        if ($basePublik !== '') {
            $bagian = parse_url($basePublik) ?: [];
            URL::forceRootUrl($basePublik);
            if (! empty($bagian['scheme'])) {
                URL::forceScheme($bagian['scheme']);
            }
        }

        // Generate signed URL yang expire dalam 15 menit menggunakan api_key sebagai unique reference
        // Route: GET /login/magic?api_key={key} (di web.php)
        $magicLink = URL::temporarySignedRoute(
            'login.magic',
            now()->addMinutes(15),
            ['api_key' => $user->api_key]
        );

        // Buat pesan WA yang siap dikirim oleh Hermes
        $roleName  = $user->role === 'super_admin' ? 'Super Admin' : 'Marbot';
        $waMessage = "*DKM Hub — Link Login*\n\n"
            . "Halo, *{$user->nama}*!\n\n"
            . "Kamu meminta akses login sebagai *{$roleName}*.\n\n"
            . "*Kode OTP Keamanan:* `{$otp}`\n\n"
            . "Klik link di bawah ini untuk masuk:\n"
            . "{$magicLink}\n\n"
            . "Masukkan kode OTP di atas saat halaman verifikasi terbuka.\n\n"
            . "⏰ Link dan kode OTP ini berlaku selama *15 menit*.\n\n"
            . "_Untuk menghindari kejahatan, jangan bagikan link atau kode OTP ini kepada orang lain._";

        return response()->json([
            'status'           => 'success',
            'message'          => 'Magic link dan OTP berhasil dibuat.',
            'user'             => [
                'id'    => $user->id,
                'nama'  => $user->nama,
                'role'  => $user->role,
            ],
            'magic_link'       => $magicLink,
            'otp'              => $otp,
            'expires_in'       => '15 menit',
            'redirect_to'      => $redirectAfterLogin,
            'wa_reply'         => $waMessage,
        ], 200);
    }

    /**
     * Tampilkan halaman verifikasi OTP untuk magic link.
     *
     * Route: GET /login/magic?api_key={key}  [middleware: signed]
     *
     * @param  Request  $request
     * @return \Illuminate\View\View
     */
    public function loginViaLink(Request $request)
    {
        // Middleware 'signed' sudah memvalidasi expiry dan signature.
        $apiKey = $request->query('api_key');
        $user = User::where('api_key', $apiKey)->first();

        if (! $user) {
            abort(404, 'User tidak ditemukan atau API Key tidak valid.');
        }

        if (! $user->isAktif()) {
            abort(403, 'Akun kamu dinonaktifkan. Hubungi pengurus masjid.');
        }

        // Tampilkan halaman verifikasi OTP
        return view('auth.verify_magic');
    }

    /**
     * Proses verifikasi kode OTP dan login user.
     *
     * Route: POST /login/magic/verify  [middleware: signed]
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verifyMagicOtp(Request $request)
    {
        $request->validate([
            'api_key' => 'required|string|exists:users,api_key',
            'otp'     => 'required|string|size:4',
        ]);

        $apiKey = $request->input('api_key');
        $otp    = $request->input('otp');

        $user = User::where('api_key', $apiKey)->first();

        if (! $user) {
            abort(404, 'User tidak ditemukan atau API Key tidak valid.');
        }

        if (! $user->isAktif()) {
            abort(403, 'Akun kamu dinonaktifkan. Hubungi pengurus masjid.');
        }

        // Validasi OTP dari cache berdasarkan user ID
        $cachedOtp = \Illuminate\Support\Facades\Cache::get('magic_otp_' . $user->id);

        if (! $cachedOtp || $cachedOtp !== $otp) {
            return back()->with('error', 'Kode OTP salah atau sudah kedaluwarsa.');
        }

        // Hapus OTP dari cache setelah berhasil digunakan
        \Illuminate\Support\Facades\Cache::forget('magic_otp_' . $user->id);

        // Login user secara aman
        Auth::login($user);

        // Redirect sesuai role — Super Admin → dashboard admin, Marbot → ranah
        // marbot. Jamaah (nomor tak terdaftar) tidak login; akses halaman publik.
        // Logic diekstrak ke User::dashboardRedirectPath() supaya dipakai
        // bersama oleh jalur login password (Auth\LoginController).
        $redirectTo = $user->dashboardRedirectPath();

        return redirect($redirectTo)->with('success', "Selamat datang, {$user->nama}! Login berhasil.");
    }

    // =========================================================================
    // 7. [FITUR KURBAN] Endpoint Distribusi, Validasi, & Tracking Kupon Kurban
    // =========================================================================

    /**
     * Endpoint AI / Panitia: Distribusikan Kupon Kurban ke Mustahik.
     *
     * Flow:
     *  - AI / Client memanggil endpoint ini dengan parameter kurban & masa berlaku
     *  - Simpan / ambil data Kurban
     *  - Ambil semua Mustahik terverifikasi dari database
     *  - Buat 1 kupon unik per penerima (anti duplicate dengan transaction + unique constraint)
     *  - Simpan kode kupon unik + expired_at
     *  - Mengembalikan daftar kupon dan payload pesan WhatsApp siap kirim ke nomor masing-masing Mustahik
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function distributeKurbanCoupons(Request $request)
    {
        $validated = $request->validate([
            'kurban_id'         => 'nullable|integer',
            'kurban_data'       => 'nullable|array',
            'kurban_data.jenis_hewan' => 'nullable|string|in:kambing,sapi',
            'kurban_data.tipe_paket'  => 'nullable|string',
            'kurban_data.nominal'     => 'nullable|numeric',
            'kurban_data.atas_nama'   => 'nullable|string|max:150',
            'kurban_data.opsi_daging' => 'nullable|string',
            'kurban_data.berat_bersih' => 'nullable|numeric|min:0',
            'masa_berlaku_hari' => 'nullable|integer|min:1',
            'expired_at'        => 'nullable|date',
            'mustahik_ids'      => 'nullable|array',
            'mustahik_ids.*'    => 'integer',
            'jemaah_ids'        => 'nullable|array',
            'jemaah_ids.*'      => 'integer',
            'sumber_penerima'   => 'nullable|string|in:mustahik,jemaah,semua',
            'force_regenerate'  => 'nullable|boolean',
        ]);

        try {
            $result = $this->kurbanDistribusiService->distributeCoupons($validated);

            return response()->json([
                'status'             => 'success',
                'message'            => $result['message'],
                'data'               => [
                    'kurban'             => $result['kurban'],
                    'total_penerima'     => $result['total_penerima'] ?? $result['total_kupon'],
                    'total_mustahik'     => $result['total_mustahik'],
                    'total_jemaah'       => $result['total_jemaah'] ?? 0,
                    'jatah_per_penerima_gram' => $result['jatah_per_penerima_gram'] ?? null,
                    'mode_jatah'         => $result['mode_jatah'] ?? 'rata',
                    'jatah_per_jiwa_gram' => $result['jatah_per_jiwa_gram'] ?? null,
                    'total_kupon'        => $result['total_kupon'],
                    'expired_at'         => $result['expired_at'] ?? null,
                    'kupon_list'         => $result['kupon_list'],
                    'whatsapp_broadcast' => $result['whatsapp_broadcast'],
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mendistribusikan kupon kurban: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint Validasi Kupon Kurban saat Mustahik datang mengambil daging.
     * Otomatis menganggap dan menandai HANGUS jika waktu sekarang > expired_at.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateKurbanCoupon(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $result = $this->kurbanDistribusiService->validateCoupon($validated['code']);

        if ($result['status'] === 'not_found') {
            return response()->json([
                'status'  => 'error',
                'valid'   => false,
                'message' => $result['message'],
            ], 404);
        }

        $httpStatus = $result['valid'] ? 200 : 422;

        return response()->json([
            'status'     => $result['valid'] ? 'success' : 'error',
            'valid'      => $result['valid'],
            'coupon_status' => $result['status'],
            'message'    => $result['message'],
            'data'       => $result['kupon'] ? [
                'id'         => $result['kupon']->id,
                'code'       => $result['kupon']->code,
                'status'     => $result['kupon']->status,
                'expired_at' => $result['kupon']->expired_at?->toIso8601String(),
                // Penerima seragam (mustahik ATAU jemaah mukim).
                'penerima'   => $result['penerima'] ?? $result['kupon']->penerima(),
                'mustahik'   => $result['kupon']->mustahik ? [
                    'id'         => $result['kupon']->mustahik->id,
                    'nama'       => $result['kupon']->mustahik->nama,
                    'kontak'     => $result['kupon']->mustahik->kontak,
                    'tanggungan' => $result['kupon']->mustahik->tanggungan,
                    'alamat'     => $result['kupon']->mustahik->alamat,
                ] : null,
                'kurban'     => $result['kupon']->kurban ? [
                    'id'            => $result['kupon']->kurban->id,
                    'tracking_code' => $result['kupon']->kurban->tracking_code,
                    'jenis_hewan'   => $result['kupon']->kurban->jenis_hewan,
                ] : null,
            ] : null,
        ], $httpStatus);
    }

    /**
     * Endpoint Klaim / Penukaran Kupon Kurban (Digunakan).
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function redeemKurbanCoupon(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $result = $this->kurbanDistribusiService->redeemCoupon($validated['code']);

        if ($result['status'] === 'not_found') {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'],
            ], 404);
        }

        if (!$result['valid']) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'status'  => 'success',
            'message' => $result['message'],
            'penerima' => $result['penerima'] ?? null,
            'data'    => $result['kupon'],
        ], 200);
    }

    /**
     * Endpoint Daftar Semua Kupon Kurban dengan status terkini.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getKurbanCoupons(Request $request)
    {
        $status = $request->query('status');

        $query = KurbanKupon::with(['mustahik', 'jemaah', 'kurban'])->orderBy('id', 'desc');

        if ($status === 'aktif') {
            $query->active();
        } elseif ($status === 'hangus') {
            $query->hangus();
        } elseif ($status === 'digunakan') {
            $query->where('status', 'digunakan');
        }

        $coupons = $query->get()->map(function ($kupon) {
            // Auto update status in memory/db if expired
            $kupon->checkAndUpdateStatus();
            return [
                'id'          => $kupon->id,
                'code'        => $kupon->code,
                'status'      => $kupon->status,
                'expired_at'  => $kupon->expired_at?->toIso8601String(),
                'is_expired'  => $kupon->isExpired(),
                'sent_at'     => $kupon->sent_at?->toIso8601String(),
                // Penerima seragam: mustahik ATAU jemaah mukim.
                'penerima'    => $kupon->penerima(),
                'mustahik'    => $kupon->mustahik ? [
                    'id'         => $kupon->mustahik->id,
                    'nama'       => $kupon->mustahik->nama,
                    'kontak'     => $kupon->mustahik->kontak,
                    'tanggungan' => $kupon->mustahik->tanggungan,
                ] : null,
                'kurban'      => $kupon->kurban ? [
                    'id'            => $kupon->kurban->id,
                    'tracking_code' => $kupon->kurban->tracking_code,
                    'jenis_hewan'   => $kupon->kurban->jenis_hewan,
                ] : null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'total'  => $coupons->count(),
            'data'   => $coupons,
        ], 200);
    }

    /**
     * Endpoint Rekapitulasi Program Kurban (Summary / Dashboard / Chatbot AI).
     *
     * Memberikan informasi komprehensif:
     * - Statistik hewan kurban & dana terkumpul
     * - Hasil kalkulasi pembagian daging (karkas, hak pekurban, sisa daging mustahik, jatah/jiwa)
     * - Statistik penerima mustahik & status kupon (aktif, digunakan, hangus)
     * - Template pesan WhatsApp siap kirim (`wa_reply`) untuk Hermes AI
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getKurbanSummary()
    {
        try {
            $summary = $this->kurbanDistribusiService->getKurbanSummary();

            return response()->json([
                'status'   => 'success',
                'message'  => 'Data rekapitulasi program kurban berhasil diambil.',
                'data'     => $summary,
                'wa_reply' => $summary['wa_reply'] ?? null,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengambil rekapitulasi kurban: ' . $e->getMessage(),
            ], 500);
        }
    }
/**
 * Pendaftaran Kurban via WhatsApp / AI
 */
    /**
     * FR-KAS-03 (bot WA): Export Excel laporan kas → kembalikan URL unduhan.
     * Dipakai bot WhatsApp supaya pengurus bisa minta laporan Excel langsung
     * dari chat (info kas publik, sama seperti laporan PDF).
     * Filter: ?period=monthly|yearly atau ?start_date=&end_date=YYYY-MM-DD
     */
    public function exportKasExcel(Request $request, KasExportService $export)
    {
        try {
            $period = $request->query('period');
            $startDate = $request->query('start_date');
            $endDate = $request->query('end_date');
            $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;
            $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;

            $riwayatKas = $export->transaksi($period, $startDate, $endDate, null, $tahun, $bulan);
            $ringkasan = $export->ringkasan($riwayatKas, (float) $this->kasService->hitungTotalSaldo());
            $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

            // Excel ASLI (.xlsx) sejak revisi 2026-09-17. `?format=xls` memaksa
            // berkas HTML-as-XLS lama (mis. bila ekstensi zip PHP mati).
            $xlsx = $request->query('format') === 'xls'
                ? null
                : $export->xlsx($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);

            if ($xlsx !== null) {
                $fileName = $export->simpan($xlsx, 'laporan-kas.xlsx');
                $format = 'xlsx';
                $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            } else {
                $html = $export->html($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);
                $fileName = $export->simpan($html, 'laporan-kas.xls');
                $format = 'xls';
                $mime = 'application/vnd.ms-excel';
            }

            // SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): sebelumnya
            // url('exports/'.$fileName) menunjuk berkas statis di public/exports
            // (predictable, tanpa auth, ikut ter-commit git). Sekarang
            // KasExportService::simpan() menulis ke storage/app/private dan di
            // sini kita bentuk signed URL berumur pendek (pola sama /login/magic).
            $basePublik = rtrim((string) (config('masjid.base_url') ?: config('app.url', 'http://localhost')), '/');
            if ($basePublik !== '') {
                $bagian = parse_url($basePublik) ?: [];
                URL::forceRootUrl($basePublik);
                if (! empty($bagian['scheme'])) {
                    URL::forceScheme($bagian['scheme']);
                }
            }

            $excelUrl = URL::temporarySignedRoute(
                'kas.export.download',
                now()->addMinutes(15),
                ['file' => $fileName]
            );

            return response()->json([
                'status'    => 'success',
                'excel_url' => $excelUrl,
                'format'    => $format,
                'mime'      => $mime,
                'data'      => [
                    'periode'           => $labelPeriode,
                    'jumlah_transaksi'  => $ringkasan['jumlah_transaksi'],
                    'total_pemasukan'   => $ringkasan['total_pemasukan'],
                    'total_pengeluaran' => $ringkasan['total_pengeluaran'],
                    'total_saldo'       => $ringkasan['total_saldo'],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membuat laporan Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unduh laporan kas (PDF/Excel) hasil exportKasPdf/exportKasExcel.
     *
     * SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): pengganti URL statis
     * public/exports/ yang bisa diunduh siapa pun tanpa auth. Middleware
     * `signed` (lihat routes/web.php) SUDAH memvalidasi signature + masa
     * berlaku SEBELUM masuk ke sini -- signature tidak valid/kedaluwarsa
     * ditolak 403 otomatis oleh framework (pola sama dengan /login/magic).
     * Nama berkas divalidasi lagi di sini (whitelist regex route + exists())
     * untuk jaga-jaga terhadap path traversal.
     */
    public function downloadKasExport(Request $request, string $file)
    {
        $path = 'exports/kas/' . $file;

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $mime = match (true) {
            str_ends_with($file, '.pdf') => 'application/pdf',
            str_ends_with($file, '.xlsx') => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'application/vnd.ms-excel',
        };

        $namaUnduh = 'laporan-kas.' . pathinfo($file, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $namaUnduh, [
            'Content-Type' => $mime,
        ]);
    }

    /**
     * FR-KRB-12 (revisi 2026-09-17): MUTASI slot sapi dari bot WhatsApp —
     * HANYA super_admin terverifikasi (middleware `kas.write.admin` di routes).
     * Meneruskan ke KurbanSlotService yang sama dengan panel admin.
     */
    public function slotAlokasi(Request $request)
    {
        $validated = $request->validate([
            'kelompok'      => 'nullable|string|max:50',
            'nama_shohibul' => 'required|string|max:150',
            'jumlah_slot'   => 'required|integer|min:1',
            'opsi_daging'   => 'nullable|in:sepertiga,paha,diserahkan',
            'kurban_id'     => 'nullable|integer|exists:kurban,id',
            'catatan'       => 'nullable|string|max:255',
        ]);

        return $this->jalankanSlotApi(
            fn () => app(KurbanSlotService::class)->alokasikan($validated),
            'Slot sapi berhasil ditempatkan',
            fn ($slot) => '' . $slot->nama_shohibul . ' — kelompok ' . $slot->kelompok
                . ' (slot #' . $slot->nomor_slot . ', ' . $slot->jumlah_slot . ' slot)'
        );
    }

    /** FR-KRB-12: subsidi sisa slot sapi (ditutup atas nama donatur/Hamba Allah). */
    public function slotSubsidi(Request $request)
    {
        $validated = $request->validate([
            'kelompok'     => 'required|string|max:50',
            'nama_donatur' => 'nullable|string|max:150',
            'catatan'      => 'nullable|string|max:255',
        ]);

        return $this->jalankanSlotApi(
            fn () => app(KurbanSlotService::class)->subsidi(
                $validated['kelompok'],
                ($validated['nama_donatur'] ?? null) ?: 'Hamba Allah',
                $validated['catatan'] ?? null
            ),
            'Sisa slot sapi berhasil disubsidi',
            fn ($slot) => 'Kelompok ' . $slot->kelompok . ' ditutup atas nama ' . $slot->nama_shohibul
        );
    }

    /** FR-KRB-12: konversi slot sapi → pendaftaran kambing. */
    public function slotKonversi(Request $request)
    {
        $validated = $request->validate([
            'kelompok'          => 'required|string|max:50',
            'jumlah_slot'       => 'required|integer|min:1',
            'slot_id'           => 'nullable|integer',
            'tipe_paket'        => 'nullable|in:standar,premium',
            'status_pembayaran' => 'nullable|in:belum_bayar,menunggu_verifikasi,lunas',
        ]);

        return $this->jalankanSlotApi(
            fn () => app(KurbanSlotService::class)->konversiKeKambing(
                $validated['kelompok'],
                (int) $validated['jumlah_slot'],
                $validated['slot_id'] ?? null,
                $validated['tipe_paket'] ?? 'standar',
                $validated['status_pembayaran'] ?? 'belum_bayar'
            ),
            'Slot sapi berhasil dikonversi menjadi pendaftaran kambing'
        );
    }

    /** FR-KRB-12: pindah / pecah slot antar kelompok sapi. */
    public function slotReshuffle(Request $request)
    {
        $validated = $request->validate([
            'kelompok_asal'   => 'required|string|max:50',
            'kelompok_tujuan' => 'required|string|max:50',
            'jumlah_slot'     => 'required|integer|min:1',
            'slot_id'         => 'nullable|integer',
        ]);

        return $this->jalankanSlotApi(
            fn () => app(KurbanSlotService::class)->reshuffle(
                $validated['kelompok_asal'],
                $validated['kelompok_tujuan'],
                (int) $validated['jumlah_slot'],
                $validated['slot_id'] ?? null
            ),
            'Slot sapi berhasil dipindahkan'
        );
    }

    /** Bungkus aksi KurbanSlotService → JSON + wa_reply (dipakai bot WhatsApp). */
    protected function jalankanSlotApi(callable $aksi, string $pesanSukses, ?callable $detail = null)
    {
        try {
            $hasil = $aksi();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        $detailText = $detail ? $detail($hasil) : null;

        return response()->json([
            'status'   => 'success',
            'message'  => $pesanSukses . '.',
            'data'     => $hasil,
            'wa_reply' => '*' . $pesanSukses . '*'
                . ($detailText ? "\n\n" . $detailText : '')
                . "\n\nRingkasan slot terbaru: " . url('/ui/kurban/slot-sapi'),
        ]);
    }

    /**
     * Cek peran user by kontak — dipakai bot WhatsApp (FR-WA-01 revisi).
     * Dikembalikan dari HEAD karena hilang saat merge branch qurban.
     *
     * SECURITY FIX (2026-10-14): endpoint ini sebelumnya JUGA menerima
     * parameter `nama` dengan pencarian LIKE parsial TANPA autentikasi sama
     * sekali -- siapa pun di internet bisa panggil `?nama=a` dan dapat
     * nama+nomor HP+role+status akun siapa pun yang namanya mengandung huruf
     * itu (termasuk nomor super_admin), persis pola kebocoran yang sama
     * seperti insiden `/v1/masjid/kurban/coupons` yang sudah pernah
     * diperbaiki (lihat komentar di routes/api_mcp/04_kurban.php). Dibuktikan
     * nyata saat audit: `GET /api/v1/masjid/user-role?nama=a` membalas data
     * lengkap super_admin tanpa header/kunci apa pun. Jalur `nama` dihapus
     * total (tidak ada fitur bot yang pernah memakainya -- dkm_cek_peran
     * HANYA pernah kirim `kontak`). Jalur `kontak` TETAP ada (perlu untuk
     * deteksi peran sebelum role diketahui, tidak bisa digerbangi admin-key
     * karena circular), tapi sekarang dibatasi `throttle:20,1` di rute + log
     * setiap pemanggilan untuk jejak audit kalau ada percobaan brute-force
     * nomor.
     */
    public function userRole(Request $request)
    {
        try {
            $kontak = $request->has('kontak')
                ? preg_replace('/\D/', '', (string) $request->kontak) ?? ''
                : '';

            if ($kontak !== '' && str_starts_with($kontak, '0')) {
                $kontak = '62' . substr($kontak, 1);
            }

            if ($kontak === '') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Parameter kontak wajib diisi.',
                ], 422);
            }

            \Illuminate\Support\Facades\Log::info('[UserRole] Dicek.', [
                'ip' => $request->ip(),
                'kontak' => $kontak,
            ]);

            $user = User::where('kontak', $kontak)->first();

            if (! $user) {
                return response()->json([
                    'status' => 'success',
                    'data'   => [
                        'kontak' => $kontak,
                        'role'   => null,
                        'is_super_admin' => false,
                        'terdaftar' => false,
                    ],
                ], 200);
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'kontak'         => $user->kontak,
                    'nama'           => $user->nama,
                    'role'           => $user->role,
                    'is_super_admin' => $user->hasRole('super_admin'),
                    'status'         => $user->status,
                    'terdaftar'      => true,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal cek peran user: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Status master switch integrasi WhatsApp (FR-ADM-02) — dipanggil BOT
     * sebelum menjawab topik info. Dikembalikan dari HEAD karena hilang saat
     * merge branch qurban.
     */
    public function whatsappStatus()
    {
        $cfg = app(IntegrationConfigService::class);
        $aktif = (bool) $cfg->get(IntegrationConfigService::KEY_WA_AKTIF, true);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'aktif'          => $aktif,
                'layanan'        => $aktif ? 'aktif' : 'nonaktif',
                'blokir_untuk'   => (string) $cfg->get(IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, 'jemaah_saja'),
                'pesan_nonaktif' => IntegrationConfigService::PESAN_NONAKTIF,
            ],
        ]);
    }

    /**
     * Kode unik yang SEDANG AKTIF (transaksi pending, belum diverifikasi)
     * milik satu nomor WhatsApp — HANYA dipakai bridge Node.js untuk
     * menyaring teks balasan AI sebelum terkirim ke jemaah (2026-10-15,
     * owner minta kode unik jangan pernah tampak ke publik, tapi logika
     * pencocokan transaksi TETAP pakai kode unik -- lihat keputusan di
     * skill dkm-hub bagian "kode unik vs pencocokan nomor WA"). Publik,
     * tanpa auth (sama kelasnya dengan whatsapp-status/user-role: info yang
     * memang harus bisa dibaca sebelum role pemanggil diketahui), TAPI
     * hanya membalas daftar kode untuk SATU nomor spesifik yang diminta,
     * bukan data transaksi/nominal/jenis apa pun -- tidak ada PII yang bocor
     * selain angka kode itu sendiri (yang memang tidak rahasia, cuma tidak
     * boleh TAMPIL di percakapan).
     */
    public function kodeUnikAktif(Request $request)
    {
        $kontak = preg_replace('/\D/', '', (string) $request->query('kontak', ''));
        if ($kontak === '') {
            return response()->json(['status' => 'success', 'data' => ['kode_unik_aktif' => []]]);
        }
        if (str_starts_with($kontak, '0')) {
            $kontak = '62'.substr($kontak, 1);
        }

        $kode = \App\Models\TransaksiTransfer::where('kontak_pengaju', $kontak)
            ->where('status_verifikasi', 'pending')
            ->whereNotNull('kode_unik')
            ->pluck('kode_unik')
            ->filter()
            ->values();

        return response()->json(['status' => 'success', 'data' => ['kode_unik_aktif' => $kode]]);
    }

    // F0 (2026-09-29): method `registerKurban()` DIHAPUS — dead code. Rutenya
    // (`POST /api/v1/masjid/kurban/register`) sudah dibuang dan tidak ada
    // pemanggil; pendaftaran publik memakai `POST /api/kurban/pendaftaran`
    // (KurbanController::store) di routes/web.php.
}