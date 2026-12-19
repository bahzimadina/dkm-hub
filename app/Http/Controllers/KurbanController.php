<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Event;
use App\Services\KurbanService;
use Carbon\Carbon;
use Illuminate\Support\Str;

class KurbanController extends Controller
{
    protected $kurbanService;

    public function __construct(KurbanService $kurbanService)
    {
        $this->kurbanService = $kurbanService;
    }

    /**
     * Menampilkan Form Pendaftaran Kurban
     */
    public function create()
    {
        if (!$this->kurbanService->isRegistrationAvailable()) {
            abort(404, 'Pendaftaran Kurban sedang tidak tersedia.');
        }

        $settingsService = app(\App\Services\SettingsService::class);
        $mulaiSetting = $settingsService->get('kurban.periode_mulai');
        $selesaiSetting = $settingsService->get('kurban.periode_selesai');

        $periodeKurban = Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
            ->orWhereRaw('LOWER(nama) LIKE ?', ['%kurban%'])
            ->first();

        if ($mulaiSetting && $selesaiSetting) {
            $mulai = Carbon::parse($mulaiSetting)->startOfDay();
            $selesai = Carbon::parse($selesaiSetting)->endOfDay();
        } elseif ($periodeKurban) {
            $mulai = Carbon::parse($periodeKurban->tanggal_mulai)->startOfDay();
            $selesai = Carbon::parse($periodeKurban->tanggal_selesai)->endOfDay();
        } else {
            $mulai = null;
            $selesai = null;
        }

        if (!$periodeKurban) {
            $periodeKurban = new Event([
                'nama' => 'Idul Adha & Qurban',
                'jenis' => 'Kurban',
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'status' => 'aktif',
            ]);
        }

        return view('public.kurban.create', [
            'periodeKurban' => $periodeKurban,
        ]);
    }

