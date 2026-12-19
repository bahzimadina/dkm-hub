<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KategoriMustahik;
use App\Models\Mustahik;
use App\Models\PetugasJumatan;
use App\Services\Code39BarcodeGenerator;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * FR-WA-04 (revisi 2026-09-17): CRUD yang bisa dijalankan dari chat WhatsApp.
 *
 * Semua endpoint di sini TULIS-INTENSIF dan WAJIB lewat middleware
 * `kas.write.admin` (X-Admin-Key + X-Caller-Kontak super_admin terdaftar) —
 * marbot & jemaah tidak punya akses tulis maupun baca data pribadi di sini.
 *
 * Modul yang dilayani:
 *   - Mustahik (pendataan penerima kurban) + daftar kategori
 *   - Petugas Jumatan (imam/khatib/muazin/bilal)
 *   - Agenda/Event masjid
 *
 * Catatan: verifikasi pembayaran kurban TIDAK ada di sini — itu ranah amil di
 * halaman web (/ui/kurban/manajemen) sesuai keputusan pemilik.
 */
class HermesAdminApiController extends Controller
{
    public function __construct(protected SettingsService $settings)
    {
    }

    // =====================================================================
    // MUSTAHIK
    // =====================================================================

    /** GET /api/v1/masjid/admin/mustahik?q=&limit= */
    public function mustahikIndex(Request $request): JsonResponse
    {
        $query = Mustahik::with('kategoriMustahik');

        if ($request->filled('q')) {
            $keyword = trim((string) $request->query('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', '%' . $keyword . '%')
                    ->orWhere('kontak', 'like', '%' . $keyword . '%');
            });
        }

        $limit = (int) $request->query('limit', 50);
        $limit = max(1, min($limit, 200));

