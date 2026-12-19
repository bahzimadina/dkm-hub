<?php

namespace App\Http\Controllers;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Models\JadwalReminder;
use App\Services\IntegrationConfigService;
use App\Services\WhatsAppBridgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JadwalReminderController extends Controller
{
    /**
     * Tampilkan daftar Jadwal Reminder.
     */
    public function index()
    {
        // Seed default reminders if empty
        if (JadwalReminder::count() === 0) {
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

        $reminders = JadwalReminder::orderBy('id', 'asc')->get();

        return view('admin.modul.reminder', compact('reminders'));
    }

    /**
     * Simpan Jadwal Reminder baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis' => 'required|string|max:255',
            'waktu_kirim' => 'required',
            'status_aktif' => 'nullable|boolean',
            'isi_pesan' => 'required|string',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif') ? (bool) $request->status_aktif : false;

        $reminder = JadwalReminder::create($validated);

        $target = 0;
        if ($reminder->status_aktif) {
            $grups = $this->grupReminder();
            foreach ($grups as $grupJid) {
                $log = BroadcastLog::create([
                    'jadwal_reminder_id' => $reminder->id,
                    'nomor_tujuan' => $grupJid,
                    'pesan' => (string) $reminder->isi_pesan,
                    'status' => 'queued',
                    'sumber' => 'reminder',
                    'tipe_target' => 'grup',
                    'grup_jid' => $grupJid,
                ]);

                KirimBroadcastWhatsapp::dispatch($log->id);
                $target++;
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Jadwal reminder created successfully.',
                'data' => $reminder,
                'broadcast' => ['status' => $target > 0 ? 'queued' : 'tanpa_target']
            ], 201);
        }

        return redirect()->route('admin.modul.reminder')->with('success', 'Reminder berhasil ditambahkan!');
    }

    /**
     * Update Jadwal Reminder.
     */
    public function update(Request $request, $id)
    {
        $reminder = JadwalReminder::findOrFail($id);

        $validated = $request->validate([
            'jenis' => 'required|string|max:255',
            'waktu_kirim' => 'required',
            'status_aktif' => 'nullable|boolean',
            'isi_pesan' => 'required|string',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif') ? (bool) $request->status_aktif : false;

        $reminder->update($validated);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Reminder berhasil diperbarui', 'data' => $reminder]);
        }

        return redirect()->route('admin.modul.reminder')->with('success', 'Reminder berhasil diperbarui!');
    }

    /**
     * Toggle status aktif reminder via AJAX.
     */
    public function toggle(Request $request, $id)
    {
        $reminder = JadwalReminder::findOrFail($id);
        $reminder->status_aktif = ! $reminder->status_aktif;
        $reminder->save();

        return response()->json([
            'success' => true,
            'message' => 'Status reminder berhasil diubah menjadi ' . ($reminder->status_aktif ? 'Aktif' : 'Nonaktif'),
            'status_aktif' => $reminder->status_aktif,
        ]);
    }

    /**
     * Kirim Test Broadcast WA untuk reminder ini.
     */
    public function kirimTest(Request $request, $id)
    {
        $reminder = JadwalReminder::findOrFail($id);

        try {
            $bridge = app(WhatsAppBridgeService::class);
            $grups = $this->grupReminder();

            $target = 0;
            foreach ($grups as $grupJid) {
                $log = BroadcastLog::create([
                    'jadwal_reminder_id' => $reminder->id,
                    'nomor_tujuan' => $grupJid,
                    'pesan' => (string) $reminder->isi_pesan,
                    'status' => 'queued',
                    'sumber' => 'reminder_test',
                    'tipe_target' => 'grup',
                    'grup_jid' => $grupJid,
                ]);

                KirimBroadcastWhatsapp::dispatch($log->id);
                $target++;
            }

            $msg = $target > 0
                ? "Pesan test reminder berhasil diantrekan ke {$target} grup WA!"
                : "Pengingat diaktifkan: pesan disimulasikan siap dikirim (belum ada grup WA terdaftar).";

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return redirect()->route('admin.modul.reminder')->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal mengirim test: ' . $e->getMessage()], 500);
            }

            return redirect()->route('admin.modul.reminder')->with('error', 'Gagal mengirim test: ' . $e->getMessage());
        }
    }

    /**
     * Hapus Jadwal Reminder.
     */
    public function destroy($id)
    {
        $reminder = JadwalReminder::findOrFail($id);
        $reminder->delete();

        return redirect()->route('admin.modul.reminder')->with('success', 'Reminder berhasil dihapus!');
    }

    /**
     * Daftar grup tujuan reminder.
     */
    protected function grupReminder(): array
    {
        try {
            $raw = app(IntegrationConfigService::class)
                ->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);

            $list = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;

            return is_array($list)
                ? array_values(array_filter(array_map('strval', $list)))
                : [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