    /**
     * FR-KRB-01 & FR-KRB-02: Proses Simpan Pendaftaran Kurban
     *
     * Field mengikuti view owner (public/kurban/create.blade.php):
     * paket, nama, whatsapp, opsi_daging, organ_detail, payment_method,
     * account_number, account_name.
     * Nama lama (atas_nama / nomor_whatsapp / nomor_kelompok / status_pembayaran)
     * TETAP diterima supaya pemanggil lama — bot WA via POST /api/kurban/pendaftaran
     * — tidak rusak.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'paket'             => 'required|string',
            'nama'              => 'required_without:atas_nama|nullable|string|max:150',
            'atas_nama'         => 'required_without:nama|nullable|string|max:150',
            'whatsapp'          => 'required_without:nomor_whatsapp|nullable|string|max:30',
            'nomor_whatsapp'    => 'required_without:whatsapp|nullable|string|max:30',
            'nomor_kelompok'    => 'nullable|string|max:50',
            'opsi_daging'       => 'required|in:sepertiga,paha,diserahkan',
            'organ_detail'      => 'nullable|string|max:255',
            'payment_method'    => 'nullable|in:cash,transfer',
            'account_number'    => 'nullable|string|max:50',
            'account_name'      => 'nullable|string|max:150',
            'status_pembayaran' => 'nullable|in:belum_bayar,menunggu_verifikasi,pembayaran_tidak_terverifikasi,lunas',
        ]);

        // Parsing paket hewan dan nominal
        $paketMap = [
            'kambing_standar' => [
                'jenis' => 'kambing',
                'tipe' => 'standar',
                'nominal' => 3000000
            ],

            'kambing_premium' => [
                'jenis' => 'kambing',
                'tipe' => 'premium',
                'nominal' => 3500000
            ],

            'sapi_patungan' => [
                'jenis' => 'sapi',
                'tipe' => 'patungan',
                'nominal' => 3200000
            ],

            'sapi_utuh' => [
                'jenis' => 'sapi',
                'tipe' => 'utuh',
                'nominal' => 22400000
            ],
        ];

        $detailPaket = $paketMap[$request->paket]
            ?? $paketMap['kambing_standar'];

        // Generate tracking code unik
        do {
            $trackingCode = 'KRB-' . date('Y') . '-' .
                str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        } while (Kurban::where('tracking_code', $trackingCode)->exists());

        $userId = auth()->id() ?? 1;

        $atasNama = $validated['nama'] ?? $validated['atas_nama'];
        $whatsapp = $validated['whatsapp'] ?? $validated['nomor_whatsapp'];
        $paymentMethod = $validated['payment_method'] ?? 'cash';

        // Rekening TUJUAN: Pengaturan Sistem (profil masjid) dulu, fallback
        // config/masjid.php. Input pendaftar untuk account_* tetap diabaikan
        // supaya tidak ada jalur menyisipkan nomor rekening lain ke data masjid.
        $__konfigRek = config('masjid.rekening', []);
        $rekening = [
            'bank'      => \App\Models\Setting::get('masjid.rekening_bank') ?: ($__konfigRek['bank'] ?? ''),
            'nomor'     => \App\Models\Setting::get('masjid.rekening_no') ?: ($__konfigRek['nomor'] ?? ''),
            'atas_nama' => \App\Models\Setting::get('masjid.rekening_an') ?: ($__konfigRek['atas_nama'] ?? ''),
        ];

        $kurban = Kurban::create([
            'tracking_code'     => $trackingCode,
            'jenis_hewan'       => $detailPaket['jenis'],
            'tipe_paket'        => $detailPaket['tipe'],
            'nominal'           => $detailPaket['nominal'],

            // STATUS PEMBAYARAN (revisi 2026-09-16):
            // - transfer → menunggu verifikasi amil (cocokkan bukti & mutasi bank)
            // - tunai    → pembayaran_tidak_terverifikasi sampai marbot/DKM
            //   memverifikasi uang diterima; kupon terbuka setelah LUNAS.
            'status_pembayaran' => $validated['status_pembayaran']
                ?? ($paymentMethod === 'transfer' ? 'menunggu_verifikasi' : 'pembayaran_tidak_terverifikasi'),
            'payment_method'    => $paymentMethod,
            'account_number'    => $rekening['nomor'] ?? null,
            'account_name'      => $rekening['atas_nama'] ?? null,
            'organ_detail'      => $validated['organ_detail'] ?? null,

            'atas_nama'         => $atasNama,
            'nomor_whatsapp'    => $whatsapp,
            'nomor_kelompok'    => $validated['nomor_kelompok'] ?? null,
            'opsi_daging'       => $validated['opsi_daging'],
            'status'            => 'pendaftaran',
            'waktu_pendaftaran' => now(),
            'created_by'        => $userId,
        ]);

        $pesan = 'Pendaftaran kurban atas nama ' . $kurban->atas_nama . ' berhasil tersimpan!';

        // Transfer → langsung ke instruksi transfer + unggah bukti.
        if ($paymentMethod === 'transfer') {
            return redirect()
                ->route('kurban.public.transferInfo', ['code' => $trackingCode])
                ->with('success', $pesan . ' Silakan selesaikan transfer sesuai instruksi.');
        }

        return redirect()
            ->route('kurban.tracking', ['code' => $trackingCode])
            ->with('success', $pesan);
    }

    /**
     * Halaman instruksi transfer + unggah bukti (view owner transfer-info).
     */
    public function transferInfo($code)
    {
        $kurban = Kurban::where('tracking_code', $code)->firstOrFail();

        return view('public.kurban.transfer-info', compact('kurban'));
    }

