<?php

namespace App\Http\Controllers;

use App\Models\Kurban;
use App\Services\KurbanSlotService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Halaman admin FR-KRB-12: alokasi multi-slot sapi, usulan penempatan,
 * dan skenario darurat (reshuffle / konversi / subsidi sapi gantung).
 *
 * Hak akses (lihat routes/web.php):
 *  - GET  /ui/kurban/slot-sapi              → super_admin | marbot (informasi)
 *  - POST (alokasi/subsidi/konversi/reshuffle) → super_admin saja
 *    (FR-KRB-12: usulan sistem, konfirmasi/ubah oleh Super Admin).
 */
class KurbanSlotController extends Controller
{
    public function __construct(protected KurbanSlotService $service)
    {
    }

    public function index(Request $request)
    {
        $kelompok = (string) $request->query('kelompok', '');
        $terpilih = $kelompok !== '' ? $this->service->ringkasan($kelompok) : null;

        $usulan = null;
        if ($request->filled('usulan_jumlah')) {
            try {
                $usulan = $this->service->usulanPenempatan((int) $request->query('usulan_jumlah'));
            } catch (ValidationException $e) {
                $usulan = ['error' => collect($e->errors())->flatten()->first()];
            }
        }

        return view('admin.kurban.slot-sapi', [
            'kuota' => $this->service->kuota(),
            'daftarSapi' => $this->service->daftarSemua(),
            'sapiGantung' => $this->service->daftarSapiGantung(),
            'terpilih' => $terpilih,
            'usulan' => $usulan,
            'daftarShohibul' => Kurban::where('jenis_hewan', 'sapi')->orderByDesc('id')->limit(100)->get(),
        ]);
    }

    public function alokasi(Request $request)
    {
        $validated = $request->validate([
            'kelompok' => 'nullable|string|max:50',
            'nama_shohibul' => 'required|string|max:150',
            'jumlah_slot' => 'required|integer|min:1',
            'opsi_daging' => 'nullable|in:sepertiga,paha,diserahkan',
            'kurban_id' => 'nullable|integer|exists:kurban,id',
            'catatan' => 'nullable|string|max:255',
        ]);

        return $this->jalankan(
            fn () => $this->service->alokasikan($validated),
            'Slot berhasil ditempatkan.'
        );
    }

    public function reshuffle(Request $request)
    {
        $validated = $request->validate([
            'kelompok_asal' => 'required|string|max:50',
            'kelompok_tujuan' => 'required|string|max:50',
            'jumlah_slot' => 'required|integer|min:1',
            'slot_id' => 'nullable|integer',
        ]);

        return $this->jalankan(
            fn () => $this->service->reshuffle(
                $validated['kelompok_asal'],
                $validated['kelompok_tujuan'],
                (int) $validated['jumlah_slot'],
                $validated['slot_id'] ?? null
            ),
            'Slot berhasil dipindahkan.'
        );
    }

    public function subsidi(Request $request)
    {
        $validated = $request->validate([
            'kelompok' => 'required|string|max:50',
            'nama_donatur' => 'nullable|string|max:150',
            'catatan' => 'nullable|string|max:255',
        ]);

        return $this->jalankan(
            fn () => $this->service->subsidi(
                $validated['kelompok'],
                ($validated['nama_donatur'] ?? null) ?: 'Hamba Allah',
                $validated['catatan'] ?? null
            ),
            'Sisa slot sapi berhasil disubsidi (ditutup atas nama Hamba Allah).'
        );
    }

    public function konversi(Request $request)
    {
        $validated = $request->validate([
            'kelompok' => 'required|string|max:50',
            'jumlah_slot' => 'required|integer|min:1',
            'slot_id' => 'nullable|integer',
            'tipe_paket' => 'nullable|in:standar,premium',
            'status_pembayaran' => 'nullable|in:belum_bayar,menunggu_verifikasi,lunas',
        ]);

        return $this->jalankan(
            fn () => $this->service->konversiKeKambing(
                $validated['kelompok'],
                (int) $validated['jumlah_slot'],
                $validated['slot_id'] ?? null,
                $validated['tipe_paket'] ?? 'standar',
                $validated['status_pembayaran'] ?? 'belum_bayar'
            ),
            'Slot sapi berhasil dikonversi menjadi pendaftaran kambing.'
        );
    }

    /**
     * Jalankan aksi service; ringkas pesan sukses / teruskan error validasi.
     */
    protected function jalankan(callable $aksi, string $pesanSukses)
    {
        try {
            $hasil = $aksi();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', $pesanSukses.' '.$this->ringkasHasil($hasil));
    }

    protected function ringkasHasil(mixed $hasil): string
    {
        if ($hasil instanceof \App\Models\KurbanSapiSlot) {
            return "Sapi {$hasil->kelompok}: {$hasil->jumlah_slot} slot untuk {$hasil->nama_shohibul}.";
        }

        if (is_array($hasil) && isset($hasil['kambing'])) {
            return count($hasil['kambing']).' pendaftaran kambing dibuat.';
        }

        if (is_array($hasil) && isset($hasil['tujuan']['terisi'])) {
            return "Tujuan {$hasil['tujuan']['kelompok']} terisi {$hasil['tujuan']['terisi']}/{$hasil['tujuan']['kuota']}.";
        }

        return '';
    }
}
