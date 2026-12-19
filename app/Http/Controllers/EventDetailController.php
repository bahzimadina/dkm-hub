<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\KasTransaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Detail agenda: laporan keuangan & dokumentasi per event.
 *
 * Transaksi kas ditautkan secara fleksibel:
 * 1. Foreign Key eksplisit (`event_id` atau `agenda_id`).
 * 2. Pencocokan teks nama/slug pada kolom `sumber_event` atau `sumber`.
 * 3. Fallback pencocokan nama event pada kolom `keterangan`.
 */
class EventDetailController extends Controller
{
    public function show(Request $request, Event $event)
    {
        $dasar = $this->bangunQueryTransaksiEvent($event);

        $jumlahTransaksi = (int) (clone $dasar)->count();
        $totalPemasukan = (float) (clone $dasar)->where('kas_transaksi.tipe', 'pemasukan')->sum('kas_transaksi.nominal');
        $totalPengeluaran = (float) (clone $dasar)->where('kas_transaksi.tipe', 'pengeluaran')->sum('kas_transaksi.nominal');
        $saldoAgenda = $totalPemasukan - $totalPengeluaran;

        $ringkas = [
            'jumlah'          => $jumlahTransaksi,
            'total_transaksi' => $jumlahTransaksi,
            'pemasukan'       => $totalPemasukan,
            'total_masuk'     => $totalPemasukan,
            'pengeluaran'     => $totalPengeluaran,
            'total_keluar'    => $totalPengeluaran,
            'saldo'           => $saldoAgenda,
            'saldo_agenda'    => $saldoAgenda,
        ];

        // Rincian per akun (COA) ? komposisi biaya & pendapatan event
        $perAkun = (clone $dasar)
            ->leftJoin('kas_akuns', 'kas_akuns.id', '=', 'kas_transaksi.akun_id')
            ->select(
                DB::raw("COALESCE(kas_akuns.kode, '-') as kode"),
                DB::raw("COALESCE(kas_akuns.nama, 'Tanpa akun') as nama"),
                DB::raw("SUM(CASE WHEN kas_transaksi.tipe = 'pemasukan' THEN kas_transaksi.nominal ELSE 0 END) as masuk"),
                DB::raw("SUM(CASE WHEN kas_transaksi.tipe = 'pengeluaran' THEN kas_transaksi.nominal ELSE 0 END) as keluar"),
                DB::raw('COUNT(kas_transaksi.id) as jumlah')
            )
            ->groupBy('kode', 'nama')
            ->orderByDesc('masuk')
            ->orderByDesc('keluar')
            ->get();

        $transaksi = (clone $dasar)
            ->with(['akun', 'dompet'])
            ->orderBy('kas_transaksi.tanggal', 'desc')
            ->orderBy('kas_transaksi.id', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.modul.agenda-detail', compact(
            'event',
            'ringkas',
            'perAkun',
            'transaksi',
            'jumlahTransaksi',
            'totalPemasukan',
            'totalPengeluaran',
            'saldoAgenda'
        ));
    }

    /**
     * Membangun query dasar transaksi kas yang bertaut ke event/agenda
     * secara fleksibel (Foreign Key dan/atau pencocokan teks nama/slug/keterangan).
     */
    protected function bangunQueryTransaksiEvent(Event $event): Builder
    {
        $kolomKas = Schema::getColumnListing('kas_transaksi');
        $hasEventId = in_array('event_id', $kolomKas, true);
        $hasAgendaId = in_array('agenda_id', $kolomKas, true);
        $hasSumberEvent = in_array('sumber_event', $kolomKas, true);
        $hasSumber = in_array('sumber', $kolomKas, true);

        $eventId = (int) $event->id;
        $eventNama = trim((string) $event->nama);
        $eventSlug = trim((string) ($event->slug ?? Str::slug($eventNama)));
        $namaLower = strtolower($eventNama);
        $slugLower = strtolower($eventSlug);

        return KasTransaksi::where(function (Builder $q) use (
            $eventId,
            $namaLower,
            $slugLower,
            $hasEventId,
            $hasAgendaId,
            $hasSumberEvent,
            $hasSumber
        ) {
            $isFirst = true;

            // 1. Foreign Key eksplisit: event_id
            if ($hasEventId) {
                $q->where('kas_transaksi.event_id', $eventId);
                $isFirst = false;
            }

            // 2. Foreign Key: agenda_id (jika kolom ada pada skema)
            if ($hasAgendaId) {
                if ($isFirst) {
                    $q->where('kas_transaksi.agenda_id', $eventId);
                    $isFirst = false;
                } else {
                    $q->orWhere('kas_transaksi.agenda_id', $eventId);
                }
            }

            // 3. Kolom sumber_event (jika ada pada skema)
            if ($hasSumberEvent) {
                $closureSumberEvent = function (Builder $sq) use ($namaLower, $slugLower) {
                    if ($namaLower !== '') {
                        $sq->whereRaw('LOWER(kas_transaksi.sumber_event) = ?', [$namaLower]);
                    }
                    if ($slugLower !== '' && $slugLower !== $namaLower) {
                        $sq->orWhereRaw('LOWER(kas_transaksi.sumber_event) = ?', [$slugLower]);
                    }
                };

                if ($isFirst) {
                    $q->where($closureSumberEvent);
                    $isFirst = false;
                } else {
                    $q->orWhere($closureSumberEvent);
                }
            }

            // 4. Kolom sumber (tersedia pada kas_transaksi)
            if ($hasSumber) {
                $closureSumber = function (Builder $sq) use ($eventId, $namaLower, $slugLower) {
                    // Kecualikan sumber umum sistem agar tidak terjadi false positive
                    $sq->whereNotIn(DB::raw('LOWER(kas_transaksi.sumber)'), [
                        'kas_umum', 'manual', 'otomatis', 'kotak_amal', 'kencleng', 'transfer', 'tunai'
                    ]);
                    $sq->where(function (Builder $sub) use ($eventId, $namaLower, $slugLower) {
                        if ($namaLower !== '') {
                            $sub->whereRaw('LOWER(kas_transaksi.sumber) = ?', [$namaLower]);
                        }
                        if ($slugLower !== '' && $slugLower !== $namaLower) {
                            $sub->orWhereRaw('LOWER(kas_transaksi.sumber) = ?', [$slugLower]);
                        }
                        $sub->orWhere('kas_transaksi.sumber', 'event_' . $eventId)
                            ->orWhere('kas_transaksi.sumber', (string) $eventId);

                        if (strlen($namaLower) >= 4) {
                            $sub->orWhereRaw('LOWER(kas_transaksi.sumber) LIKE ?', ['%' . $namaLower . '%']);
                        }
                    });
                };

                if ($isFirst) {
                    $q->where($closureSumber);
                    $isFirst = false;
                } else {
                    $q->orWhere($closureSumber);
                }
            }

            // 5. Pencocokan nama event pada kolom keterangan (fallback jika FK belum terisi)
            $commonWords = ['kegiatan', 'agenda', 'masjid', 'umum', 'donasi', 'infaq', 'zakat', 'kurban'];
            if (strlen($namaLower) >= 5 && !in_array($namaLower, $commonWords, true)) {
                $closureKeterangan = function (Builder $sq) use ($namaLower) {
                    $sq->whereRaw('LOWER(kas_transaksi.keterangan) LIKE ?', ['%' . $namaLower . '%']);
                };

                if ($isFirst) {
                    $q->where($closureKeterangan);
                    $isFirst = false;
                } else {
                    $q->orWhere($closureKeterangan);
                }
            }
        });
    }

    /** Unggah dokumentasi tambahan langsung dari halaman detail agenda. */
    public function unggahDokumentasi(Request $request, Event $event)
    {
        $request->validate([
            'dokumentasi'   => ['required', 'array'],
            'dokumentasi.*' => ['image', 'mimes:jpeg,jpg,png,webp,heic,heif', 'max:6144'],
        ], [
            'dokumentasi.required' => 'Pilih minimal satu foto dokumentasi.',
            'dokumentasi.*.image'  => 'Berkas dokumentasi harus berupa gambar.',
            'dokumentasi.*.max'    => 'Ukuran tiap foto maksimal 6 MB.',
        ]);

        $galeri = collect($event->galeri ?? []);
        $jumlah = 0;

        foreach ($request->file('dokumentasi') as $berkas) {
            if (! $berkas || ! $berkas->isValid()) {
                continue;
            }
            $nama = time() . '_' . uniqid() . '.' . strtolower($berkas->getClientOriginalExtension() ?: 'jpg');
            $path = $berkas->storeAs('dokumentasi-kegiatan/' . $event->id, $nama, 'public');
            $galeri->push($path);
            $jumlah++;
        }

        if ($jumlah > 0) {
            $event->galeri = $galeri->unique()->values()->all();
            if (! $event->gambar_url) {
                $event->gambar_url = $galeri->first();   // foto pertama jadi sampul
            }
            $event->save();
        }

        return redirect()
            ->route('admin.modul.agenda.show', $event)
            ->with('success', $jumlah . ' foto dokumentasi ditambahkan.');
    }

    /** Hapus satu foto dokumentasi agenda. */
    public function hapusDokumentasi(Request $request, Event $event)
    {
        $berkas = (string) $request->input('berkas');
        $galeri = collect($event->galeri ?? []);

        if ($berkas !== '' && $galeri->contains($berkas)) {
            Storage::disk('public')->delete($berkas);
            $galeri = $galeri->reject(fn ($g) => $g === $berkas)->values();

            $event->galeri = $galeri->all();
            if ($event->gambar_url === $berkas) {
                $event->gambar_url = $galeri->first();
            }
            $event->save();
        }

        return redirect()
            ->route('admin.modul.agenda.show', $event)
            ->with('success', 'Foto dokumentasi dihapus.');
    }
}