    /**
     * Simpan konfirmasi rekening tujuan transfer (form pada transfer-info.blade.php).
     *
     * Nilai rekening selalu dikunci ke rekening resmi masjid — input pengirim
     * hanya dipakai sebagai fallback bila config kosong.
     */
    public function saveTransfer(Request $request)
    {
        $validated = $request->validate([
            'tracking_code'  => 'required|string',
            'account_number' => 'nullable|string|max:50',
            'account_name'   => 'nullable|string|max:150',
        ]);

        $kurban = Kurban::where('tracking_code', $validated['tracking_code'])->first();

        if (!$kurban) {
            return redirect()
                ->route('kurban.public.create')
                ->with('error', 'Kode tracking tidak ditemukan. Silakan daftar ulang.');
        }

        $rekening = config('masjid.rekening', []);

        $kurban->update([
            'payment_method'    => 'transfer',
            'account_number'    => $rekening['nomor'] ?? ($validated['account_number'] ?? null),
            'account_name'      => $rekening['atas_nama'] ?? ($validated['account_name'] ?? null),
            'status_pembayaran' => 'menunggu_verifikasi',
        ]);

        return redirect()
            ->route('kurban.public.transferInfo', ['code' => $kurban->tracking_code])
            ->with('success', 'Instruksi transfer siap. Silakan unggah bukti transfer Anda.');
    }

    /**
     * Unggah bukti transfer kurban (multipart, field `proof_image`).
     *
     * Field hidden lain yang dikirim form (paket, nama, whatsapp, dsb) diterima
     * apa adanya dan tidak menimpa data pendaftaran — hanya bukti, metode
     * pembayaran, dan detail organ yang disimpan.
     */
    public function uploadProof(Request $request)
    {
        $validated = $request->validate([
            'tracking_code'     => 'required|string',
            'proof_image'       => 'required|image|max:4096',
            'paket'             => 'nullable|string',
            'nama'              => 'nullable|string|max:150',
            'whatsapp'          => 'nullable|string|max:30',
            'payment_method'    => 'nullable|string|max:20',
            'account_number'    => 'nullable|string|max:50',
            'account_name'      => 'nullable|string|max:150',
            'meat_share_option' => 'nullable|string|max:50',
            'organ_detail'      => 'nullable|string|max:255',
        ]);

        $kurban = Kurban::where('tracking_code', $validated['tracking_code'])->first();

        if (!$kurban) {
            return redirect()
                ->route('kurban.public.create')
                ->with('error', 'Kode tracking tidak ditemukan. Silakan daftar ulang.');
        }

        $path = $request->file('proof_image')->store('bukti_kurban', 'public');

        $kurban->update([
            'proof_image'       => $path,
            'status_pembayaran' => 'menunggu_verifikasi',
            'payment_method'    => 'transfer',
            'organ_detail'      => $validated['organ_detail'] ?? $kurban->organ_detail,
        ]);

        return redirect()
            ->route('kurban.public.uploadSuccess')
            ->with('success', 'Bukti transfer atas nama ' . $kurban->atas_nama . ' berhasil diunggah. Tim amil akan memverifikasi.');
    }

    /**
     * Halaman sukses setelah bukti terkirim (view owner upload_success).
     */
    public function uploadSuccess()
    {
        return view('public.kurban.upload_success');
    }

    /**
     * Verifikasi pembayaran kurban oleh admin (bukti transfer → LUNAS).
     * Hanya super_admin (route di grup role:super_admin).
     */
    public function verifikasiPembayaran(Request $request, $id)
    {
        $kurban = Kurban::findOrFail($id);

        // Revisi 2026-09-16: MARBOT boleh memverifikasi pembayaran TUNAI (uang
        // benar-benar diterima di masjid). Verifikasi bukti TRANSFER tetap milik
        // Super Admin karena harus dicocokkan dengan mutasi bank.
        $user = auth()->user();
        $isSuperAdmin = $user && $user->hasRole('super_admin');

        if (! $isSuperAdmin && ($kurban->payment_method ?? 'transfer') !== 'cash') {
            abort(403, 'Verifikasi pembayaran transfer hanya untuk Super Admin.');
        }

        $kurban->status_pembayaran = 'lunas';
        $kurban->save();

        return redirect()
            ->back()
            ->with('success', 'Pembayaran kurban atas nama ' . $kurban->atas_nama . ' ditandai LUNAS.');
    }