        $daftar = $query->orderByDesc('id')->limit($limit)->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'  => $daftar->count(),
                'daftar' => $daftar->map(fn (Mustahik $m) => $this->mustahikRingkas($m))->values(),
            ],
        ]);
    }

    /** GET /api/v1/masjid/admin/kategori-mustahik */
    public function kategoriIndex(): JsonResponse
    {
        $kategori = KategoriMustahik::orderBy('nama')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'  => $kategori->count(),
                'daftar' => $kategori->map(fn (KategoriMustahik $k) => [
                    'id'     => $k->id,
                    'nama'   => $k->nama,
                    'status' => $k->status,
                ])->values(),
            ],
        ]);
    }

    /** POST /api/v1/masjid/admin/mustahik */
    public function mustahikStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama'                     => 'required|string|max:150',
            'kontak'                   => 'nullable|string|max:30',
            'alamat'                   => 'required|string',
            'kategori_mustahik_id'     => 'nullable|integer|exists:kategori_mustahik,id',
            'kategori'                 => 'nullable|string|max:100',
            'tanggungan'               => 'nullable|integer|min:0',
            'status_penerimaan_kupon'  => 'nullable|in:belum_terima,sudah_terima,menunggu_verifikasi',
        ], [
            'nama.required'   => 'Nama mustahik wajib diisi.',
            'alamat.required' => 'Alamat mustahik wajib diisi.',
        ]);

        $kategori = $this->resolveKategori($validated['kategori_mustahik_id'] ?? null, $validated['kategori'] ?? null);

        if (! $kategori) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kategori mustahik tidak ditemukan / tidak aktif. Kirim daftar kategori yang valid.',
                'data'    => ['kategori_tersedia' => KategoriMustahik::aktif()->pluck('nama')->values()],
            ], 422);
        }

        $mustahik = Mustahik::create([
            'nama'                    => $validated['nama'],
            'kategori'                => $this->kategoriLegacyEnum($kategori->nama),
            'kategori_mustahik_id'    => $kategori->id,
            'kontak'                  => $validated['kontak'] ?? null,
            // Kolom `tanggungan` NOT NULL default 1 — jangan kirim null (500).
            'tanggungan'              => max(1, (int) ($validated['tanggungan'] ?? 1)),
            'alamat'                  => $validated['alamat'],
            'status'                  => 'terverifikasi',
            'status_penerimaan_kupon' => $validated['status_penerimaan_kupon'] ?? 'belum_terima',
            'created_by'              => $this->callerId($request),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Data mustahik berhasil ditambahkan.',
            'data'     => $this->mustahikRingkas($mustahik->fresh('kategoriMustahik')),
            'wa_reply' => "*Mustahik tersimpan*\n\n"
                . "{$mustahik->nama}\n"
                . "Kategori: {$kategori->nama}\n"
                . "Kode kupon: *{$mustahik->kode_kupon}*\n"
                . "{$mustahik->alamat}",
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/mustahik/{id} */
    public function mustahikUpdate(Request $request, $id): JsonResponse
    {
        $mustahik = Mustahik::find($id);

        if (! $mustahik) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'nama'                    => 'nullable|string|max:150',
            'kontak'                  => 'nullable|string|max:30',
            'alamat'                  => 'nullable|string',
            'kategori_mustahik_id'    => 'nullable|integer|exists:kategori_mustahik,id',
            'kategori'                => 'nullable|string|max:100',
            'tanggungan'              => 'nullable|integer|min:0',
            'status_penerimaan_kupon' => 'nullable|in:belum_terima,sudah_terima,menunggu_verifikasi',
        ]);

        if (array_key_exists('kategori_mustahik_id', $validated) || ! empty($validated['kategori'] ?? null)) {
            $kategori = $this->resolveKategori($validated['kategori_mustahik_id'] ?? null, $validated['kategori'] ?? null);

            if (! $kategori) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Kategori mustahik tidak ditemukan / tidak aktif.',
                    'data'    => ['kategori_tersedia' => KategoriMustahik::aktif()->pluck('nama')->values()],
                ], 422);
            }

            $validated['kategori_mustahik_id'] = $kategori->id;
            $validated['kategori'] = $this->kategoriLegacyEnum($kategori->nama);
        }

        $isi = array_filter($validated, fn ($v) => $v !== null);

        if (array_key_exists('tanggungan', $isi)) {
            $isi['tanggungan'] = max(1, (int) $isi['tanggungan']);
        }

        $mustahik->fill($isi)->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Data mustahik berhasil diperbarui.',
            'data'     => $this->mustahikRingkas($mustahik->fresh('kategoriMustahik')),
            'wa_reply' => "*Data mustahik diperbarui*\n\n{$mustahik->nama}\n"
                . 'Kategori: ' . ($mustahik->kategoriMustahik->nama ?? $mustahik->kategori),
        ]);
    }

    /** DELETE /api/v1/masjid/admin/mustahik/{id} */
    public function mustahikDestroy($id): JsonResponse
    {
        $mustahik = Mustahik::find($id);

        if (! $mustahik) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $nama = $mustahik->nama;
        $mustahik->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Data mustahik berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'nama' => $nama],
            'wa_reply' => "*Mustahik dihapus*\n\n{$nama} (ID {$id})",
        ]);
    }

    // =====================================================================
    // PETUGAS JUMATAN
    // =====================================================================

    /** GET /api/v1/masjid/admin/petugas?tanggal=YYYY-MM-DD */
    public function petugasIndex(Request $request): JsonResponse
    {
        $query = PetugasJumatan::query();

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_jadwal', $request->query('tanggal'));
        }

        $daftar = $query->orderByDesc('tanggal_jadwal')->orderBy('id')->limit(200)->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'  => $daftar->count(),
                'daftar' => $daftar->map(fn (PetugasJumatan $p) => $this->petugasRingkas($p))->values(),
            ],
        ]);
    }

    /** POST /api/v1/masjid/admin/petugas */
    public function petugasStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama'           => 'required|string|max:100',
            'jabatan'        => 'required|in:imam,khatib,muazin,bilal',
            'kontak'         => 'nullable|string|max:30',
            'tanggal_jadwal' => 'required|date',
        ], [
            'jabatan.in' => 'Jabatan harus salah satu: imam, khatib, muazin, bilal.',
        ]);

        $petugas = PetugasJumatan::create($validated);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Petugas Jumatan berhasil ditambahkan.',
            'data'     => $this->petugasRingkas($petugas),
            'wa_reply' => "*Petugas Jumatan tersimpan*\n\n"
                . "{$petugas->nama}\n"
                . ucfirst($petugas->jabatan) . "\n"
                . $this->tanggalIndo($petugas->tanggal_jadwal),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/petugas/{id} */
    public function petugasUpdate(Request $request, $id): JsonResponse
    {
        $petugas = PetugasJumatan::find($id);

        if (! $petugas) {
            return response()->json([
                'status'  => 'error',
                'message' => "Petugas dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'nama'           => 'nullable|string|max:100',
            'jabatan'        => 'nullable|in:imam,khatib,muazin,bilal',
            'kontak'         => 'nullable|string|max:30',
            'tanggal_jadwal' => 'nullable|date',
        ]);

        $petugas->fill(array_filter($validated, fn ($v) => $v !== null))->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Data petugas berhasil diperbarui.',
            'data'     => $this->petugasRingkas($petugas->fresh()),
            'wa_reply' => "*Data petugas diperbarui*\n\n{$petugas->nama} — "
                . ucfirst((string) $petugas->jabatan) . "\n" . $this->tanggalIndo($petugas->tanggal_jadwal),
        ]);
    }

    /** DELETE /api/v1/masjid/admin/petugas/{id} */
    public function petugasDestroy($id): JsonResponse
    {
        $petugas = PetugasJumatan::find($id);

        if (! $petugas) {
            return response()->json([
                'status'  => 'error',
                'message' => "Petugas dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $nama = $petugas->nama;
        $petugas->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Petugas berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'nama' => $nama],
            'wa_reply' => "*Petugas dihapus*\n\n{$nama} (ID {$id})",
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/petugas/{id}/foto  (multipart: foto)
     *
     * FR-WA-04b (2026-09-18): unggah FOTO petugas Jumatan dari chat WhatsApp.
     * Bot hanya meneruskan berkas — isi foto tidak dinilai sistem (jangan
     * mengklaim sudah "memeriksa" fotonya).
     */
    public function petugasFoto(Request $request, $id): JsonResponse
    {
        $petugas = PetugasJumatan::find($id);

        if (! $petugas) {
            return response()->json([
                'status'  => 'error',
                'message' => "Petugas dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        try {
            $request->validate([
                'foto' => 'required|image|mimes:jpeg,png,jpg,webp|max:6144',
            ], [
                'foto.required' => 'Berkas foto wajib dikirim.',
                'foto.image'    => 'Berkas harus berupa gambar (jpeg/png/webp).',
                'foto.max'      => 'Ukuran foto maksimal 6 MB.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Klien bot memakai multipart tanpa header Accept: application/json,
            // jadi validasi dijawab JSON eksplisit (bukan redirect 302).
            return response()->json([
                'status'  => 'error',
                'message' => (string) $e->validator->errors()->first(),
            ], 422);
        }

        $path = $request->file('foto')->store('petugas_jumatan', 'public');

        // Buang foto lama supaya penyimpanan tidak menumpuk.
        if ($petugas->foto_url && Storage::disk('public')->exists($petugas->foto_url)) {
            Storage::disk('public')->delete($petugas->foto_url);
        }

        $petugas->foto_url = $path;
        $petugas->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Foto petugas berhasil diunggah.',
            'data'     => $this->petugasRingkas($petugas->fresh()),
            'foto_url' => url('storage/' . $path),
            'wa_reply' => "*Foto petugas tersimpan*\n\n"
                . "{$petugas->nama} — " . ucfirst((string) $petugas->jabatan) . "\n"
                . $this->tanggalIndo($petugas->tanggal_jadwal) . "\n\n"
                . 'Foto dipakai di halaman Petugas dan flyer Jumat.',
        ]);
    }

    /**
     * GET /api/v1/masjid/admin/mustahik/{id}/kupon
     *
     * FR-WA-04b (2026-09-18): cetak kupon penerima (PDF, siap dicetak fisik)
     * langsung dari chat. Berkas disimpan di public/exports/kupon lalu URL-nya
     * dikirim bot ke pengurus (marbot/jemaah tidak memakai endpoint ini).
     */
    public function mustahikKupon($id): JsonResponse
    {
        $mustahik = Mustahik::with('kategoriMustahik')->find($id);

        if (! $mustahik) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        // FIX 2026-10-15: barcode WAJIB dari kode KurbanKupon (KPN-KRB-...),
        // BUKAN Mustahik::kode_kupon (MST-..., ID internal pendaftaran) --
        // sama root cause dengan FaqService::jawabKuponSaya, lihat komentar
        // di sana. Kupon dibuat otomatis kalau belum ada (konsisten dengan
        // MustahikController::index yang sudah lebih dulu auto-provision).
        $kupon = $mustahik->getOrCreateKupon();

        if ($kupon->checkAndUpdateStatus() === 'hangus') {
            return response()->json([
                'status'  => 'error',
                'message' => "Kupon {$mustahik->nama} sudah kedaluwarsa — terbitkan ulang dulu di halaman Mustahik.",
            ], 422);
        }

        try {
            $barcodeSvg = (new Code39BarcodeGenerator())->generate($kupon->code, 60, 2, 5);

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.kupon-mustahik', [
                'mustahik'   => $mustahik,
                'kupon'      => $kupon,
                'barcodeSvg' => $barcodeSvg,
                'masjid'     => $this->settings->get('masjid.nama') ?: (config('masjid.nama') ?: 'DKM Hub'),
                'warnaPdf'   => app(\App\Services\DynamicThemeService::class)->warnaUntukPdf(),
            ])->setPaper('a5', 'portrait')->setOption([
                'dpi'                 => 130,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => false,
            ]);

            // Token acak: URL kupon memuat data pribadi mustahik, jadi jangan
            // mudah ditebak dari kode kuponnya saja.
            $namaBerkas = 'Kupon-'
                . preg_replace('/[^A-Za-z0-9\-]/', '', $kupon->code)
                . '-' . bin2hex(random_bytes(4)) . '.pdf';
            $dir = public_path('exports/kupon');

            if (! file_exists($dir)) {
                mkdir($dir, 0777, true);
            }

            file_put_contents($dir . '/' . $namaBerkas, $pdf->output());
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membuat kupon: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status'      => 'success',
            'message'     => 'Kupon siap diunduh & dicetak.',
            'kupon_url'   => url('exports/kupon/' . $namaBerkas),
            'nama_berkas' => $namaBerkas,
            'data'        => [
                'id'         => $mustahik->id,
                'nama'       => $mustahik->nama,
                'kode_kupon' => $kupon->code,
                'kategori'   => $mustahik->kategoriMustahik->nama ?? $mustahik->kategori,
            ],
            'wa_reply'    => "*Kupon siap dicetak*\n\n"
                . "{$mustahik->nama}\n"
                . "Kode kupon: *{$kupon->code}*\n\n"
                . 'Berkas kupon (PDF) saya kirim di bawah ini',
        ]);
    }

    /**
     * GET /api/v1/masjid/admin/mustahik/{id}/qr
     *
     * FR-KRB-09 (2026-10-14): kirim ulang gambar QR kupon milik seorang
     * penerima atas permintaan pengurus (super_admin/marbot) -- QR-nya
     * sama persis dengan yang dikirim bot ke penerima sendiri (lihat
     * FaqService::jawabKuponSaya) dan yang tampil di modal "Surat
     * Pengambilan" pada halaman Data Mustahik.
     */
    public function mustahikQr($id): JsonResponse
    {
        $mustahik = Mustahik::with('kategoriMustahik')->find($id);

        if (! $mustahik) {
            return response()->json([
                'status'  => 'error',
                'message' => "Mustahik dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        // FIX 2026-10-15: lihat komentar sama di FaqService::jawabKuponSaya /
        // mustahikKupon -- QR WAJIB dari kode KurbanKupon (KPN-KRB-...).
        $kupon = $mustahik->getOrCreateKupon();

        if ($kupon->checkAndUpdateStatus() === 'hangus') {
            return response()->json([
                'status'  => 'error',
                'message' => "Kupon {$mustahik->nama} sudah kedaluwarsa — terbitkan ulang dulu di halaman Mustahik.",
            ], 422);
        }

        $qrUrl = app(\App\Services\KuponQrService::class)->buatUntukKode($kupon->code);
        $kategori = $mustahik->kategoriMustahik->nama ?? $mustahik->kategori;

        return response()->json([
            'status'   => 'success',
            'message'  => 'QR kupon siap dikirim.',
            'qr_url'   => $qrUrl,
            'data'     => [
                'id'         => $mustahik->id,
                'nama'       => $mustahik->nama,
                'kode_kupon' => $kupon->code,
                'kategori'   => $kategori,
                'status_penerimaan_kupon' => $mustahik->status_penerimaan_kupon,
            ],
            'wa_reply' => "*QR Kupon — {$mustahik->nama}*\n\n"
                . "Kode kupon: *{$kupon->code}*\n"
                . "Kategori: {$kategori}\n\n"
                . 'Gambar QR saya kirim di bawah ini',
        ]);
    }

    // =====================================================================
    // AGENDA / EVENT
    // =====================================================================

    /** GET /api/v1/masjid/admin/agenda?limit= */
    public function agendaIndex(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->query('limit', 50), 200));

        $daftar = Event::orderByDesc('tanggal_mulai')->orderByDesc('id')->limit($limit)->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'  => $daftar->count(),
                'daftar' => $daftar->map(fn (Event $e) => $this->agendaRingkas($e))->values(),
            ],
        ]);
    }

    /** POST /api/v1/masjid/admin/agenda */
    public function agendaStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama'            => 'required|string|max:150',
            'jenis'           => 'nullable|string|max:100',
            'tanggal_mulai'   => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'lokasi'          => 'nullable|string|max:255',
            'deskripsi'       => 'nullable|string',
            'status'          => 'nullable|in:aktif,hide',
            'tampil_di_publik' => 'nullable|boolean',
        ]);

        $validated['jenis'] = $validated['jenis'] ?? 'Umum';
        $validated['status'] = $validated['status'] ?? 'aktif';
        $validated['tampil_di_publik'] = (bool) ($validated['tampil_di_publik'] ?? true);

        $event = Event::create($validated);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Agenda berhasil ditambahkan.',
            'data'     => $this->agendaRingkas($event),
            'wa_reply' => "*Agenda tersimpan*\n\n"
                . "{$event->nama}\n"
                . $event->jenis . "\n"
                . ($event->tanggal_mulai ? '' . $this->tanggalIndo($event->tanggal_mulai) : 'Tanggal belum diisi')
                . ($event->lokasi ? "\n{$event->lokasi}" : ''),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/agenda/{id} */
    public function agendaUpdate(Request $request, $id): JsonResponse
    {
        $event = Event::find($id);

        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => "Agenda dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'nama'            => 'nullable|string|max:150',
            'jenis'           => 'nullable|string|max:100',
            'tanggal_mulai'   => 'nullable|date',
            'tanggal_selesai' => 'nullable|date',
            'lokasi'          => 'nullable|string|max:255',
            'deskripsi'       => 'nullable|string',
            'status'          => 'nullable|in:aktif,hide',
            'tampil_di_publik' => 'nullable|boolean',
        ]);

        $event->fill(array_filter($validated, fn ($v) => $v !== null))->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Agenda berhasil diperbarui.',
            'data'     => $this->agendaRingkas($event->fresh()),
            'wa_reply' => "*Agenda diperbarui*\n\n{$event->nama}\n"
                . ($event->tanggal_mulai ? $this->tanggalIndo($event->tanggal_mulai) : '-'),
        ]);
    }

    /** DELETE /api/v1/masjid/admin/agenda/{id} */
    public function agendaDestroy($id): JsonResponse
    {
        $event = Event::find($id);

        if (! $event) {
            return response()->json([
                'status'  => 'error',
                'message' => "Agenda dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $nama = $event->nama;

        if (strtolower((string) $event->jenis) === 'kurban') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Agenda kurban tidak boleh dihapus dari chat — ubah tanggalnya lewat Pengaturan Sistem.',
            ], 422);
        }

        $event->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Agenda berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'nama' => $nama],
            'wa_reply' => "*Agenda dihapus*\n\n{$nama}",
        ]);
    }

    // =====================================================================
    // Helper
    // =====================================================================

    /**
     * ID user super_admin pemanggil (dari header X-Caller-Kontak yang sudah
     * diverifikasi middleware). Fallback 1 bila tak terbaca.
     */
    protected function callerId(Request $request): int
    {
        $kontak = preg_replace('/\D+/', '', (string) $request->header('X-Caller-Kontak', '')) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        if ($kontak === '') {
            return auth()->id() ?? 1;
        }

        return (int) (\App\Models\User::where('kontak', $kontak)->value('id') ?? auth()->id() ?? 1);
    }

    /**
     * Terima kategori berupa ID atau NAMA (bot tidak selalu tahu ID).
     */
    protected function resolveKategori($id, ?string $nama): ?KategoriMustahik
    {
        if (! empty($id)) {
            $kategori = KategoriMustahik::find($id);

            if ($kategori && $kategori->status === 'aktif') {
                return $kategori;
            }

            return null;
        }

        $nama = trim((string) $nama);

        if ($nama === '') {
            return null;
        }

        return KategoriMustahik::aktif()
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->first();
    }

    /**
     * Kolom legacy `mustahik.kategori` = ENUM('fakir','miskin','dhuafa','other').
     * Nama kategori dinamis (mis. "Fakir", "Yatim") harus dipetakan ke enum ini
     * agar insert tidak gagal ("Data truncated for column 'kategori'").
     */
    protected function kategoriLegacyEnum(string $namaKategori): string
    {
        $nama = strtolower(trim($namaKategori));

        return in_array($nama, ['fakir', 'miskin', 'dhuafa', 'other'], true) ? $nama : 'other';
    }

    /**
     * Format tanggal dari string/Carbon → string format tertentu.
     * (`tanggal_jadwal` petugas TIDAK di-cast Eloquent → masih string.)
     */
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

    protected function mustahikRingkas(Mustahik $m): array
    {
        return [
            'id'            => $m->id,
            'kode_kupon'    => $m->kode_kupon,
            'nama'          => $m->nama,
            'kategori'      => $m->kategoriMustahik->nama ?? $m->kategori,
            'kontak'        => $m->kontak,
            'alamat'        => $m->alamat,
            'tanggungan'    => $m->tanggungan,
            'status_kupon'  => $m->status_penerimaan_kupon,
        ];
    }

    protected function petugasRingkas(PetugasJumatan $p): array
    {
        return [
            'id'             => $p->id,
            'nama'           => $p->nama,
            'jabatan'        => $p->jabatan,
            'kontak'         => $p->kontak,
            'tanggal_jadwal' => $this->formatTanggal($p->tanggal_jadwal),
            'foto_url'       => $p->foto_url,
        ];
    }

    protected function agendaRingkas(Event $e): array
    {
        return [
            'id'                => $e->id,
            'nama'              => $e->nama,
            'jenis'             => $e->jenis,
            'tanggal_mulai'     => $this->formatTanggal($e->tanggal_mulai, 'Y-m-d H:i'),
            'tanggal_selesai'   => $this->formatTanggal($e->tanggal_selesai, 'Y-m-d H:i'),
            'lokasi'            => $e->lokasi,
            'status'            => $e->status,
            'tampil_di_publik'  => (bool) $e->tampil_di_publik,
        ];
    }

    protected function tanggalIndo($tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        return Carbon::parse($tanggal)->translatedFormat('l, d F Y');
    }
}
