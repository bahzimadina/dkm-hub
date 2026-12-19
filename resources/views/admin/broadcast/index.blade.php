@extends('layouts.panel')

@section('title', 'Broadcast WhatsApp: DKM Hub Admin')
@section('page-title', 'Broadcast WhatsApp')
@section('page-subtitle', 'Kirim pengumuman ke grup + semua anggotanya, dan atur reminder otomatis H-1 hari besar')

@section('content')

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Broadcast WhatsApp</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-primary">Broadcast WhatsApp</h1>
        <p class="text-on-surface-variant text-sm mt-0.5">Kirim pengumuman ke grup dan kelola pengingat otomatis</p>
    </div>
</div>

@if (session('success'))
    <x-m3.notifikasi tipe="success" class="mb-5">
        {{ session('success') }}
    </x-m3.notifikasi>
@endif
@if (session('warning'))
    <div class="mb-5 text-sm text-on-warning-container bg-warning-container/70 border border-warning/30 rounded-2xl px-5 py-3.5 shadow-xs">
        <span class="font-semibold">⚠️ {{ session('warning') }}</span>
        @if (session('gagal_detail'))
            <ul class="list-disc ml-5 mt-1 text-xs space-y-0.5">
                @foreach (session('gagal_detail') as $g) <li>{{ $g }}</li> @endforeach
            </ul>
        @endif
    </div>
@endif
@if ($errors->any())
    <div class="mb-5 text-sm text-on-error-container bg-error-container/70 border border-error/30 rounded-2xl px-5 py-3.5 shadow-xs">
        @foreach ($errors->all() as $e) <p>• {{ $e }}</p> @endforeach
    </div>
@endif