    /**
     * Revisi 2026-09-16 (FR-KRB-01/02): tandai pembayaran BELUM terverifikasi.
     * Dipakai marbot/DKM saat uang tunai tidak diterima atau bukti transfer tidak sah.
     */
    public function tolakPembayaran(Request $request, $id)
    {
        $kurban = Kurban::findOrFail($id);

        $user = auth()->user();
        $isSuperAdmin = $user && $user->hasRole('super_admin');

        if (! $isSuperAdmin && ($kurban->payment_method ?? 'transfer') !== 'cash') {
            abort(403, 'Penolakan pembayaran transfer hanya untuk Super Admin.');
        }

        $kurban->status_pembayaran = 'pembayaran_tidak_terverifikasi';
        $kurban->save();

        return redirect()
            ->back()
            ->with('success', 'Pembayaran kurban atas nama ' . $kurban->atas_nama
                . ' ditandai PEMBAYARAN TIDAK TERVERIFIKASI.');
    }

    /**
     * FR-KRB-04: Tracking Distribusi Kurban & Kupon Real-time dengan QR Code
     */
    public function tracking(Request $request)
    {
        $code = trim($request->query('code', ''));

        $kurban = null;
        $kupon = null;

        if ($code !== '') {
            // Cek kurban pekurban
            $kurban = Kurban::where('tracking_code', $code)->first();

            // Cek kupon penerima (mustahik atau jemaah mukim)
            if (!$kurban) {
                $kupon = KurbanKupon::with(['mustahik', 'jemaah', 'kurban'])
                    ->where('code', $code)
                    ->first();
            }
        }



        // Statistik kupon real-time
        $totalKupon = KurbanKupon::count();

        $kuponDigunakan = KurbanKupon::where(
            'status',
            'digunakan'
        )->count();

        $kuponAktif = KurbanKupon::where(
            'status',
            'aktif'
        )
            ->where(function ($q) {
                $q->whereNull('expired_at')
                    ->orWhere(
                        'expired_at',
                        '>',
                        Carbon::now()
                    );
            })
            ->count();

        $persenDistribusi = $totalKupon > 0
            ? round(
                ($kuponDigunakan / $totalKupon) * 100,
                1
            )
            : 0;

        return view(
            'public.kurban.tracking',
            compact(
                'kurban',
                'kupon',
                'code',
                'totalKupon',
                'kuponDigunakan',
                'kuponAktif',
                'persenDistribusi'
            )
        );
    }

    /**
     * F-UI-4 (audit): versi admin dari halaman pelacakan, digerbang
     * role:super_admin di routes/web.php. Sebelumnya tombol "Pelacakan"
     * di Manajemen Kurban membuka halaman PUBLIK (/ui/kurban/tracking)
     * tanpa login sama sekali — siapa pun yang tahu URL-nya bisa buka.
     * Logikanya sama persis dengan tracking(), cuma nambahin flag
     * $admin=true supaya view bisa menampilkan elemen khusus admin
     * kalau diperlukan nanti.
     */
    public function trackingAdmin(Request $request)
    {
        $code = trim($request->query('code', ''));

        $kurban = null;
        $kupon = null;

        if ($code !== '') {
            $kurban = Kurban::where('tracking_code', $code)->first();

            if (!$kurban) {
                $kupon = KurbanKupon::with(['mustahik', 'jemaah', 'kurban'])
                    ->where('code', $code)
                    ->first();
            }
        }

        $totalKupon = KurbanKupon::count();

        $kuponDigunakan = KurbanKupon::where('status', 'digunakan')->count();

        $kuponAktif = KurbanKupon::where('status', 'aktif')
            ->where(function ($q) {
                $q->whereNull('expired_at')
                    ->orWhere('expired_at', '>', Carbon::now());
            })
            ->count();

        $persenDistribusi = $totalKupon > 0
            ? round(($kuponDigunakan / $totalKupon) * 100, 1)
            : 0;

        return view(
            'public.kurban.tracking',
            compact(
                'kurban',
                'kupon',
                'code',
                'totalKupon',
                'kuponDigunakan',
                'kuponAktif',
                'persenDistribusi'
            ) + ['admin' => true]
        );
    }

