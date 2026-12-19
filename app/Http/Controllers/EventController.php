<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    /**
     * Tampilkan daftar event.
     */
    public function index(Request $request)
    {
        $events = Event::orderBy('tanggal_mulai', 'asc')->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $events,
            ], 200);
        }

        return view('events.index', compact('events'));
    }

    /**
     * Form tambah event.
     */
    public function create()
    {
        $event = new Event();

        return view('events.form', [
            'event' => $event,
            'mode' => 'create',
            'action' => route('events.store'),
        ]);
    }

    /**
     * Simpan event baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'label' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'waktu_mulai' => ['nullable', 'string'],
            'tanggal_selesai' => ['nullable', 'date'],
            'waktu_selesai' => ['nullable', 'string'],
            'tanggal_penyembelihan' => ['nullable', 'date'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'highlight' => ['nullable', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['nullable', 'in:aktif,hide'],
            'tampil_di_publik' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['tanggal_mulai']) && !empty($validated['waktu_mulai'])) {
            $validated['tanggal_mulai'] = $validated['tanggal_mulai'] . ' ' . $validated['waktu_mulai'];
        }
        if (!empty($validated['tanggal_selesai']) && !empty($validated['waktu_selesai'])) {
            $validated['tanggal_selesai'] = $validated['tanggal_selesai'] . ' ' . $validated['waktu_selesai'];
        }
        unset($validated['waktu_mulai'], $validated['waktu_selesai']);

        // Jika event Kurban, tanggal pendaftaran dihitung otomatis jika belum diset
        if (
            strtolower($validated['jenis']) === 'kurban'
            && !empty($validated['tanggal_penyembelihan'])
        ) {
            $tanggalPenyembelihan = \Carbon\Carbon::parse($validated['tanggal_penyembelihan']);
            if (empty($validated['tanggal_mulai'])) {
                $validated['tanggal_mulai'] = $tanggalPenyembelihan->copy()->subMonth()->startOfDay();
            }
            if (empty($validated['tanggal_selesai'])) {
                $validated['tanggal_selesai'] = $tanggalPenyembelihan->copy()->subDays(3)->endOfDay();
            }
        }

        $validated['status'] = $validated['status'] ?? 'aktif';
        $validated['tampil_di_publik'] = $request->has('tampil_di_publik') ? true : false;

        $event = Event::create($validated);

        if (
            strtolower($event->jenis) === 'kurban'
            || str_contains(strtolower($event->nama), 'kurban')
            || str_contains(strtolower($event->nama), 'idul adha')
        ) {
            if ($event->tanggal_mulai) {
                app(\App\Services\SettingsService::class)->syncQurbanDates(
                    startDate: $event->tanggal_mulai->format('Y-m-d'),
                    endDate: $event->tanggal_selesai?->format('Y-m-d')
                );
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Agenda berhasil ditambahkan.',
                'data' => $event,
            ], 201);
        }

        // Dokumentasi (foto kegiatan) bisa langsung diunggah saat membuat agenda.
        $this->simpanDokumentasi($request, $event);

        return redirect()->route('events.index')->with('success', 'Agenda berhasil ditambahkan.');
    }
    /**
     * Tampilkan detail event.
     */
    public function show(Request $request, $event)
    {
        if (! $event instanceof Event) {
            $event = Event::findOrFail($event);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $event,
            ], 200);
        }

        return view('events.show', compact('event'));
    }

    /**
     * Form edit event.
     */
    public function edit($event)
    {
        if (! $event instanceof Event) {
            $event = Event::findOrFail($event);
        }

        return view('events.form', [
            'event' => $event,
            'mode' => 'edit',
            'action' => route('events.update', $event),
        ]);
    }

    /**
     * Update event.
     */
    public function update(Request $request, $event)
    {
        if (! $event instanceof Event) {
            $event = Event::findOrFail($event);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'label' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'waktu_mulai' => ['nullable', 'string'],
            'tanggal_selesai' => ['nullable', 'date'],
            'waktu_selesai' => ['nullable', 'string'],
            'tanggal_penyembelihan' => ['nullable', 'date'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'highlight' => ['nullable', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['nullable', 'in:aktif,hide'],
            'tampil_di_publik' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['tanggal_mulai']) && !empty($validated['waktu_mulai'])) {
            $validated['tanggal_mulai'] = $validated['tanggal_mulai'] . ' ' . $validated['waktu_mulai'];
        }
        if (!empty($validated['tanggal_selesai']) && !empty($validated['waktu_selesai'])) {
            $validated['tanggal_selesai'] = $validated['tanggal_selesai'] . ' ' . $validated['waktu_selesai'];
        }
        unset($validated['waktu_mulai'], $validated['waktu_selesai']);

        // Jika event Kurban, tanggal pendaftaran dihitung otomatis jika belum diset
        if (
            strtolower($validated['jenis']) === 'kurban'
            && !empty($validated['tanggal_penyembelihan'])
        ) {
            $tanggalPenyembelihan = \Carbon\Carbon::parse($validated['tanggal_penyembelihan']);
            if (empty($validated['tanggal_mulai'])) {
                $validated['tanggal_mulai'] = $tanggalPenyembelihan->copy()->subMonth()->startOfDay();
            }
            if (empty($validated['tanggal_selesai'])) {
                $validated['tanggal_selesai'] = $tanggalPenyembelihan->copy()->subDays(3)->endOfDay();
            }
        }

        $validated['status'] = $validated['status'] ?? $event->status ?? 'aktif';
        $validated['tampil_di_publik'] = $request->has('tampil_di_publik') ? true : false;

        $event->update($validated);
        $targetEvent = $event->fresh() ?? $event;

        if (
            strtolower((string) ($targetEvent->jenis ?? '')) === 'kurban'
            || str_contains(strtolower((string) ($targetEvent->nama ?? '')), 'kurban')
            || str_contains(strtolower((string) ($targetEvent->nama ?? '')), 'idul adha')
        ) {
            if ($targetEvent->tanggal_mulai) {
                app(\App\Services\SettingsService::class)->syncQurbanDates(
                    startDate: $targetEvent->tanggal_mulai->format('Y-m-d'),
                    endDate: $targetEvent->tanggal_selesai?->format('Y-m-d')
                );
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Agenda berhasil diperbarui.',
                'data' => $targetEvent,
            ], 200);
        }

        // Unggah/hapus dokumentasi + pemilihan sampul (galeri per event).
        $this->simpanDokumentasi($request, $targetEvent);

        return redirect()->route('events.index')->with('success', 'Agenda berhasil diperbarui.');
    }

    /**
     * Kelola DOKUMENTASI agenda: unggah foto baru, hapus foto terpilih, pilih sampul.
     *
     * Dipakai oleh form agenda (create/update) maupun halaman detail agenda.
     * Foto disimpan di storage/app/public/dokumentasi-kegiatan/<id agenda>/ dan
     * dicatat sebagai path relatif pada kolom `galeri` (JSON) + `gambar_url` (sampul).
     */
    private function simpanDokumentasi(Request $request, Event $event): void
    {
        $galeri = collect($event->galeri ?? []);
        $berubah = false;

        // 1) Hapus foto terpilih
        foreach ((array) $request->input('hapus_foto', []) as $berkas) {
            if (! $galeri->contains($berkas)) {
                continue;
            }
            Storage::disk('public')->delete($berkas);
            $galeri = $galeri->reject(fn ($g) => $g === $berkas)->values();
            if ($event->gambar_url === $berkas) {
                $event->gambar_url = $galeri->first();
            }
            $berubah = true;
        }

        // 2) Unggah foto baru
        if ($request->hasFile('dokumentasi')) {
            $request->validate([
                'dokumentasi'   => ['array'],
                'dokumentasi.*' => ['image', 'mimes:jpeg,jpg,png,webp,heic,heif', 'max:6144'],
            ], [
                'dokumentasi.*.image' => 'Berkas dokumentasi harus berupa gambar.',
                'dokumentasi.*.max'   => 'Ukuran tiap foto maksimal 6 MB.',
            ]);

            foreach ($request->file('dokumentasi') as $berkas) {
                if (! $berkas || ! $berkas->isValid()) {
                    continue;
                }
                $nama = time() . '_' . uniqid() . '.' . strtolower($berkas->getClientOriginalExtension() ?: 'jpg');
                $path = $berkas->storeAs('dokumentasi-kegiatan/' . $event->id, $nama, 'public');
                $galeri->push($path);
                if (! $event->gambar_url) {
                    $event->gambar_url = $path;   // foto pertama otomatis jadi sampul
                }
                $berubah = true;
            }
        }

        // 3) Pilih sampul
        $sampul = $request->input('sampul');
        if ($sampul && $galeri->contains($sampul)) {
            $event->gambar_url = $sampul;
            $berubah = true;
        }

        if ($berubah) {
            $event->galeri = $galeri->unique()->values()->all();
            $event->save();
        }
    }

    /**
     * Hapus event.
     */
    public function destroy(Request $request, $event)
    {
        if (! $event instanceof Event) {
            $event = Event::findOrFail($event);
        }

        $event->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Event berhasil dihapus.',
            ], 200);
        }

        return redirect()
            ->route('events.index')
            ->with('success', 'Event berhasil dihapus.');
    }
}