{{-- ===================== FORM BROADCAST ===================== --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs mb-6">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-primary-container/30 border border-primary/20 flex items-center justify-center text-primary">
            <span class="material-symbols-outlined text-[22px]">campaign</span>
        </div>
        <div>
            <h3 class="font-bold text-on-surface text-sm">Kirim ke Grup + Anggota</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Satu pesan → dikirim ke grup dan/atau pribadi ke tiap anggota grup</p>
        </div>
    </div>

    <form action="{{ route('admin.broadcast.send') }}" method="POST" class="p-6 space-y-5"
          onsubmit="return konfirmasiHapusForm(this, 'Kirim broadcast sekarang? Pesan akan terkirim ke grup dan anggota yang dipilih.');">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">ID Grup WhatsApp</label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="grup_jid" id="grup_jid" required placeholder="contoh: 120363430663023529@g.us (atau angka polos)"
                       class="flex-1 border border-outline-variant rounded-xl px-4 py-2.5 text-sm font-mono bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                <x-m3.tombol type="button" onclick="previewGrup()" jenis="outline" ukuran="aksi" ikon="group">
                    Ambil Anggota
                </x-m3.tombol>
            </div>
            <p id="previewInfo" class="text-[11px] text-on-surface-variant mt-1.5">Klik "Ambil Anggota" untuk memastikan grup terhubung sebelum kirim.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Isi Pesan</label>
            <textarea name="pesan" rows="4" required minlength="3" maxlength="4000" placeholder="Tulis pesan pengumuman di sini…"
                      class="w-full border border-outline-variant rounded-xl px-4 py-2.5 text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-3.5 p-4 rounded-2xl border border-outline-variant/60 bg-surface-container-low hover:bg-surface-container transition-colors cursor-pointer select-none">
                <input type="checkbox" name="sertakan_grup" value="1" checked class="w-5 h-5 rounded-md text-primary border-outline-variant focus:ring-primary accent-primary">
                <div class="text-xs">
                    <span class="font-semibold text-on-surface block text-sm">Kirim ke Grup</span>
                    <span class="text-on-surface-variant">Pesan disiarkan ke obrolan grup itu sendiri</span>
                </div>
            </label>
            <label class="flex items-center gap-3.5 p-4 rounded-2xl border border-outline-variant/60 bg-surface-container-low hover:bg-surface-container transition-colors cursor-pointer select-none">
                <input type="checkbox" name="sertakan_anggota" value="1" checked class="w-5 h-5 rounded-md text-primary border-outline-variant focus:ring-primary accent-primary">
                <div class="text-xs">
                    <span class="font-semibold text-on-surface block text-sm">Kirim Pribadi ke Anggota</span>
                    <span class="text-on-surface-variant">Pesan diteruskan ke jalur pribadi tiap anggota</span>
                </div>
            </label>
        </div>

        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 pt-2">
            <p class="text-[11px] text-on-surface-variant flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>
                Dikirim otomatis berjeda ±{{ config('masjid.whatsapp.broadcast_jeda', 9) }} detik antar pesan (anti-ban nomor), tanpa queue manual.
            </p>
            <x-m3.tombol type="submit" jenis="utama" ukuran="aksi" ikon="send">
                Kirim Broadcast
            </x-m3.tombol>
        </div>
    </form>
</x-m3.kartu>

{{-- ===================== REMINDER OTOMATIS ===================== --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs mb-6">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-secondary-container/40 border border-secondary/20 flex items-center justify-center text-secondary">
            <span class="material-symbols-outlined text-[22px]">alarm</span>
        </div>
        <div>
            <h3 class="font-bold text-on-surface text-sm">Reminder Otomatis (H-1 Hari Besar)</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Setiap 07:05 WIB, sistem kirim reminder ke grup di bawah ini. Satu event hanya dikirim sekali.</p>
        </div>
    </div>

    <form action="{{ route('admin.broadcast.settings') }}" method="POST" class="p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Grup Penerima Reminder (satu JID per baris)</label>
            <textarea name="grup_reminder" rows="3" placeholder="120363430663023529@g.us&#10;120363123456789@g.us"
                      class="w-full border border-outline-variant rounded-xl px-4 py-2.5 text-sm font-mono bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">{{ implode(PHP_EOL, $grupReminder) }}</textarea>
            <p class="text-[11px] text-on-surface-variant mt-1">Angka polos otomatis diberi @g.us. Kosongkan untuk menonaktifkan reminder WA.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 sm:items-center justify-between pt-2">
            <p class="text-[11px] text-on-surface-variant">Jadwal terjaga selama scheduler berjalan: <code class="font-mono bg-surface-container px-2 py-0.5 rounded text-on-surface">php artisan schedule:work</code></p>
            <div class="flex flex-wrap items-center gap-2">
                <x-m3.tombol type="submit" jenis="utama" ukuran="aksi" ikon="save">
                    Simpan Grup
                </x-m3.tombol>
                <x-m3.tombol type="submit" form="formRunReminder" jenis="emas" ukuran="aksi" ikon="play_arrow">
                    Jalankan Reminder Sekarang (uji)
                </x-m3.tombol>
            </div>
        </div>
    </form>
    <form id="formRunReminder" action="{{ route('admin.broadcast.reminder.run') }}" method="POST" class="hidden">
        @csrf
    </form>
</x-m3.kartu>

{{-- ===================== RIWAYAT ===================== --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h3 class="font-bold text-on-surface text-sm">Riwayat Broadcast</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Total {{ $statistik['total'] }} · terkirim {{ $statistik['sent'] }} · antre {{ $statistik['antre'] }} · gagal {{ $statistik['failed'] }} (25 terakhir)</p>
        </div>
    </div>
    @if($statistik['antre'] > 0)
    <div class="px-6 py-3 bg-warning-container/50 border-b border-warning/20 text-xs text-on-warning-container flex items-center gap-2">
        <span class="material-symbols-outlined text-[18px] text-warning shrink-0">info</span>
        <span>{{ $statistik['antre'] }} pesan masih berstatus antre, pengiriman berjalan OTOMATIS berjeda (anti-ban). Jika antre &gt; 2 menit tanpa perubahan, kemungkinan bridge WhatsApp terputus - cek status koneksi di halaman Integrasi.</span>
    </div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-surface-container-low text-left text-xs uppercase tracking-wider text-on-surface-variant font-semibold border-b border-outline-variant/60">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Target</th>
                    <th class="px-5 py-3">Sumber</th>
                    <th class="px-5 py-3">Pesan</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse($logs as $log)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-5 py-3 text-xs text-on-surface-variant whitespace-nowrap">{{ $log->created_at?->format('d M H:i') }}</td>
                    <td class="px-5 py-3 font-mono text-xs text-primary break-all max-w-[220px]">
                        {{ $log->nomor_tujuan }}
                        <span class="block text-[10px] text-on-surface-variant normal-case">
                            {{ $log->tipe_target === 'grup' ? 'grup' : 'pribadi' }}{{ $log->grup_jid ? ' · ' . $log->grup_jid : '' }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-xs">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $log->sumber === 'reminder' ? 'bg-warning-container text-on-warning-container border border-warning/30' : 'bg-surface-container-high text-on-surface-variant border border-outline-variant/40' }}">
                            {{ $log->sumber }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-xs text-on-surface max-w-[260px] truncate" title="{{ $log->pesan }}">{{ $log->pesan }}</td>
                    <td class="px-5 py-3">
                        @if($log->status === 'sent')
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-success bg-success-container/70 border border-success/30 px-2.5 py-0.5 rounded-full">
                                <span class="material-symbols-outlined text-[14px]">check</span> Terkirim
                            </span>
                            @if($log->pesan_id) <span class="block text-[10px] text-on-surface-variant font-mono mt-0.5">{{ $log->pesan_id }}</span> @endif
                        @elseif($log->status === 'queued')
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-warning bg-warning-container/70 border border-warning/30 px-2.5 py-0.5 rounded-full">
                                <span class="material-symbols-outlined text-[14px]">hourglass_top</span> Antre
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-error bg-error-container/70 border border-error/30 px-2.5 py-0.5 rounded-full">
                                <span class="material-symbols-outlined text-[14px]">close</span> Gagal
                            </span>
                            @if($log->error_msg) <span class="block text-[10px] text-error max-w-[200px] truncate mt-0.5" title="{{ $log->error_msg }}">{{ $log->error_msg }}</span> @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-12 px-4">
                        <x-m3.keadaan-kosong
                            judul="Belum Ada Broadcast"
                            penjelasan="Riwayat pengiriman broadcast WhatsApp dan pengingat otomatis akan tercatat di sini."
                            ikon="campaign"
                        />
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-m3.kartu>

<script>
    async function previewGrup() {
        var el = document.getElementById('grup_jid');
        var info = document.getElementById('previewInfo');
        var jid = (el.value || '').trim();
        if (!jid) { info.innerHTML = '<span class="text-error font-semibold">Isi ID grup dulu.</span>'; return; }

        info.innerHTML = '<span class="text-on-surface-variant">Mengambil anggota grup…</span>';
        try {
            var r = await fetch('{{ route('admin.broadcast.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ grup_jid: jid })
            });
            var d = await r.json();
            if (!d.ok) {
                info.innerHTML = '<span class="text-error font-semibold">' + (d.error || 'Gagal ambil grup.') + '</span>';
                return;
            }
            var list = (d.peserta || []).map(function (p) { return '<code class="font-mono bg-surface-container px-1 py-0.5 rounded">' + p + '</code>'; }).join(', ');
            info.innerHTML = '<span class="text-success font-semibold">✓ Grup: ' + d.nama_grup + '</span>, ' +
                d.jumlah + ' anggota siap dikirimi pribadi.' + (d.peserta.length ? '<br><span class="text-[11px] text-on-surface-variant">contoh: ' + list + '</span>' : '');
        } catch (e) {
            info.innerHTML = '<span class="text-error font-semibold">Gagal terhubung ke bridge. Coba lagi.</span>';
        }
    }
</script>

@endsection
