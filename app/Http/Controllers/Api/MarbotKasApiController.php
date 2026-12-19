<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KasAuditLog;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Kurban;
use App\Models\Mustahik;
use App\Models\User;
use App\Models\Zakat;
use App\Services\KasService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FR-WA-05 (revisi 2026-09-17): KAS TUNAI dari chat WhatsApp.
 *
 * Website marbot memperbolehkan CRUD transaksi pada dompet TUNAI saja
 * (`/ui/kas-tunai`) dan pencatatan zakat/infak TATAP MUKA — uang tunai maupun
 * beras (`/ui/zakat/tatap-muka`). Endpoint di sini memberi kemampuan yang SAMA
 * lewat chat, dengan batas yang sama:
 *
 *  - Caller WAJIB super_admin ATAU marbot terdaftar (middleware `kas.write.tunai`,
 *    X-Admin-Key + X-Caller-Kontak dari konteks chat).
 *  - Dompet SELALU dipaksa ke dompet TUNAI (KasDompet::dompetTunai()). Marbot
 *    dilarang menyentuh dompet bank/rekening, kas transfer, atau verifikasi.
 *  - Marbot hanya boleh UBAH/HAPUS transaksi yang dompetnya tunai.
 */
class MarbotKasApiController extends Controller
{
    public function __construct(protected KasService $kasService)
    {
    }

    /** GET /api/v1/masjid/kas/tunai — saldo + riwayat dompet tunai. */
    public function index(Request $request): JsonResponse
    {
        $dompet = KasDompet::dompetTunai();

        $query = KasTransaksi::where('dompet_id', $dompet->id)->orderBy('tanggal', 'desc')->orderBy('id', 'desc');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal', [$request->query('start_date'), $request->query('end_date')]);
        }

        // UAT 2026-09-28: marbot minta "jumlah uang kas tunai" harus langsung dapat
        // TOTAL pemasukan & pengeluaran (bukan campur dengan transfer/bank).
        $periodeMulai = $request->query('start_date') ?: now()->startOfMonth()->toDateString();
        $periodeSelesai = $request->query('end_date') ?: now()->endOfMonth()->toDateString();

