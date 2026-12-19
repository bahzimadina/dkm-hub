@extends('layouts.panel')

@section('title', $mode === 'create' ? 'Tambah Agenda' : 'Edit Agenda')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-primary">{{ $mode === 'create' ? 'Tambah Agenda' : 'Edit Agenda' }}</h1>
            <p class="text-text-muted text-sm mt-1">Kelola agenda dan event masjid</p>
        </div>
        <a href="{{ route('events.index') }}"
           class="px-4 py-2 bg-background text-text-main border border-border rounded-lg hover:bg-background/80 transition-colors text-sm font-medium flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke Daftar
        </a>
    </div>

    <!-- Form -->
    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="bg-surface rounded-xl border border-border shadow-sm p-6 space-y-6">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        @if($errors->any())
            <div class="bg-error-container border border-error-container text-error px-4 py-3 rounded-lg">
                <p class="font-semibold">Terdapat kesalahan:</p>
                <ul class="mt-1 ml-4 list-disc text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Judul Agenda -->
        <div>
            <label for="nama" class="block text-sm font-semibold text-text-main mb-2">
                Judul Agenda <span class="text-error">*</span>
            </label>
            <input id="nama" name="nama" type="text"
                   value="{{ old('nama', $event->nama ?? '') }}"
                   class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                   placeholder="Contoh: Pengumpulan Zakat Fitrah 1447 H"
                   required>
            @error('nama') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Jenis Agenda -->
        <div>
            <label for="jenis" class="block text-sm font-semibold text-text-main mb-2">
                Jenis Agenda <span class="text-error">*</span>
            </label>
            <select id="jenis" name="jenis"
                    class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                    required>
                <option value="">-- Pilih Jenis Agenda --</option>
                @foreach(config('event_types.types', []) as $type)
                    <option value="{{ $type }}" {{ old('jenis', $event->jenis ?? '') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
            @error('jenis') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Kategori & Label -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="kategori" class="block text-sm font-semibold text-text-main mb-2">Kategori</label>
                <input id="kategori" name="kategori" type="text"
                       value="{{ old('kategori', $event->kategori ?? '') }}"
                       class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                       placeholder="Contoh: Ibadah, Zakat, Sosial">
                @error('kategori') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="label" class="block text-sm font-semibold text-text-main mb-2">Label</label>
                <input id="label" name="label" type="text"
                       value="{{ old('label', $event->label ?? '') }}"
                       class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                       placeholder="Contoh: Ramadhan 1447 H">
                @error('label') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Tanggal & Waktu Mulai -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="tanggal_mulai_display" class="block text-sm font-semibold text-text-main mb-2">
                    Tanggal Mulai <span class="text-error">*</span>
                </label>
                <div class="relative">
                    <input id="tanggal_mulai_display" type="text"
                           placeholder="dd/mm/yyyy"
                           value="{{ old('tanggal_mulai', optional($event->tanggal_mulai)->format('d/m/Y')) }}"
                           class="w-full px-4 py-2 pr-10 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                           readonly>
                    <button type="button" id="btn_tanggal_mulai"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                    </button>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date"
                           value="{{ old('tanggal_mulai', optional($event->tanggal_mulai)->format('Y-m-d')) }}"
                           class="absolute opacity-0 pointer-events-none">
                </div>
                @error('tanggal_mulai') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tanggal_penyembelihan" class="block text-sm font-semibold text-text-main mb-2">
                    Tanggal Penyembelihan (Kurban)
                </label>
                <input id="tanggal_penyembelihan" name="tanggal_penyembelihan" type="date"
                       value="{{ old('tanggal_penyembelihan', optional($event->tanggal_penyembelihan)->format('Y-m-d')) }}"
                       class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                @error('tanggal_penyembelihan') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="waktu_mulai" class="block text-sm font-semibold text-text-main mb-2">
                Waktu Mulai <span class="text-error">*</span>
            </label>
            <input id="waktu_mulai" name="waktu_mulai" type="time"
                   value="{{ old('waktu_mulai', optional($event->tanggal_mulai)->format('H:i')) }}"
                   class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                   required>
            @error('waktu_mulai') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Tanggal & Waktu Selesai -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="tanggal_selesai_display" class="block text-sm font-semibold text-text-main mb-2">
                    Tanggal Selesai <span class="text-error">*</span>
                </label>
                <div class="relative">
                    <input id="tanggal_selesai_display" type="text"
                           placeholder="dd/mm/yyyy"
                           value="{{ old('tanggal_selesai', optional($event->tanggal_selesai)->format('d/m/Y')) }}"
                           class="w-full px-4 py-2 pr-10 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                           readonly>
                    <button type="button" id="btn_tanggal_selesai"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                    </button>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date"
                           value="{{ old('tanggal_selesai', optional($event->tanggal_selesai)->format('Y-m-d')) }}"
                           class="absolute opacity-0 pointer-events-none" required>
                </div>
                @error('tanggal_selesai') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="waktu_selesai" class="block text-sm font-semibold text-text-main mb-2">
                    Waktu Selesai <span class="text-error">*</span>
                </label>
                <input id="waktu_selesai" name="waktu_selesai" type="time"
                       value="{{ old('waktu_selesai', optional($event->tanggal_selesai)->format('H:i')) }}"
                       class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                       required>
                @error('waktu_selesai') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Lokasi -->
        <div>
            <label for="lokasi" class="block text-sm font-semibold text-text-main mb-2">Lokasi</label>
            <input id="lokasi" name="lokasi" type="text"
                   value="{{ old('lokasi', $event->lokasi ?? '') }}"
                   class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                   placeholder="Contoh: Masjid Al-Hidayah, Ruang Utama">
            @error('lokasi') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Highlight -->
        <div>
            <label for="highlight" class="block text-sm font-semibold text-text-main mb-2">Highlight</label>
            <input id="highlight" name="highlight" type="text"
                   value="{{ old('highlight', $event->highlight ?? '') }}"
                   class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                   placeholder="Kalimat highlight singkat untuk preview">
            @error('highlight') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Ringkasan -->
        <div>
            <label for="ringkasan" class="block text-sm font-semibold text-text-main mb-2">Ringkasan</label>
            <textarea id="ringkasan" name="ringkasan" rows="3"
                      class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                      placeholder="Ringkasan singkat agenda (1-2 kalimat)">{{ old('ringkasan', $event->ringkasan ?? '') }}</textarea>
            @error('ringkasan') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Deskripsi -->
        <div>
            <label for="deskripsi" class="block text-sm font-semibold text-text-main mb-2">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="5"
                      class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                      placeholder="Deskripsi lengkap agenda">{{ old('deskripsi', $event->deskripsi ?? '') }}</textarea>
            @error('deskripsi') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
        </div>

        <!-- Status & Tampil di Publik -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="status" class="block text-sm font-semibold text-text-main mb-2">Status</label>
                <select id="status" name="status"
                        class="w-full px-4 py-2 border border-border rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    <option value="aktif" {{ old('status', $event->status ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="hide" {{ old('status', $event->status ?? 'aktif') === 'hide' ? 'selected' : '' }}>Hide</option>
                </select>
                @error('status') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-text-main mb-2">Tampil di Publik</label>
                <label class="flex items-center gap-3 cursor-pointer p-3 border border-border rounded-lg hover:bg-background/50 transition-colors">
                    <input type="checkbox" name="tampil_di_publik" value="1"
                           {{ old('tampil_di_publik', $event->tampil_di_publik ?? false) ? 'checked' : '' }}
                           class="w-5 h-5 text-primary rounded focus:ring-2 focus:ring-primary">
                    <span class="text-sm text-text-main">Tampilkan agenda ini ke jamaah di halaman publik</span>
                </label>
                @error('tampil_di_publik') <p class="mt-1 text-sm text-error">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- ================= DOKUMENTASI (foto kegiatan) ================= --}}
        <div class="pt-6 border-t border-border">
            <h3 class="text-sm font-bold text-text-main flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">photo_library</span>
                Dokumentasi Kegiatan
            </h3>
            <p class="mt-1 text-xs text-text-muted">
                Unggah foto kegiatan (bisa beberapa sekaligus). Foto pertama otomatis menjadi sampul.
            </p>

            @php $__galeri = collect($event->galeri ?? []); @endphp
            @if($__galeri->isNotEmpty())
                <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($__galeri as $__foto)
                        <label class="block overflow-hidden rounded-xl border border-border bg-white">
                            <img src="{{ asset('storage/' . $__foto) }}" alt="" class="h-28 w-full object-cover">
                            <div class="flex items-center justify-between gap-2 px-2 py-1.5">
                                <span class="flex items-center gap-1 text-[10px] text-text-muted">
                                    <input type="radio" name="sampul" value="{{ $__foto }}" {{ $event->gambar_url === $__foto ? 'checked' : '' }}>
                                    sampul
                                </span>
                                <span class="flex items-center gap-1 text-[10px] text-rose-600">
                                    <input type="checkbox" name="hapus_foto[]" value="{{ $__foto }}">
                                    hapus
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="mt-4">
                <input type="file" name="dokumentasi[]" multiple accept="image/*"
                       class="block w-full max-w-md rounded-lg border border-border px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-on-primary">
                <p class="mt-1 text-[11px] text-text-muted">JPG/PNG/WEBP/HEIC, maks 6 MB per foto.</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex gap-3 pt-4 border-t border-border">
            <button type="submit"
                    class="px-6 py-2.5 bg-primary text-on-primary rounded-lg hover:bg-primary-container hover:text-on-primary-container transition-colors font-semibold flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">{{ $mode === 'create' ? 'add' : 'save' }}</span>
                {{ $mode === 'create' ? 'Simpan Agenda' : 'Update Agenda' }}
            </button>
            <a href="{{ route('events.index') }}"
               class="px-6 py-2.5 bg-background text-text-main border border-border rounded-lg hover:bg-background/80 transition-colors font-semibold">
                Batal
            </a>
        </div>
    </form>
</div>

<script>
// Date picker functionality
function setupDatePicker(displayId, hiddenId, buttonId) {
    const displayInput = document.getElementById(displayId);
    const hiddenInput = document.getElementById(hiddenId);
    const button = document.getElementById(buttonId);

    function openPicker() {
        if (hiddenInput.showPicker) {
            hiddenInput.showPicker();
        } else {
            hiddenInput.click();
        }
    }

    function updateDisplay() {
        if (hiddenInput.value) {
            const date = new Date(hiddenInput.value + 'T00:00:00');
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            displayInput.value = `${day}/${month}/${year}`;
        } else {
            displayInput.value = '';
        }
    }

    displayInput.addEventListener('click', openPicker);
    button.addEventListener('click', openPicker);
    hiddenInput.addEventListener('change', updateDisplay);

    // Initialize display
    updateDisplay();
}

// Setup on page load
document.addEventListener('DOMContentLoaded', function() {
    setupDatePicker('tanggal_mulai_display', 'tanggal_mulai', 'btn_tanggal_mulai');
    setupDatePicker('tanggal_selesai_display', 'tanggal_selesai', 'btn_tanggal_selesai');
});
</script>
@endsection
