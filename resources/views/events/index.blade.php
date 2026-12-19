@extends('layouts.panel')

@section('title', 'Manajemen Agenda')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-primary">Manajemen Agenda</h1>
            <p class="text-on-surface-variant text-sm mt-1">Daftar agenda yang tersedia di sistem</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.modul.agenda') }}"
               class="px-4 py-2 bg-surface-container-low text-on-surface border border-outline-variant rounded-lg hover:bg-surface-container transition-colors text-sm font-medium flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Kembali ke Agenda Admin
            </a>
            <a href="{{ route('events.create') }}"
               class="px-4 py-2 bg-primary text-on-primary rounded-lg hover:bg-primary-light transition-colors text-sm font-semibold flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">add</span>
                Tambah Agenda
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-success-container border border-success-container text-success px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined text-success">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Table -->
    <div class="bg-surface rounded-xl border border-outline-variant shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider">
                        <th class="p-4 border-b border-outline-variant">Nama / Judul</th>
                        <th class="p-4 border-b border-outline-variant">Jenis</th>
                        <th class="p-4 border-b border-outline-variant">Mulai</th>
                        <th class="p-4 border-b border-outline-variant">Selesai</th>
                        <th class="p-4 border-b border-outline-variant text-center">Status</th>
                        <th class="p-4 border-b border-outline-variant text-center">Publik</th>
                        <th class="p-4 border-b border-outline-variant text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border text-on-surface">
                    @forelse ($events as $event)
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="p-4">
                                <p class="font-semibold text-primary">{{ $event->nama }}</p>
                                @if($event->lokasi)
                                    <p class="text-xs text-on-surface-variant mt-0.5">{{ $event->lokasi }}</p>
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="text-xs font-bold uppercase px-2 py-1 rounded bg-surface-container-low border border-outline-variant">
                                    {{ $event->jenis }}
                                </span>
                            </td>
                            <td class="p-4 text-sm">{{ $event->tanggal_mulai->format('d M Y, H:i') }}</td>
                            <td class="p-4 text-sm">{{ $event->tanggal_selesai?->format('d M Y, H:i') ?? '-'}}</td>
                            <td class="p-4 text-center">
                                @if($event->status === 'aktif')
                                    <span class="px-2.5 py-1 text-[10px] rounded-full bg-green-100 text-success font-bold uppercase">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 text-[10px] rounded-full bg-gray-100 text-gray-700 font-bold uppercase">Hide</span>
                                @endif
                            </td>
                            <td class="p-4 text-center">
                                @if($event->tampil_di_publik)
                                    <span class="px-2 py-1 text-[10px] rounded-full bg-surface-container text-cobalt font-bold uppercase">Ya</span>
                                @else
                                    <span class="px-2 py-1 text-[10px] rounded-full bg-gray-100 text-gray-600 font-bold uppercase">Tidak</span>
                                @endif
                            </td>
                            <td class="p-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('events.show', $event) }}"
                                       class="p-1.5 rounded-lg text-primary bg-primary/5 hover:bg-primary/10 transition-colors"
                                       title="Detail">
                                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    </a>
                                    <a href="{{ route('events.edit', $event) }}"
                                       class="p-1.5 rounded-lg text-warning bg-warning-container hover:bg-amber-100 transition-colors"
                                       title="Edit">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </a>
                                    <button type="button"
                                            class="p-1.5 rounded-lg text-error bg-error-container hover:bg-error/20 transition-colors"
                                            onclick="konfirmasiHapusAgenda('{{ route('events.destroy', $event) }}', '{{ addslashes($event->nama) }}')"
                                            title="Hapus Agenda"
                                            aria-label="Hapus Agenda {{ $event->nama }}">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-on-surface-variant">Belum ada data agenda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Hapus Agenda (Alpine.js) -->
<div
    x-data="{ show: false, nama: '', url: '' }"
    @buka-hapus-agenda.window="url = $event.detail.url; nama = $event.detail.nama; show = true"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalHapusAgendaTitle"
>
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
        @click.stop
    >
        <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
            <div class="w-10 h-10 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">delete</span>
            </div>
            <div>
                <h3 id="modalHapusAgendaTitle" class="font-serif font-bold text-lg text-on-surface">Hapus Agenda</h3>
                <p class="text-xs text-on-surface-variant">Tindakan ini tidak dapat dibatalkan</p>
            </div>
        </div>
        <div class="p-6">
            <p class="text-sm text-on-surface-variant leading-relaxed">
                Apakah Anda yakin ingin menghapus agenda <span class="font-bold text-on-surface" x-text="nama"></span>?
            </p>
        </div>
        <form :action="url" method="POST" class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <x-m3.tombol jenis="teks" type="button" @click="show = false">
                Batal
            </x-m3.tombol>
            <x-m3.tombol jenis="bahaya" type="submit" ikon="delete">
                Hapus
            </x-m3.tombol>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function konfirmasiHapusAgenda(url, nama = '') {
        window.dispatchEvent(new CustomEvent('buka-hapus-agenda', {
            detail: { url, nama }
        }));
    }
</script>
@endpush
@endsection
