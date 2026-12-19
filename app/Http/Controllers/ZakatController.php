<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransaksiTransfer;
use App\Models\Zakat;
use App\Models\AuditTrail;
use App\Services\VerifikasiTransferService;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class ZakatController extends Controller
{
    protected $verifikasiService;

    public function __construct(VerifikasiTransferService $verifikasiService)
    {
        $this->verifikasiService = $verifikasiService;
    }

    /**
     * FR-ZKT-08: Menampilkan Halaman Form Pembayaran Zakat / Infak
     */
    public function create()
    {
        $nisabGram = \App\Models\Setting::get('zakat_maal_nisab_gram', 85);
        $hargaEmasPerGram = \App\Models\Setting::get('zakat_maal_harga_emas_per_gram', 1000000);
        $persentaseZakat = \App\Models\Setting::get('zakat_maal_persentase', 2.5);

        $nisabRupiah = $nisabGram * $hargaEmasPerGram;

        $periodService = app(\App\Services\ZakatFitrahPeriodService::class);
        $fitrahPeriod = $periodService->getPeriodInfo();

        return view('public.zakat.create', compact('nisabGram', 'hargaEmasPerGram', 'persentaseZakat', 'nisabRupiah', 'fitrahPeriod'));
    }

    /**
     * Rekening tujuan pengajuan transfer (FR-ZKT-03).
     */
    protected function rekeningUntukPengajuan(): ?object
    {
        // Rekening RESMI mengikuti Pengaturan Sistem (`masjid.rekening_no`) supaya
        // halaman zakat tidak salah menunjuk rekening lain saat ada >1 dompet rekening.
        $nomorResmi = trim((string) \App\Models\Setting::get('masjid.rekening_no', ''));

        if ($nomorResmi !== '') {
            $resmi = \App\Models\KasDompet::where('tipe_akun', 'rekening')
                ->where('is_active', true)
                ->where('nomor_rekening', $nomorResmi)
                ->orderBy('id')
                ->first();

            if ($resmi) {
                return $resmi;
            }
        }

        $dompet = \App\Models\KasDompet::where('tipe_akun', 'rekening')
            ->where('is_active', true)
            ->first();

        if ($dompet && ! empty($dompet->nomor_rekening)) {
            return $dompet;
        }

        $rek = config('masjid.rekening');
        if (empty($rek) || empty($rek['nomor'])) {
            return null;
        }

        return (object) [
            'nama_dompet'        => $rek['bank'],
            'nomor_rekening'     => $rek['nomor'],
            'atas_nama'          => $rek['atas_nama'],
            'formatted_rekening' => $rek['bank'].' - '.$rek['nomor'].' (a.n. '.$rek['atas_nama'].')',
        ];
    }

    /**
     * Helper privat untuk konversi jenis input ke Enum Database MySQL secara konsisten
     */
    private function mapJenisToEnum(?string $jenisInput): string
    {
        // #80: kosakata TERSIMPAN = nilai pendek ('fitrah'|'maal'|'infak'|'sedekah'),
        // sejalan dengan panel admin (AdminZakatController), halaman/API marbot,
        // dan SOUL bot. Sebelumnya jalur publik menyimpan 'zakat_fitrah'/'zakat_mal'
        // sehingga baris publik tidak ikut terhitung di statistik admin.
        return match ($jenisInput) {
            'fitrah', 'zakat_fitrah' => 'fitrah',
            'maal', 'mal', 'zakat_maal', 'zakat_mal' => 'maal',
            'infak', 'infaq' => 'infak',
            'sedekah' => 'sedekah',
            default => 'fitrah',
        };
    }

    /**
     * FR-ZKT-01 & FR-ZKT-03 STEP 1: Payment Request Publik
     */
    public function createPaymentRequest(Request $request)
    {
        if ($request->jenis === 'zakat_fitrah' && !app(\App\Services\ZakatFitrahPeriodService::class)->isActive()) {
            return back()->withErrors([
                'error' => 'Periode pembayaran Zakat Fitrah sedang tidak aktif.'
            ])->withInput();
        }

        $rules = [
            'jenis' => 'required|in:zakat_fitrah,zakat_maal,infaq,fitrah,maal,infak',
            'metode_pembayaran' => 'nullable|in:transfer,tunai',
            'tanggal' => 'required|date|before_or_equal:today',
            'nama_muzakki' => 'nullable|string|max:150',
            'alamat' => 'required|string|max:1000',
        ];

        // SECURITY FIX (2026-10-23, pentest temuan #5): hanya ada batas bawah,
        // tidak ada batas atas -- nominal=777777777777 (777 miliar) DITERIMA
        // server (redirect sukses). Batas 1 miliar disamakan dengan
        // ajukanPembayaranChat() (MasjidApiController.php) yang sudah lebih
        // dulu membatasi nominal jenis pembayaran yang sama (zakat_maal/infak)
        // lewat jalur WhatsApp, supaya kedua jalur konsisten.
        if (in_array($request->jenis, ['zakat_fitrah', 'fitrah'])) {
            $rules['berat_beras_kg'] = 'required|numeric|min:0.01';
            $rules['nominal'] = 'nullable|numeric|max:1000000000';
            // Valuasi beras (2026-09-23): muzakki boleh menyatakan nilai berasnya sendiri.
            $rules['harga_beras_per_kg'] = 'nullable|numeric|min:0';
        } else {
            $rules['nominal'] = 'required|numeric|min:10000|max:1000000000';
        }

        $validated = $request->validate($rules, [
            'alamat.required' => 'Alamat muzakki wajib diisi.',
            'alamat.max' => 'Alamat muzakki maksimal 1000 karakter.',
            'tanggal.required' => 'Tanggal pembayaran wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.min' => 'Nominal minimal Rp 10.000.',
            'nominal.max' => 'Nominal maksimal Rp 1.000.000.000.',
            'berat_beras_kg.required' => 'Berat beras wajib diisi untuk Zakat Fitrah.',
            'berat_beras_kg.min' => 'Berat beras minimal 0.01 kg.',
        ]);

        $userId = auth()->id() ?? 1;
        $metode = $validated['metode_pembayaran'] ?? 'transfer';
        $jenisEnum = $this->mapJenisToEnum($validated['jenis']);

        // Tunai / Zakat Fitrah
        if ($jenisEnum === 'fitrah' || $metode === 'tunai') {
            // Nilai beras: harga yang diakui × berat (kalau muzakki mengisi harga sendiri).
            $hargaBeras = (isset($validated['harga_beras_per_kg']) && $validated['harga_beras_per_kg'] !== null)
                ? (float) $validated['harga_beras_per_kg']
                : null;
            $beratBeras = (float) ($validated['berat_beras_kg'] ?? 0);
            $nilaiBeras = ($hargaBeras > 0 && $beratBeras > 0) ? round($hargaBeras * $beratBeras, 2) : null;

            Zakat::create([
                'jenis' => $jenisEnum,
                'nama_jiwa_keluarga' => $validated['nama_muzakki'] ?? 'Hamba Allah',
                'alamat' => $validated['alamat'],
                'nominal' => $validated['nominal'] ?? null,
                'berat_beras_kg' => $validated['berat_beras_kg'] ?? null,
                'harga_beras_per_kg' => $hargaBeras,
                'nilai_beras' => $nilaiBeras,
                'tanggal' => $validated['tanggal'],
                'transaksi_transfer_id' => null,
                'created_by' => $userId,
            ]);

            if ($jenisEnum === 'fitrah') {
                $pesan = 'Pengajuan Zakat Fitrah sebesar ' . $validated['berat_beras_kg'] . ' kg berhasil didaftarkan!';
                if ($nilaiBeras) {
                    $pesan .= ' Nilai beras yang dicatat: Rp ' . number_format($nilaiBeras, 0, ',', '.')
                        . ' (Rp ' . number_format($hargaBeras, 0, ',', '.') . '/kg).';
                }
                return redirect()->back()->with('success', $pesan)->with('zakat_fitrah_procedure', true);
            }

            return redirect()->back()->with('success', 'Pembayaran tunai berhasil didaftarkan!');
        }

        // Transfer Bank (Zakat Maal / Infak)
        $rekeningDkm = $this->rekeningUntukPengajuan();
        if (! $rekeningDkm) {
            return back()->withErrors(['error' => 'Konfigurasi rekening DKM belum tersedia.']);
        }

        $jenisPembayaranTrans = $jenisEnum === 'maal' ? 'zakat' : 'infak';
        $kodeUnikService = app(\App\Services\KodeUnikGenerator::class);

        try {
            DB::transaction(function () use ($validated, $jenisEnum, $jenisPembayaranTrans, $rekeningDkm, $userId, $kodeUnikService, &$transaksi) {
                $transaksi = $kodeUnikService->generateAndCreate([
                    'jenis_pembayaran' => $jenisPembayaranTrans,
                    'nominal' => $validated['nominal'],
                    'rekening_tujuan' => $rekeningDkm->formatted_rekening,
                    'status_verifikasi' => 'pending',
                    'bukti_transfer_url' => null,
                    'waktu_transaksi' => null,
                    'nomor_referensi' => null,
                ]);

                if ($jenisPembayaranTrans === 'zakat') {
                    Zakat::create([
                        'jenis' => $jenisEnum,
                        'nama_jiwa_keluarga' => $validated['nama_muzakki'] ?? 'Hamba Allah',
                        'alamat' => $validated['alamat'],
                        'nominal' => $validated['nominal'],
                        'berat_beras_kg' => null,
                        'tanggal' => $validated['tanggal'],
                        'transaksi_transfer_id' => $transaksi->id,
                        'created_by' => $userId,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('zakat.payment-instruction', $transaksi->id);
    }

    /**
     * Pencatatan Zakat/Infak Tatap Muka oleh Admin / Marbot (Modal Direct Input)
     */
    public function storeDirect(Request $request)
    {
        $validated = $request->validate([
            'jenis' => 'required|in:zakat_fitrah,zakat_maal,fitrah,maal,mal,infak',
            'nama_jiwa_keluarga' => 'required|string|max:150',
            'alamat' => 'nullable|string|max:1000',
            'nominal' => 'nullable|numeric|min:0',
            'berat_beras_kg' => 'nullable|numeric|min:0',
            'harga_beras_per_kg' => 'nullable|numeric|min:0',
            'tanggal' => 'required|date',
        ]);

        $jenisEnum = $this->mapJenisToEnum($validated['jenis']);

        // Nilai beras per transaksi (2026-09-23)
        $hargaBeras = (float) ($validated['harga_beras_per_kg'] ?? 0);
        $beratBeras = (float) ($validated['berat_beras_kg'] ?? 0);

        Zakat::create([
            'jenis' => $jenisEnum, // Kosakata tersimpan: 'fitrah', 'maal', 'infak', atau 'sedekah'
            'nama_jiwa_keluarga' => $validated['nama_jiwa_keluarga'],
            'alamat' => $validated['alamat'] ?? null,
            'nominal' => $validated['nominal'] ?? null,
            'berat_beras_kg' => $validated['berat_beras_kg'] ?? null,
            'harga_beras_per_kg' => $hargaBeras > 0 ? $hargaBeras : null,
            'nilai_beras' => ($hargaBeras > 0 && $beratBeras > 0) ? round($hargaBeras * $beratBeras, 2) : null,
            'tanggal' => $validated['tanggal'],
            'transaksi_transfer_id' => null,
            'created_by' => auth()->id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Pencatatan zakat tatap muka berhasil disimpan!');
    }

    /**
     * FR-ZKT-03 #82: Display Payment Instruction
     */
    public function paymentInstruction($id)
    {
        $transaksi = TransaksiTransfer::findOrFail($id);

        if ($transaksi->status_verifikasi !== 'pending' || $transaksi->bukti_transfer_url !== null) {
            return redirect()->route('zakat.create')->with('error', 'Transaksi ini sudah diproses atau tidak valid.');
        }

        $rekeningDkm = $this->rekeningUntukPengajuan();

        return view('public.zakat.payment-instruction', compact('transaksi', 'rekeningDkm'));
    }

    /**
     * FR-ZKT-03 #82: Form Upload Bukti Transfer
     */
    public function formUploadBukti($id)
    {
        $transaksi = TransaksiTransfer::findOrFail($id);

        if ($transaksi->status_verifikasi !== 'pending') {
            return redirect()->route('zakat.create')->with('error', 'Transaksi ini sudah diverifikasi.');
        }

        if ($transaksi->bukti_transfer_url !== null) {
            return redirect()->route('zakat.create')->with('error', 'Bukti transfer sudah diupload sebelumnya.');
        }

        return view('public.zakat.upload-bukti', compact('transaksi'));
    }

    /**
     * FR-ZKT-04 #83: Upload Bukti Transfer
     */
    public function uploadBukti(Request $request, $id)
    {
        $validated = $request->validate([
            'bukti_transfer' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $transaksi = TransaksiTransfer::findOrFail($id);

        if ($transaksi->status_verifikasi !== 'pending') {
            return back()->withErrors(['error' => 'Transaksi ini sudah diverifikasi.']);
        }

        $buktiPath = $request->file('bukti_transfer')->store('bukti_transfer', 'public');

        $transaksi->update([
            'bukti_transfer_url' => $buktiPath,
        ]);

        return redirect()->route('zakat.create')->with('success', 'Bukti transfer berhasil diupload! Pengajuan menunggu verifikasi amil.');
    }

    /**
     * FR-ZKT-04: Halaman Verifikasi Admin
     */
    public function halamanVerifikasi()
    {
        $daftarTransfer = TransaksiTransfer::orderBy('id', 'desc')->get();
        $alamatZakat = Zakat::whereIn('transaksi_transfer_id', $daftarTransfer->pluck('id'))
            ->pluck('alamat', 'transaksi_transfer_id');

        return view('admin.zakat.verifikasi', compact('daftarTransfer', 'alamatZakat'));
    }

    /**
     * FR-ZKT-04: Verifikasi Amil
     */
    public function prosesVerifikasi(Request $request, $id)
    {
        $transaksi = TransaksiTransfer::findOrFail($id);

        if ($transaksi->status_verifikasi === 'terverifikasi') {
            return redirect()->back()->with('error', 'Transaksi ini sudah pernah diverifikasi!');
        }

        if ($transaksi->bukti_transfer_url === null) {
            return redirect()->back()->with('error', 'Transaksi #' . $transaksi->id . ' belum memiliki bukti transfer.');
        }

        $userId = auth()->id() ?? 1;

        DB::transaction(function () use ($transaksi, $userId) {
            $transaksi->update([
                'status_verifikasi' => 'terverifikasi',
                'overridden_by'     => $userId,
                'overridden_at'     => now(),
            ]);

            $kasService = app(\App\Services\KasService::class);
            $kasService->autoEntry(
                now()->toDateString(),
                $transaksi->nominal,
                'Penerimaan Transfer ' . ucfirst($transaksi->jenis_pembayaran) . ' (Ref: ' . $transaksi->nomor_referensi . ')',
                'auto_transfer',
                $userId
            );
        });

        return redirect()->back()->with('success', 'Transaksi ' . $transaksi->nomor_referensi . ' berhasil diverifikasi!');
    }

    /**
     * FR-ZKT-05: Cetak Kuitansi
     */
    public function cetakKuitansi($id, \App\Services\KuitansiZakatPdfService $service)
    {
        try {
            return $service->download($id);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * FR-ZKT-06: Override Status Manual
     */
    public function overrideVerifikasi(Request $request, $id)
    {
        $validated = $request->validate([
            'status_baru'        => 'required|in:pending,terverifikasi,ditolak',
            'catatan_verifikasi' => 'required|string|max:255',
        ]);

        $transaksi = TransaksiTransfer::findOrFail($id);

        $statusLama = strtolower(trim($transaksi->status_verifikasi));
        $statusBaru = strtolower(trim($validated['status_baru']));

        if ($statusLama === $statusBaru) {
            return redirect()->back()->with('error', 'Status transaksi saat ini sudah "' . strtoupper($statusLama) . '".');
        }

        $userId = auth()->id();

        DB::transaction(function () use ($transaksi, $statusLama, $statusBaru, $validated, $userId) {
            $transaksi->update([
                'status_verifikasi'  => $statusBaru,
                'catatan_verifikasi' => $validated['catatan_verifikasi'],
                'overridden_by'      => $userId,
                'overridden_at'      => now(),
            ]);

            // 1a. Create audit trail entry
            AuditTrail::create([
                'entitas'           => 'transaksi_transfer',
                'entitas_id'        => $transaksi->id,
                'aksi'              => 'OVERRIDE_VALIDASI',
                'pelaku_id'         => $userId,
                'detail_perubahan'  => [
                    'status_lama'  => $statusLama,
                    'status_baru'  => $statusBaru,
                    'catatan'      => $validated['catatan_verifikasi'],
                ],
            ]);

            $kasService = app(\App\Services\KasService::class);

            if ($statusLama === 'terverifikasi' && in_array($statusBaru, ['ditolak', 'pending'])) {
                $dompetId = $transaksi->dompet_id ?? 1;

                \App\Models\KasTransaksi::create([
                    'tanggal'    => now()->toDateString(),
                    'nominal'    => $transaksi->nominal,
                    'keterangan' => 'Pembatalan Transfer ' . ucfirst($transaksi->jenis_pembayaran) . ' (' . $transaksi->nomor_referensi . ') - Alasan: ' . $validated['catatan_verifikasi'],
                    'tipe'       => 'pengeluaran',
                    'sumber'     => 'auto_transfer',
                    'dompet_id'  => $dompetId,
                    'created_by' => $userId,
                ]);
            } else if ($statusLama !== 'terverifikasi' && $statusBaru === 'terverifikasi') {
                $kasService->autoEntry(
                    now()->toDateString(),
                    $transaksi->nominal,
                    'Penerimaan Transfer ' . ucfirst($transaksi->jenis_pembayaran) . ' (Ref: ' . $transaksi->nomor_referensi . ')',
                    'auto_transfer',
                    $userId
                );
            }
        });

        return redirect()->back()->with('success', 'Status transaksi ' . $transaksi->nomor_referensi . ' berhasil diubah!');
    }

    /**
     * FR-ZKT-03 — Pengajuan pembayaran via API
     */
    public function ajukan(Request $request): \Illuminate\Http\JsonResponse
    {
        $rules = [
            'jenis'       => 'required|in:zakat_fitrah,zakat_maal,infaq,fitrah,maal,infak',
            'tanggal'     => 'required|date|before_or_equal:today',
            'nama_muzakki'=> 'nullable|string|max:150',
            'alamat'      => 'required|string|max:1000',
        ];

        $rules[in_array($request->input('jenis'), ['zakat_fitrah', 'fitrah']) ? 'berat_beras_kg' : 'nominal']
            = in_array($request->input('jenis'), ['zakat_fitrah', 'fitrah'])
                ? 'required|numeric|min:0.01'
                : 'required|numeric|min:10000';

        $v = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $v->errors()->first(),
            ], 422);
        }

        $data = $v->validated();
        $userId = auth()->id() ?? 1;
        $jenisEnum = $this->mapJenisToEnum($data['jenis']);

        if ($jenisEnum === 'fitrah') {
            Zakat::create([
                'jenis' => $jenisEnum,
                'nama_jiwa_keluarga' => $data['nama_muzakki'] ?? 'Hamba Allah',
                'alamat' => $data['alamat'],
                'nominal' => $data['nominal'] ?? null,
                'berat_beras_kg' => $data['berat_beras_kg'],
                'tanggal' => $data['tanggal'],
                'transaksi_transfer_id' => null,
                'created_by' => $userId,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Zakat Fitrah ' . $data['berat_beras_kg'] . ' kg berhasil dicatat.',
            ]);
        }

        $rekeningDkm = $this->rekeningUntukPengajuan();
        if (! $rekeningDkm) {
            return response()->json(['status' => 'error', 'message' => 'Konfigurasi rekening DKM belum tersedia.'], 503);
        }

        $jenisPembayaranTrans = $jenisEnum === 'maal' ? 'zakat' : 'infak';

        try {
            $transaksi = null;
            DB::transaction(function () use ($data, $jenisEnum, $jenisPembayaranTrans, $rekeningDkm, $userId, &$transaksi) {
                $transaksi = app(\App\Services\KodeUnikGenerator::class)->generateAndCreate([
                    'jenis_pembayaran' => $jenisPembayaranTrans,
                    'nominal'          => $data['nominal'],
                    'rekening_tujuan'  => $rekeningDkm->formatted_rekening,
                    'status_verifikasi'=> 'pending',
                    'bukti_transfer_url' => null,
                    'waktu_transaksi'  => null,
                    'nomor_referensi'  => null,
                ]);

                if ($jenisPembayaranTrans === 'zakat') {
                    Zakat::create([
                        'jenis' => $jenisEnum,
                        'nama_jiwa_keluarga' => $data['nama_muzakki'] ?? 'Hamba Allah',
                        'alamat' => $data['alamat'],
                        'nominal' => $data['nominal'],
                        'berat_beras_kg' => null,
                        'tanggal' => $data['tanggal'],
                        'transaksi_transfer_id' => $transaksi->id,
                        'created_by' => $userId,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengajuan transfer diterima.',
            'data'    => [
                'id'                      => $transaksi->id,
                'jenis_pembayaran'        => $jenisPembayaranTrans,
                'nominal'                 => (float) $transaksi->nominal,
                'kode_unik'               => $transaksi->kode_unik,
                'rekening_tujuan'         => $transaksi->rekening_tujuan,
                'status'                  => 'pending',
                'url_instruksi_pembayaran' => url('/zakat/payment-instruction/' . $transaksi->id),
                'url_upload_bukti'        => url('/zakat/upload-bukti/' . $transaksi->id),
            ],
        ]);
    }
}