    /**
     * FR-KRB-03: Halaman Dashboard Kalkulator Distribusi Daging Kurban
     */
    public function kalkulator()
    {
        $kalkulasi =
            $this->kurbanService->hitungKalkulasiDaging();

        $daftarMustahik =
            \App\Models\Mustahik::orderBy('id', 'desc')->get();

        // Penerima kurban juga mencakup jemaah mukim (2026-09-22/23).
        $daftarMukim =
            \App\Models\Jemaah::where('status_mukim', 'mukim')->orderBy('nama')->get();

        return view(
            'admin.kurban.kalkulator',
            compact(
                'kalkulasi',
                'daftarMustahik',
                'daftarMukim'
            )
        );
    }

    public function adminIndex()
    {
        $kurbans = Kurban::with(['kupons.mustahik'])
            ->orderBy('id', 'desc')
            ->get();

        return view(
            'admin.kurban.index',
            compact('kurbans')
        );
    }
    /**
     * FR-KRB-07: Update Status & Detail Kurban
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:pendaftaran,tiba,penyembelihan,siap_diambil,selesai',
            'opsi_daging' => 'nullable|in:sepertiga,paha,diserahkan',
            'organ_detail' => 'nullable|string|max:255',
            'berat_bersih' => 'nullable|numeric|min:0',
            // Override pembagian daging & jatah per jiwa PER EKOR (2026-09-23)
            'hak_persen' => 'nullable|numeric|min:0|max:100',
            'hak_paha_cap_kg' => 'nullable|numeric|min:0',
            'jatah_per_jiwa_gram' => 'nullable|integer|min:0',
        ]);

        $kurban = Kurban::findOrFail($id);

        $kurban->status = $validated['status'];

        if (!empty($validated['opsi_daging'])) {
            $kurban->opsi_daging = $validated['opsi_daging'];
        }

        if ($request->has('organ_detail')) {
            $kurban->organ_detail = $validated['organ_detail'];
        }

        // Field angka pembagian daging: kalau DIKIRIM (walau kosong) disimpan apa adanya,
        // sehingga admin bisa mengosongkan override untuk kembali ke setelan global.
        foreach (['berat_bersih', 'hak_persen', 'hak_paha_cap_kg', 'jatah_per_jiwa_gram'] as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $nilai = $request->input($field);

            $kurban->{$field} = ($nilai === null || $nilai === '')
                ? null
                : ($field === 'jatah_per_jiwa_gram' ? (int) $nilai : (float) $nilai);
        }

        if ($validated['status'] === 'tiba' && !$kurban->waktu_tiba) {
            $kurban->waktu_tiba = now();
        } elseif ($validated['status'] === 'penyembelihan' && !$kurban->waktu_sembelih) {
            $kurban->waktu_sembelih = now();
        }

        $kurban->save();

        return redirect()
            ->back()
            ->with('success', 'Data kurban & status untuk ' . $kurban->atas_nama . ' berhasil diperbarui.');
    }
    /**
     * FR-KRB-05: Halaman Scanner QR Code Kupon Kurban (Panitia Posko)
     */
    public function scanner()
    {
        return view('admin.kurban.scanner');
    }

    /**
     * Halaman Scanner QR Code Kupon Kurban untuk Publik
     */
    public function publicScanner()
    {
        return view('public.kurban.scanner');
    }
}