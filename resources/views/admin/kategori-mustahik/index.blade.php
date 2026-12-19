@extends('layouts.panel')

@section('title', 'Kategori Mustahik - DKM Hub')
@section('page-title', 'Kategori Mustahik')
@section('page-subtitle', 'Kelola daftar kategori warga yang berhak menerima zakat dan kurban')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Kategori Mustahik</h1>
            <p class="text-on-surface-variant text-sm">Kelola daftar kategori warga yang berhak menerima zakat dan kurban.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.lencana nada="netral">
                Total: {{ $kategori->count() }} Kategori
            </x-m3.lencana>
        </div>
    </div>

    @if (session('success'))
        <x-m3.kartu class="bg-success-container/30 border border-success/30">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-success text-[24px]">check_circle</span>
                <p class="text-sm font-semibold text-success">{{ session('success') }}</p>
            </div>
        </x-m3.kartu>
    @endif

    @if (session('error'))
        <x-m3.kartu class="bg-error-container/30 border border-error/30">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-error text-[24px]">error</span>
                <p class="text-sm font-semibold text-error">{{ session('error') }}</p>
            </div>
        </x-m3.kartu>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Terjadi Kesalahan Input:">
            <ul class="list-disc list-inside text-sm space-y-1 pl-2 text-left w-full mt-2 text-on-error-container">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-m3.keadaan-galat>
    @endif

    <!-- Card Tambah Kategori -->
    <x-m3.kartu judul="Tambah Kategori Baru">
        <form action="{{ route('admin.kategori-mustahik.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Dropdown Kategori Default / Custom -->
                <div>
                    <label for="kategori_pilihan" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Pilihan Kategori <span class="text-error">*</span></label>
                    <div class="relative">
                        <select id="kategori_pilihan" name="kategori_pilihan" required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer"
                            onchange="toggleCustomInput()">
                            <option value="" disabled {{ old('kategori_pilihan') ? '' : 'selected' }}>-- Pilih Kategori --</option>
                            @foreach($defaultCategories as $cat)
                                <option value="{{ $cat }}" {{ old('kategori_pilihan') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                            <option value="custom" {{ old('kategori_pilihan') === 'custom' ? 'selected' : '' }}>Kategori Lainnya...</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                <!-- Dropdown Status -->
                <div>
                    <label for="status" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Status <span class="text-error">*</span></label>
                    <div class="relative">
                        <select id="status" name="status" required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                            <option value="aktif" {{ old('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ old('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>
            </div>

            <!-- Input Custom (Hidden by default) -->
            <div id="custom-input-container" class="hidden pt-3 border-t border-outline-variant/60">
                <x-m3.isian type="text" id="kategori_baru" name="kategori_baru" label="Nama Kategori Baru" value="{{ old('kategori_baru') }}" maxlength="100" placeholder="Masukkan nama kategori baru" />
                @error('kategori_baru')
                    <p class="text-error text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end pt-2">
                <x-m3.tombol jenis="utama" type="submit" ikon="save">
                    Simpan Kategori
                </x-m3.tombol>
            </div>
        </form>
    </x-m3.kartu>

    <!-- Sleek MD3 Data Table Layout -->
    <x-m3.kartu class="p-0 overflow-hidden">
        <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between bg-surface-container-low">
            <h3 class="text-base font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">category</span>
                Daftar Kategori Mustahik
            </h3>
            <span class="text-xs text-on-surface-variant font-medium">{{ $kategori->count() }} Terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-surface-container-low text-on-surface-variant text-xs font-semibold uppercase tracking-wider border-b border-outline-variant">
                        <th class="p-4 w-12 text-center">#</th>
                        <th class="p-4">Nama Kategori</th>
                        <th class="p-4 hidden sm:table-cell">Deskripsi</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-center w-28">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                    @forelse($kategori as $index => $item)
                        <tr class="hover:bg-surface-container-low/60 transition-colors">
                            <td class="p-4 text-center font-mono text-xs text-on-surface-variant">
                                {{ $index + 1 }}
                            </td>
                            <td class="p-4">
                                <span class="font-bold text-on-surface text-sm block">{{ $item->nama }}</span>
                                <span class="text-xs text-on-surface-variant sm:hidden">{{ $item->deskripsi ?: 'Tidak ada deskripsi.' }}</span>
                            </td>
                            <td class="p-4 text-on-surface-variant text-xs hidden sm:table-cell">
                                {{ $item->deskripsi ?: 'Tidak ada deskripsi.' }}
                            </td>
                            <td class="p-4 text-center whitespace-nowrap">
                                <x-m3.lencana nada="{{ $item->status === 'aktif' ? 'berhasil' : 'netral' }}">
                                    {{ $item->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                </x-m3.lencana>
                            </td>
                            <td class="p-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <button type="button"
                                        onclick="document.getElementById('edit-form-{{ $item->id }}').classList.toggle('hidden');"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                        aria-label="Edit Kategori" title="Edit">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form action="{{ route('admin.kategori-mustahik.destroy', $item->id) }}" method="POST" class="inline-flex"
                                          onsubmit="return konfirmasiHapusForm(this, 'Apakah Anda yakin ingin menghapus kategori {{ addslashes($item->nama) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors"
                                            aria-label="Hapus Kategori" title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <!-- Inline Edit Form Row -->
                        <tr id="edit-form-{{ $item->id }}" class="hidden bg-surface-container-lowest/80 border-b border-outline-variant">
                            <td colspan="5" class="p-4 sm:p-5">
                                <form action="{{ route('admin.kategori-mustahik.update', $item->id) }}" method="POST" class="p-4 bg-surface rounded-2xl border border-outline-variant/60 shadow-xs space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <div class="flex items-center justify-between pb-2 border-b border-outline-variant/40">
                                        <h4 class="text-sm font-bold text-primary flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-[18px]">edit_note</span>
                                            Ubah Kategori: {{ $item->nama }}
                                        </h4>
                                        <button type="button" onclick="document.getElementById('edit-form-{{ $item->id }}').classList.add('hidden')"
                                            class="w-8 h-8 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:bg-surface-container">
                                            <span class="material-symbols-outlined text-[18px]">close</span>
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Pilihan Kategori</label>
                                            <div class="relative">
                                                <select name="kategori_pilihan"
                                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer"
                                                    onchange="toggleCustomEditInput(this, {{ $item->id }})">
                                                    <option value="">-- Pilih Kategori --</option>
                                                    @foreach($defaultCategories as $cat)
                                                        <option value="{{ $cat }}" {{ in_array($item->nama, $defaultCategories) && $item->nama === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                                    @endforeach
                                                    <option value="custom" {{ !in_array($item->nama, $defaultCategories) ? 'selected' : '' }}>Kategori Lainnya...</option>
                                                </select>
                                                <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Status</label>
                                            <div class="relative">
                                                <select name="status"
                                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                                                    <option value="aktif" {{ old('status', $item->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                                    <option value="nonaktif" {{ old('status', $item->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                                </select>
                                                <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Custom Input Edit (Visible if custom) -->
                                    <div id="custom-edit-input-{{ $item->id }}" class="{{ in_array($item->nama, $defaultCategories) ? 'hidden' : '' }}">
                                        <x-m3.isian type="text" name="kategori_baru" label="Nama Kategori Baru" value="{{ old('kategori_baru', !in_array($item->nama, $defaultCategories) ? $item->nama : '') }}" maxlength="100" placeholder="Nama kategori baru" />
                                    </div>

                                    <div class="flex justify-end gap-2 pt-2">
                                        <x-m3.tombol jenis="teks" type="button" onclick="document.getElementById('edit-form-{{ $item->id }}').classList.add('hidden')">
                                            Batal
                                        </x-m3.tombol>
                                        <x-m3.tombol jenis="utama" type="submit">
                                            Perbarui Kategori
                                        </x-m3.tombol>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center">
                                <x-m3.keadaan-kosong ikon="group" judul="Belum ada kategori" penjelasan="Belum ada kategori Mustahik. Tambahkan satu kategori baru untuk memulai." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-m3.kartu>
</div>
@endsection

@push('scripts')
<script>
function toggleCustomInput() {
    const select = document.getElementById('kategori_pilihan');
    const customContainer = document.getElementById('custom-input-container');
    const customInput = document.getElementById('kategori_baru');

    if (!select || !customContainer || !customInput) return;

    if (select.value === 'custom') {
        customContainer.classList.remove('hidden');
        customInput.setAttribute('required', 'required');
    } else {
        customContainer.classList.add('hidden');
        customInput.removeAttribute('required');
        customInput.value = '';
    }
}

function toggleCustomEditInput(selectElement, itemId) {
    const customContainer = document.getElementById(`custom-edit-input-${itemId}`);
    if (!customContainer) return;
    const customInput = customContainer.querySelector('input[name="kategori_baru"]');
    if (!customInput) return;

    if (selectElement.value === 'custom') {
        customContainer.classList.remove('hidden');
        customInput.setAttribute('required', 'required');
    } else {
        customContainer.classList.add('hidden');
        customInput.removeAttribute('required');
        customInput.value = '';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleCustomInput();
});
</script>
@endpush
