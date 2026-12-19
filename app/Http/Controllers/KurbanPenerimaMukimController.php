<?php

namespace App\Http\Controllers;

use App\Models\Jemaah;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Services\KurbanDistribusiService;
use Illuminate\Http\Request;

/**
 * Penerima kurban dari kalangan JAMA'AH MUKIM (2026-09-22).
 *
 * Sebelumnya pembagian daging kurban hanya menyasar tabel `mustahik`,
 * sehingga warga mukim (tabel `jemaah`) tidak pernah ikut menerima kupon/jatah.
 * Halaman & aksi di controller ini melengkapi modul kurban agar penerima bisa
 * dipilih dari mustahik, jemaah mukim, atau keduanya.
 */
class KurbanPenerimaMukimController extends Controller
{
    public function __construct(private KurbanDistribusiService $distribusiService)
    {
    }

    /**
     * Daftar calon penerima: mustahik terverifikasi + jemaah mukim.
     */
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q', ''));

        $daftarMukim = Jemaah::with(['kupons.kurban'])
            ->where('status_mukim', 'mukim')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', '%' . $cari . '%')
                        ->orWhere('kontak', 'like', '%' . $cari . '%')
                        ->orWhere('alamat', 'like', '%' . $cari . '%');
                });
            })
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        $statistik = [
            'mukim'         => Jemaah::where('status_mukim', 'mukim')->count(),
            'mukim_jiwa'    => (int) Jemaah::where('status_mukim', 'mukim')->sum('tanggungan'),
            'sudah_kupon'   => Jemaah::where('status_mukim', 'mukim')->where('status_penerimaan_kupon', 'sudah_terima')->count(),
            'belum_kupon'   => Jemaah::where('status_mukim', 'mukim')->where('status_penerimaan_kupon', '!=', 'sudah_terima')->count(),
            'kupon_jemaah'  => KurbanKupon::whereNotNull('jemaah_id')->count(),
            'kupon_aktif'   => KurbanKupon::whereNotNull('jemaah_id')->where('status', 'aktif')->count(),
        ];

        $daftarKurban = Kurban::orderByDesc('id')->limit(25)->get();

        return view('admin.kurban.penerima-mukim', compact('daftarMukim', 'statistik', 'daftarKurban', 'cari'));
    }

    /**
     * Terbitkan kupon untuk jemaah mukim terpilih (atau semua mukim).
     */
    public function terbitkan(Request $request)
    {
        $validated = $request->validate([
            'kurban_id'       => 'required|integer|exists:kurban,id',
            'jemaah_ids'      => 'nullable|array',
            'jemaah_ids.*'    => 'integer',
            'semua_mukim'     => 'nullable|boolean',
            'masa_berlaku_hari' => 'nullable|integer|min:1|max:60',
        ], [
            'kurban_id.required' => 'Pilih dulu hewan kurban yang dibagikan.',
            'kurban_id.exists'   => 'Data kurban yang dipilih tidak ditemukan.',
        ]);

        $kurban = Kurban::find($validated['kurban_id']);

        if ((float) ($kurban->berat_bersih ?? 0) <= 0) {
            return redirect()->back()->withErrors([
                'kurban_id' => 'Berat bersih daging kurban "' . $kurban->tracking_code . '" belum diisi. Isi dulu di halaman Manajemen Kurban sebelum menerbitkan kupon.',
            ])->withInput();
        }

        $payload = [
            'kurban_id'         => $kurban->id,
            'sumber_penerima'   => 'jemaah',
            'masa_berlaku_hari' => $validated['masa_berlaku_hari'] ?? 10,
        ];

        if (!empty($validated['jemaah_ids'])) {
            $payload['jemaah_ids'] = $validated['jemaah_ids'];
        }

        $hasil = $this->distribusiService->distributeCoupons($payload);

        if (($hasil['status'] ?? null) !== 'success') {
            return redirect()->back()->withErrors(['jemaah_ids' => $hasil['message'] ?? 'Gagal menerbitkan kupon.'])->withInput();
        }

        return redirect()->route('admin.kurban.penerima')
            ->with('success', $hasil['message'] . ' Jatah per penerima: ' . number_format($hasil['jatah_per_penerima_gram'] ?? 0, 0, ',', '.') . ' gram.');
    }
}