        $agregat = KasTransaksi::where('dompet_id', $dompet->id)
            ->whereBetween('tanggal', [$periodeMulai, $periodeSelesai])
            ->selectRaw("
                SUM(CASE WHEN tipe = 'pemasukan' THEN nominal ELSE 0 END) as masuk,
                SUM(CASE WHEN tipe = 'pengeluaran' THEN nominal ELSE 0 END) as keluar,
                COUNT(*) as jumlah
            ")
            ->first();

        $limit = max(1, min((int) $request->query('limit', 30), 200));
        $riwayat = $query->limit($limit)->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'dompet'      => $dompet->nama_dompet,
                'saldo_tunai' => (float) $dompet->saldo,
                'periode'     => ['mulai' => $periodeMulai, 'selesai' => $periodeSelesai],
                'pemasukan'   => (float) ($agregat->masuk ?? 0),
                'pengeluaran' => (float) ($agregat->keluar ?? 0),
                'jumlah_transaksi_periode' => (int) ($agregat->jumlah ?? 0),
                'total'       => $riwayat->count(),
                'riwayat'     => $riwayat->map(fn (KasTransaksi $t) => $this->ringkas($t))->values(),
            ],
        ]);
    }

    /** POST /api/v1/masjid/kas/tunai — catat transaksi tunai (super_admin/marbot). */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // before_or_equal:today = samakan dengan halaman /ui/kas-tunai
            // (temuan UAT 2026-09-17: endpoint chat dulu menerima tanggal masa depan).
            'tanggal'    => 'required|date|before_or_equal:today',
            'tipe'       => 'nullable|in:pemasukan,pengeluaran',
            'kategori'   => 'nullable|in:pemasukan,pengeluaran',
            'nominal'    => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
            'akun_id'    => 'nullable|exists:kas_akuns,id',
            'lampiran_nota_url' => 'nullable|string|max:255',
            // Poin 2 (2026-09-17): penanda 'infak_jumat' supaya entri ini ikut
            // terhitung di rekap infak Jumat mingguan (dihitung otomatis).
            'penanda'    => ['nullable', 'in:' . \App\Services\InfakJumatService::PENANDA . ',umum'],
        ], [
            'nominal.required'    => 'Nominal wajib diisi.',
            'nominal.min'         => 'Nominal harus lebih dari 0.',
            'keterangan.required' => 'Keterangan transaksi wajib diisi.',
        ]);

        $tipe = strtolower($validated['tipe'] ?? $validated['kategori'] ?? 'pemasukan');
        $dompet = KasDompet::dompetTunai();
        $userId = $this->callerId($request);

        // Cegah saldo kas tunai jadi negatif (revisi 2026-10-16, laporan owner):
        // pengeluaran lewat chat WhatsApp juga tidak boleh melebihi saldo.
        if ($tipe === 'pengeluaran') {
            $pesan = $this->kasService->pesanJikaPengeluaranMelebihiSaldo($dompet->id, (float) $validated['nominal']);
            if ($pesan) {
                return response()->json([
                    'status'   => 'error',
                    'message'  => $pesan,
                    'wa_reply' => $pesan,
                ], 422);
            }
        }

        $transaksi = KasTransaksi::create([
            'dompet_id'          => $dompet->id,
            'akun_id'            => $validated['akun_id'] ?? null,
            'tanggal'            => $validated['tanggal'],
            'kategori'           => $tipe,
            'tipe'               => $tipe,
            'nominal'            => $validated['nominal'],
            'keterangan'         => $validated['keterangan'],
            'sumber'             => 'marbot_chat',
            'penanda'            => ($validated['penanda'] ?? null) === \App\Services\InfakJumatService::PENANDA
                ? \App\Services\InfakJumatService::PENANDA
                : null,
            'status_audit'       => 'normal',
            'lampiran_nota_url'  => $validated['lampiran_nota_url'] ?? null,
            'created_by'         => $userId,
        ]);

        // Rekap infak Jumat ikut disegarkan bila entri ini ditandai infak Jumat.
        app(\App\Services\InfakJumatService::class)->setelahKasBerubah(null, $validated['tanggal']);

        KasAuditLog::create([
            'kas_transaksi_id' => $transaksi->id,
            'aksi'             => 'created',
            'keterangan_log'   => 'Transaksi kas tunai dicatat dari chat WhatsApp.',
            'dilakukan_oleh'   => $userId,
        ]);

        $emoji = $tipe === 'pemasukan' ? '' : '';

        return response()->json([
            'status'   => 'success',
            'message'  => 'Transaksi kas tunai berhasil dicatat.',
            'data'     => $this->ringkas($transaksi->fresh()),
            'wa_reply' => "*Kas tunai tercatat*\n\n"
                . "{$emoji} " . ucfirst($tipe) . ': Rp ' . number_format((float) $transaksi->nominal, 0, ',', '.') . "\n"
                . "{$transaksi->keterangan}\n"
                . Carbon::parse($transaksi->tanggal)->translatedFormat('d F Y') . "\n"
                . "Dompet: {$dompet->nama_dompet}\n\n"
                . 'Saldo kas tunai sekarang: *Rp ' . number_format((float) $dompet->fresh()->saldo, 0, ',', '.') . '*',
        ], 201);
    }

    /** PUT /api/v1/masjid/kas/tunai/{id} — ubah transaksi tunai. */
    public function update(Request $request, $id): JsonResponse
    {
        $transaksi = KasTransaksi::find($id);

        if (! $transaksi) {
            return response()->json(['status' => 'error', 'message' => "Transaksi kas #{$id} tidak ditemukan."], 404);
        }

        if (! $this->bolehSentuh($request, $transaksi)) {
            return $this->tolakNontunai();
        }

        $validated = $request->validate([
            'tanggal'    => 'nullable|date|before_or_equal:today',
            'tipe'       => 'nullable|in:pemasukan,pengeluaran',
            'nominal'    => 'nullable|numeric|min:1',
            'keterangan' => 'nullable|string|max:255',
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $isi = array_filter($validated, fn ($v) => $v !== null);

        if (isset($isi['tipe'])) {
            $isi['tipe'] = strtolower($isi['tipe']);
            $isi['kategori'] = $isi['tipe'];
        }

        // Cegah saldo kas tunai jadi negatif akibat UPDATE (revisi 2026-10-16,
        // laporan owner): pakai nilai baru kalau dikirim, atau nilai lama kalau tidak.
        $tipeFinal = strtolower($isi['tipe'] ?? $transaksi->tipe);
        if ($tipeFinal === 'pengeluaran') {
            $nominalFinal = (float) ($isi['nominal'] ?? $transaksi->nominal);
            $pesan = $this->kasService->pesanJikaPengeluaranMelebihiSaldo(
                (int) $transaksi->dompet_id,
                $nominalFinal,
                (int) $transaksi->id
            );
            if ($pesan) {
                return response()->json([
                    'status'   => 'error',
                    'message'  => $pesan,
                    'wa_reply' => $pesan,
                ], 422);
            }
        }

        $tanggalLama = $transaksi->tanggal instanceof \Carbon\Carbon
            ? $transaksi->tanggal->toDateString()
            : (string) $transaksi->tanggal;

        $transaksi->fill($isi)->save();

        // Tanggal/nominal berubah → rekap infak (tanggal lama & baru) dihitung ulang.
        app(\App\Services\InfakJumatService::class)->setelahKasBerubah($tanggalLama, $validated['tanggal'] ?? null);

        KasAuditLog::create([
            'kas_transaksi_id' => $transaksi->id,
            'aksi'             => 'updated',
            'keterangan_log'   => 'Transaksi kas tunai diubah dari chat WhatsApp.',
            'dilakukan_oleh'   => $this->callerId($request),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Transaksi kas tunai berhasil diperbarui.',
            'data'     => $this->ringkas($transaksi->fresh()),
            'wa_reply' => "*Kas tunai diperbarui*\n\n"
                . 'Rp ' . number_format((float) $transaksi->nominal, 0, ',', '.') . " ({$transaksi->tipe})\n"
                . "{$transaksi->keterangan}\n"
                . Carbon::parse($transaksi->tanggal)->translatedFormat('d F Y'),
        ]);
    }

    /** DELETE /api/v1/masjid/kas/tunai/{id} — hapus transaksi tunai. */
    public function destroy(Request $request, $id): JsonResponse
    {
        $transaksi = KasTransaksi::find($id);

        if (! $transaksi) {
            return response()->json(['status' => 'error', 'message' => "Transaksi kas #{$id} tidak ditemukan."], 404);
        }

        if (! $this->bolehSentuh($request, $transaksi)) {
            return $this->tolakNontunai();
        }

        $keterangan = $transaksi->keterangan;
        $nominal = (float) $transaksi->nominal;
        $tanggal = $transaksi->tanggal instanceof \Carbon\Carbon
            ? $transaksi->tanggal->toDateString()
            : (string) $transaksi->tanggal;
        $dompet = KasDompet::dompetTunai();

        // BUG audit bot 2026-09-17: baris rekap infak Jumat yang menempel ke
        // transaksi ini dulu membuat penghapusan GAGAL (FK RESTRICT → 500).
        // Tautan dilepas lebih dulu, lalu rekap dihitung ulang setelah hapus.
        $infakService = app(\App\Services\InfakJumatService::class);
        $infakService->lepasTautan((int) $transaksi->id);

        $transaksi->delete();

        $infakService->setelahKasBerubah($tanggal);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Transaksi kas tunai berhasil dihapus.',
            'data'     => ['id' => (int) $id],
            'wa_reply' => "*Transaksi kas tunai dihapus*\n\n"
                . 'Rp ' . number_format($nominal, 0, ',', '.') . "\n"
                . "{$keterangan}\n\n"
                . 'Saldo kas tunai sekarang: *Rp ' . number_format((float) $dompet->fresh()->saldo, 0, ',', '.') . '*',
        ]);
    }

    /**
     * POST /api/v1/masjid/zakat/tatap-muka — zakat/infak TATAP MUKA (tunai/beras).
     * Sama seperti `/ui/zakat/tatap-muka`: default status `menunggu` (uang belum
     * masuk kas), dan HANYA saat `terverifikasi` uang tunai masuk kas dompet tunai.
     */
    public function zakatTatapMuka(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis'              => 'required|in:fitrah,maal,infak',
            'nama_jiwa_keluarga' => 'required|string|max:150',
            'alamat'             => 'nullable|string|max:500',
            'nominal'            => 'nullable|numeric|min:0',
            'berat_beras_kg'     => 'nullable|numeric|min:0',
            'harga_beras_per_kg' => 'nullable|numeric|min:0',
            'tanggal'            => 'required|date',
            'status_verifikasi'  => 'nullable|in:menunggu,terverifikasi',
        ], [
            'jenis.in' => 'Jenis harus salah satu: fitrah, maal, atau infak.',
        ]);

        $status = $validated['status_verifikasi'] ?? 'menunggu';
        $nominal = (float) ($validated['nominal'] ?? 0);
        $userId = $this->callerId($request);

        // Valuasi beras (2026-09-23): marbot boleh mencatat nilai beras muzakki
        // (mis. beras premium Rp 20.000/kg) — nilai = harga × berat.
        $hargaBeras = (float) ($validated['harga_beras_per_kg'] ?? 0);
        $beratBeras = (float) ($validated['berat_beras_kg'] ?? 0);
        $nilaiBeras = ($hargaBeras > 0 && $beratBeras > 0) ? round($hargaBeras * $beratBeras, 2) : null;

        $zakat = Zakat::create([
            'jenis'              => $validated['jenis'],
            'nama_jiwa_keluarga' => $validated['nama_jiwa_keluarga'],
            'alamat'             => $validated['alamat'] ?? '-',
            'nominal'            => $nominal,
            'berat_beras_kg'     => $validated['berat_beras_kg'] ?? null,
            'harga_beras_per_kg' => $hargaBeras > 0 ? $hargaBeras : null,
            'nilai_beras'        => $nilaiBeras,
            'tanggal'            => $validated['tanggal'],
            'created_by'         => $userId,
            'status_verifikasi'  => $status,
        ]);

        // Catatan: beras (zakat fitrah) tidak berbentuk uang → tidak masuk kas,
        // cukup tercatat di data zakat (sama seperti halaman web marbot).
        if ($status === 'terverifikasi' && $nominal > 0) {
            $this->kasService->autoEntry(
                $validated['tanggal'],
                $nominal,
                'Penerimaan Zakat/Infak ' . ucfirst($validated['jenis']) . ' Tunai dari ' . $validated['nama_jiwa_keluarga'],
                'zakat_tatapmuka',
                $userId,
                'pemasukan',
                KasDompet::dompetTunai()->id
            );
        }

        $dompet = KasDompet::dompetTunai();
        $rincian = '' . $zakat->nama_jiwa_keluarga . "\n"
            . ucfirst($validated['jenis']) . "\n"
            . ($nominal > 0 ? 'Rp ' . number_format($nominal, 0, ',', '.') . "\n" : '')
            . (! empty($validated['berat_beras_kg']) ? '' . $validated['berat_beras_kg'] . " kg beras\n" : '')
            . ($nilaiBeras ? 'Nilai beras: Rp ' . number_format($nilaiBeras, 0, ',', '.')
                . ' (Rp ' . number_format($hargaBeras, 0, ',', '.') . "/kg)\n" : '');

        if ($status === 'terverifikasi') {
            $waReply = "*Zakat/Infak tunai tercatat & langsung masuk kas*\n\n" . $rincian
                . "\nMasuk ke: {$dompet->nama_dompet}"
                . "\nSaldo kas tunai: *Rp " . number_format((float) $dompet->fresh()->saldo, 0, ',', '.') . '*';
        } else {
            $waReply = "*Zakat/Infak tunai tercatat (menunggu verifikasi)*\n\n" . $rincian
                . "\nUang/beras belum masuk kas sampai diverifikasi pengurus di halaman Tatap Muka.";
        }

        return response()->json([
            'status'   => 'success',
            'message'  => $status === 'terverifikasi'
                ? 'Zakat/infak tunai tercatat dan langsung masuk kas dompet tunai.'
                : 'Zakat/infak tunai tercatat dengan status menunggu verifikasi.',
            'data'     => [
                'id'                => $zakat->id,
                'jenis'             => $zakat->jenis,
                'nama'              => $zakat->nama_jiwa_keluarga,
                'nominal'           => $nominal,
                'berat_beras_kg'    => $zakat->berat_beras_kg,
                'harga_beras_per_kg' => $zakat->harga_beras_per_kg,
                'nilai_beras'       => $zakat->nilai_beras,
                'status_verifikasi' => $zakat->status_verifikasi,
            ],
            'wa_reply' => $waReply,
        ], 201);
    }

    // ------------------------------------------------------------------
    // BACA (super_admin & marbot) — kebutuhan posko/marbot, temuan UAT 2026-09-28
    // ------------------------------------------------------------------

    /**
     * GET /api/v1/masjid/marbot/zakat-tatap-muka
     * Daftar penerimaan + status verifikasi zakat/infak TATAP MUKA.
     * Sebelumnya marbot tidak punya jalur baca sama sekali sehingga bot menjawab
     * "itu ranah pengurus" — padahal marbot yang mencatat di masjid.
     */
    public function zakatTatapMukaIndex(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->query('limit', 30), 200));
        $status = $request->query('status');

        $base = Zakat::query();

        if (in_array($status, ['menunggu', 'terverifikasi'], true)) {
            $base->where('status_verifikasi', $status);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $base->whereBetween('tanggal', [$request->query('start_date'), $request->query('end_date')]);
        }

        $r = (clone $base)->selectRaw("
            COUNT(*) as jumlah,
            SUM(CASE WHEN status_verifikasi = 'menunggu' THEN 1 ELSE 0 END) as jml_menunggu,
            SUM(CASE WHEN status_verifikasi = 'terverifikasi' THEN 1 ELSE 0 END) as jml_terverifikasi,
            SUM(CASE WHEN status_verifikasi = 'menunggu' THEN nominal ELSE 0 END) as nominal_menunggu,
            SUM(CASE WHEN status_verifikasi = 'terverifikasi' THEN nominal ELSE 0 END) as nominal_terverifikasi,
            SUM(COALESCE(berat_beras_kg, 0)) as berat_beras_kg
        ")->first();

        $daftar = (clone $base)->orderByDesc('tanggal')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Zakat $z) => [
                'id'                => $z->id,
                'tanggal'           => optional($z->tanggal)->format('Y-m-d') ?? (string) $z->tanggal,
                'nama'              => $z->nama_jiwa_keluarga,
                'jenis'             => $z->jenis,
                'nominal'           => (float) $z->nominal,
                'berat_beras_kg'    => (float) ($z->berat_beras_kg ?? 0),
                'nilai_beras'       => (float) ($z->nilai_beras ?? 0),
                'status_verifikasi' => $z->status_verifikasi,
            ])->values();

        $ringkasan = [
            'jumlah'               => (int) ($r->jumlah ?? 0),
            'menunggu'             => (int) ($r->jml_menunggu ?? 0),
            'terverifikasi'        => (int) ($r->jml_terverifikasi ?? 0),
            'nominal_menunggu'     => (float) ($r->nominal_menunggu ?? 0),
            'nominal_terverifikasi' => (float) ($r->nominal_terverifikasi ?? 0),
            'berat_beras_kg'       => (float) ($r->berat_beras_kg ?? 0),
        ];

        $wa = $ringkasan['jumlah'] === 0
            ? "Belum ada catatan zakat/infak tatap muka" . ($status ? " dengan status *{$status}*" : '') . ""
            : "*Zakat/infak tatap muka* — total {$ringkasan['jumlah']} catatan\n"
                . "Menunggu verifikasi: {$ringkasan['menunggu']} (Rp " . number_format($ringkasan['nominal_menunggu'], 0, ',', '.') . ")\n"
                . "Terverifikasi: {$ringkasan['terverifikasi']} (Rp " . number_format($ringkasan['nominal_terverifikasi'], 0, ',', '.') . ")\n"
                . ($ringkasan['berat_beras_kg'] > 0 ? 'Beras tercatat: ' . $ringkasan['berat_beras_kg'] . " kg\n" : '')
                . "\n" . $daftar->take(10)->map(fn ($z) => '• ' . $z['tanggal'] . ' · ' . $z['nama'] . ' · '
                    . ucfirst($z['jenis']) . ' · Rp ' . number_format($z['nominal'], 0, ',', '.')
                    . ($z['status_verifikasi'] === 'terverifikasi' ? '' : ''))->implode("\n");

        return response()->json([
            'status'   => 'success',
            'message'  => 'Daftar zakat/infak tatap muka.',
            'data'     => ['ringkasan' => $ringkasan, 'daftar' => $daftar],
            'wa_reply' => $wa,
        ]);
    }

    /**
     * GET /api/v1/masjid/marbot/kurban
     * Daftar SELURUH pendaftar kurban (semua status pembayaran) + catatan khusus
     * (opsi daging / organ) supaya marbot bisa menindaklanjuti di lapangan.
     */
    public function kurbanIndex(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->query('limit', 40), 200));

        $query = Kurban::query();

        if ($request->boolean('khusus')) {
            // "diserahkan" = pilihan standar (tanpa permintaan khusus).
            $query->where(function ($q) {
                $q->where(function ($x) {
                    $x->whereNotNull('organ_detail')->where('organ_detail', '<>', '');
                })->orWhere(function ($x) {
                    $x->whereNotNull('opsi_daging')->whereIn('opsi_daging', ['sepertiga', 'paha']);
                });
            });
        }
        if ($request->boolean('belum_lunas')) {
            $query->where('status_pembayaran', '<>', 'lunas');
        }

        $r = (clone $query)->selectRaw("
            COUNT(*) as jumlah,
            SUM(CASE WHEN status_pembayaran = 'lunas' THEN 1 ELSE 0 END) as lunas,
            SUM(CASE WHEN status_pembayaran <> 'lunas' OR status_pembayaran IS NULL THEN 1 ELSE 0 END) as belum,
            SUM(nominal) as nominal
        ")->first();

        $daftar = (clone $query)->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Kurban $k) => [
                'id'                => $k->id,
                'tracking_code'     => $k->tracking_code,
                'atas_nama'         => $k->atas_nama,
                'jenis_hewan'       => $k->jenis_hewan,
                'tipe_paket'        => $k->tipe_paket,
                'nominal'           => (float) $k->nominal,
                'status_pembayaran' => $k->status_pembayaran,
                'payment_method'    => $k->payment_method,
                'status'            => $k->status,
                'nomor_kelompok'    => $k->nomor_kelompok,
                'opsi_daging'       => $k->opsi_daging,
                'organ_detail'      => $k->organ_detail,
                'nomor_whatsapp'    => $k->nomor_whatsapp,
            ])->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar pendaftar kurban.',
            'data'    => [
                'ringkasan' => [
                    'jumlah'       => (int) ($r->jumlah ?? 0),
                    'lunas'        => (int) ($r->lunas ?? 0),
                    'belum_lunas'  => (int) ($r->belum ?? 0),
                    'total_nominal' => (float) ($r->nominal ?? 0),
                ],
                'daftar' => $daftar,
            ],
        ]);
    }

    /**
     * GET /api/v1/masjid/marbot/mustahik
     * Daftar mustahik untuk keperluan distribusi kupon oleh marbot.
     * Data KONTAK sengaja TIDAK dikirim (privasi) — cukup nama, kategori, alamat,
     * dan status penerimaan kupon.
     */
    public function mustahikIndex(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $q = trim((string) $request->query('q', ''));

        $query = Mustahik::query()->with('kategoriMustahik');
        if ($q !== '') {
            $query->where('nama', 'like', '%' . $q . '%');
        }

        $daftar = $query->orderBy('nama')->limit($limit)->get()
            ->map(fn (Mustahik $m) => [
                'id'        => $m->id,
                'nama'      => $m->nama,
                'kategori'  => $m->kategoriMustahik?->nama ?? ($m->getAttributes()['kategori'] ?? '-'),
                'alamat'    => $m->alamat,
                'status_kupon' => $m->status_penerimaan_kupon,
            ])->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar mustahik (tanpa data kontak).',
            'data'    => ['total' => $daftar->count(), 'daftar' => $daftar],
        ]);
    }

    /**
     * GET /api/v1/masjid/marbot/agenda
     * SEMUA agenda/kegiatan (termasuk yang sudah lewat) — marbot butuh daftar utuh,
     * bukan hanya agenda terdekat.
     */
    public function agendaIndex(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->query('limit', 50), 200));

        $daftar = Event::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Event $e) => [
                'id'              => $e->id,
                'nama'            => $e->nama,
                'jenis'           => $e->jenis,
                'tanggal_mulai'   => optional($e->tanggal_mulai)->format('Y-m-d'),
                'tanggal_selesai' => optional($e->tanggal_selesai)->format('Y-m-d'),
                'lokasi'          => $e->lokasi,
                'status'          => $e->status,
                'sudah_lewat'     => optional($e->tanggal_selesai ?? $e->tanggal_mulai)?->isPast() ?? false,
            ])->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar seluruh agenda/kegiatan.',
            'data'    => ['total' => $daftar->count(), 'daftar' => $daftar],
        ]);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /** Marbot hanya boleh menyentuh transaksi dompet tunai. */
    protected function bolehSentuh(Request $request, KasTransaksi $transaksi): bool
    {
        return $this->isSuperAdmin($request) || $transaksi->isTunai();
    }

    /** True bila caller adalah super_admin (boleh lintas dompet). */
    protected function isSuperAdmin(Request $request): bool
    {
        $user = $this->caller($request);

        return $user ? $user->hasRole('super_admin') : false;
    }

    protected function caller(Request $request): ?User
    {
        $kontak = preg_replace('/\D+/', '', (string) $request->header('X-Caller-Kontak', '')) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        return $kontak === '' ? null : User::where('kontak', $kontak)->first();
    }

    protected function callerId(Request $request): int
    {
        return (int) ($this->caller($request)?->id ?? auth()->id() ?? 1);
    }

    protected function tolakNontunai(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Transaksi itu bukan kas tunai. Marbot hanya boleh mengelola transaksi dompet tunai / infak Jumatan.',
        ], 403);
    }

    protected function ringkas(KasTransaksi $t): array
    {
        return [
            'id'         => $t->id,
            'tanggal'    => optional($t->tanggal)->format('Y-m-d') ?? (string) $t->tanggal,
            'tipe'       => $t->tipe,
            'nominal'    => (float) $t->nominal,
            'keterangan' => $t->keterangan,
            'dompet_id'  => (int) $t->dompet_id,
            'sumber'     => $t->sumber,
        ];
    }
}
