@extends('layouts.panel')

@section('title', 'Manajemen Petugas: Admin DKM Hub')
@section('page-title', 'Manajemen Petugas Shalat Jumat')
@section('page-subtitle', 'Kelola data imam, khatib, muazin, dan bilal shalat Jumat.')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
                <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ request()->is('admin*') ? url('admin/jumatan') : url('posko/jumatan') }}" class="hover:text-primary transition-colors">Jumatan</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-on-surface font-medium">Petugas</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary">Manajemen Petugas Shalat Jumat</h1>
            <p class="text-on-surface-variant text-sm mt-0.5">Kelola data imam, khatib, muazin, dan bilal shalat Jumat.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ request()->is('admin*') ? url('admin/jumatan') : url('posko/jumatan') }}" ikon="arrow_back">
                Kembali ke Jadwal
            </x-m3.tombol>
        </div>
    </div>
    <!-- Alert Flash Message -->
    @if (session('success'))
        <x-m3.kartu class="bg-success-container border-success text-success mb-6 flex items-center gap-3 p-4">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </x-m3.kartu>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error" class="mb-6">
            <ul class="list-disc list-inside text-sm space-y-1 text-left">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-m3.keadaan-galat>
    @endif

    @if(auth()->user()->hasRole('super_admin'))
        <!-- Card Form Tambah Petugas (MD3 Outlined Form Controls) -->
        <x-m3.kartu class="mb-8 p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
            <div class="bg-surface-container-low border-b border-outline-variant/60 px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-container/30 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-primary">Tambah Petugas Baru</h2>
                    <p class="text-xs text-on-surface-variant">Isi formulir untuk mendaftarkan jadwal petugas jumat baru</p>
                </div>
            </div>

            <div class="p-6">
                <form action="{{ request()->is('admin*') ? route('admin.petugas.store') : route('petugas.store') }}"
                    method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Nama Lengkap -->
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                                Nama Lengkap <span class="text-error">*</span>
                            </label>
                            <input type="text" name="nama" required placeholder="Contoh: Ust. Ahmad Fauzi"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
                        </div>

                        <!-- Peran Utama (MD3 Outlined Select) -->
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                                Peran Utama <span class="text-error">*</span>
                            </label>
                            <div class="relative">
                                <select name="jabatan" required
                                    class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 appearance-none">
                                    <option value="khatib">Khatib</option>
                                    <option value="imam">Imam</option>
                                    <option value="muazin">Muazin</option>
                                    <option value="bilal">Bilal</option>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
                            </div>
                        </div>

                        <!-- Tanggal Jadwal -->
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                                Tanggal Jadwal <span class="text-error">*</span>
                            </label>
                            <input type="date" name="tanggal_jadwal" required
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:cursor-pointer">
                        </div>

                        <!-- Nomor Telepon / WA -->
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nomor Telepon / WA</label>
                            <input type="text" name="kontak" placeholder="08123456789"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
                        </div>

                        <!-- Foto Petugas (Custom MD3 File Upload Dropzone) -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Foto Petugas (Opsional)</label>
                            <div class="relative border-2 border-dashed border-outline-variant hover:border-primary rounded-2xl p-4 transition-colors text-center cursor-pointer bg-surface-container-low group"
                                 onclick="document.getElementById('create_foto_input').click()">
                                <input type="file" name="foto" id="create_foto_input" accept="image/*" class="sr-only"
                                       onchange="previewImage(this, 'create_foto_preview', 'create_foto_preview_container', 'create_foto_placeholder')">
                                <div id="create_foto_placeholder" class="flex flex-col items-center justify-center gap-1.5 py-2">
                                    <div class="w-10 h-10 rounded-full bg-primary-container/30 text-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                                        <span class="material-symbols-outlined text-[22px]">cloud_upload</span>
                                    </div>
                                    <p class="text-xs font-semibold text-on-surface">Pilih file foto atau seret ke sini</p>
                                    <p class="text-[11px] text-on-surface-variant">PNG, JPG, WebP hingga 2MB</p>
                                </div>
                                <div id="create_foto_preview_container" class="hidden items-center justify-center gap-3 py-2">
                                    <img id="create_foto_preview" src="" alt="Preview Foto" class="w-14 h-14 rounded-full object-cover border border-outline-variant shadow-xs">
                                    <div class="text-left">
                                        <span class="text-xs font-semibold text-primary block">Foto Terpilih</span>
                                        <span class="text-[11px] text-on-surface-variant">Klik untuk mengganti</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <x-m3.tombol jenis="utama" ukuran="aksi" type="submit" ikon="add">
                            Tambah Petugas
                        </x-m3.tombol>
                    </div>
                </form>
            </div>
        </x-m3.kartu>
    @else
        <div class="mb-6 p-4 rounded-2xl bg-warning-container/40 border border-warning/30 flex items-center gap-3 text-xs sm:text-sm font-medium text-amber-900 shadow-2xs">
            <div class="w-8 h-8 rounded-full bg-warning-container border border-warning/40 flex items-center justify-center shrink-0 text-amber-900">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>
            </div>
            <p class="leading-relaxed">
                Mode lihat, menambah/mengubah/menghapus petugas hanya bisa dilakukan oleh Super Admin.
            </p>
        </div>
    @endif

    <!-- Daftar Petugas Table -->
    <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
        <div class="p-5 border-b border-outline-variant/60 flex justify-between items-center bg-surface-container-low">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">assignment</span>
                <h2 class="text-base font-bold text-primary">Daftar Petugas Jumat</h2>
            </div>
            <span class="text-xs text-on-surface-variant font-medium">{{ count($daftarPetugas ?? []) }} petugas terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/60">
                        <th class="p-4 font-semibold">Nama Petugas</th>
                        <th class="p-4 font-semibold">Peran</th>
                        <th class="p-4 font-semibold">Tanggal Jadwal</th>
                        <th class="p-4 font-semibold text-right">Kontak / WA</th>
                        @hasrole('super_admin')
                        <th class="p-4 font-semibold text-center">Aksi</th>
                        @endhasrole
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60 bg-surface">
                    @forelse($daftarPetugas as $petugas)
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="p-4 font-medium text-on-surface">
                                <div class="flex items-center gap-3">
                                    @if($petugas->foto_url)
                                        <img src="{{ asset('storage/' . $petugas->foto_url) }}" alt=""
                                             class="w-10 h-10 rounded-full object-cover border border-outline-variant shrink-0 shadow-xs">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-primary-container/20 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                                            {{ strtoupper(substr($petugas->nama, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-on-surface">{{ $petugas->nama }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container uppercase tracking-wider">
                                    {{ $petugas->jabatan }}
                                </span>
                            </td>
                            <td class="p-4 text-on-surface">
                                {{ \Carbon\Carbon::parse($petugas->tanggal_jadwal)->translatedFormat('l, d M Y') }}
                            </td>
                            <td class="p-4 text-on-surface-variant text-right font-mono">
                                {{ $petugas->kontak ?: '-' }}
                            </td>
                            @hasrole('super_admin')
                            <td class="p-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                        onclick="openEditModal({{ $petugas->id }}, {{ \Illuminate\Support\Js::from($petugas->nama) }}, {{ \Illuminate\Support\Js::from($petugas->jabatan) }}, {{ \Illuminate\Support\Js::from($petugas->tanggal_jadwal) }}, {{ \Illuminate\Support\Js::from($petugas->kontak ?? '') }}, {{ \Illuminate\Support\Js::from($petugas->foto_url ? asset('storage/' . $petugas->foto_url) : '') }})"
                                        class="w-8 h-8 rounded-full text-on-surface-variant hover:text-primary hover:bg-surface-container-high flex items-center justify-center transition-colors"
                                        title="Ubah Petugas">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form action="{{ (request()->is('admin*') ? '/admin/petugas/' : '/posko/petugas/') . $petugas->id }}"
                                        method="POST" class="inline"
                                        onsubmit="return konfirmasiHapusForm(this, 'Apakah Anda yakin ingin menghapus petugas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="w-8 h-8 rounded-full text-error hover:bg-error-container/40 flex items-center justify-center transition-colors"
                                            title="Hapus Petugas">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            @endhasrole
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasRole('super_admin') ? 5 : 4 }}" class="p-8 text-center">
                                <x-m3.keadaan-kosong judul="Belum Ada Petugas" penjelasan="Belum ada petugas shalat Jumat yang terdaftar." ikon="person_off" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-m3.kartu>

    <!-- Modal Edit Petugas (MD3 Outlined & Dropzone) -->
    <div id="editModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-xs p-4 transition-all">
        <div id="editModalPanel"
            class="bg-surface rounded-2xl max-w-lg w-full border border-outline-variant p-6 shadow-xl transform scale-95 opacity-0 transition-all duration-200">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant mb-5">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">edit_calendar</span>
                    <h3 class="text-lg font-bold text-primary">Ubah Data Petugas</h3>
                </div>
                <button type="button" onclick="closeEditModal()"
                    class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high transition-colors">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form id="editForm" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Nama Lengkap -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                            Nama Lengkap <span class="text-error">*</span>
                        </label>
                        <input type="text" id="edit_nama" name="nama" required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    </div>

                    <!-- Peran Utama -->
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                            Peran Utama <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <select id="edit_jabatan" name="jabatan" required
                                class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 appearance-none">
                                <option value="khatib">Khatib</option>
                                <option value="imam">Imam</option>
                                <option value="muazin">Muazin</option>
                                <option value="bilal">Bilal</option>
                            </select>
                            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
                        </div>
                    </div>

                    <!-- Tanggal Jadwal -->
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                            Tanggal Jadwal <span class="text-error">*</span>
                        </label>
                        <input type="date" id="edit_tanggal" name="tanggal_jadwal" required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:cursor-pointer">
                    </div>

                    <!-- Nomor Telepon / WA -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nomor Telepon / WA</label>
                        <input type="text" id="edit_kontak" name="kontak" placeholder="08123456789"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    </div>

                    <!-- Foto Petugas Dropzone -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">
                            Foto Petugas <span class="text-xs font-normal text-on-surface-variant">(opsional)</span>
                        </label>
                        <div class="relative border-2 border-dashed border-outline-variant hover:border-primary rounded-2xl p-4 transition-colors text-center cursor-pointer bg-surface-container-low group"
                             onclick="document.getElementById('edit_foto_input').click()">
                            <input type="file" name="foto" id="edit_foto_input" accept="image/*" class="sr-only"
                                   onchange="previewImage(this, 'edit_foto_preview', 'edit_foto_preview_container', 'edit_foto_placeholder')">
                            <div id="edit_foto_placeholder" class="flex flex-col items-center justify-center gap-1.5 py-1">
                                <div class="w-10 h-10 rounded-full bg-primary-container/30 text-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                                    <span class="material-symbols-outlined text-[22px]">cloud_upload</span>
                                </div>
                                <p class="text-xs font-semibold text-on-surface">Pilih file foto baru untuk mengganti</p>
                                <p class="text-[11px] text-on-surface-variant">Biarkan kosong bila tidak ingin mengubah foto</p>
                            </div>
                            <div id="edit_foto_preview_container" class="hidden items-center justify-center gap-3 py-1">
                                <img id="edit_foto_preview" src="" alt="Foto Petugas" class="w-14 h-14 rounded-full object-cover border border-outline-variant shadow-xs">
                                <div class="text-left">
                                    <span class="text-xs font-semibold text-primary block">Foto Terpilih</span>
                                    <span class="text-[11px] text-on-surface-variant">Klik untuk mengganti</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-outline-variant">
                    <x-m3.tombol jenis="teks" type="button" onclick="closeEditModal()">
                        Batal
                    </x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="submit" ikon="save">
                        Simpan Perubahan
                    </x-m3.tombol>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input, imgId, containerId, placeholderId) {
            const file = input.files && input.files[0];
            const preview = document.getElementById(imgId);
            const container = document.getElementById(containerId);
            const placeholder = placeholderId ? document.getElementById(placeholderId) : null;
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    container.classList.remove('hidden');
                    container.classList.add('flex');
                    if (placeholder) placeholder.classList.add('hidden');
                }
                reader.readAsDataURL(file);
            }
        }

        function openEditModal(id, nama, jabatan, tanggal, kontak, fotoUrl = '') {
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_jabatan').value = jabatan;
            document.getElementById('edit_tanggal').value = tanggal;
            document.getElementById('edit_kontak').value = kontak;

            const fileInput = document.getElementById('edit_foto_input');
            if (fileInput) fileInput.value = '';

            const previewContainer = document.getElementById('edit_foto_preview_container');
            const previewImg = document.getElementById('edit_foto_preview');
            const placeholder = document.getElementById('edit_foto_placeholder');
            if (fotoUrl && fotoUrl.trim() !== '') {
                previewImg.src = fotoUrl;
                previewContainer.classList.remove('hidden');
                previewContainer.classList.add('flex');
                if (placeholder) placeholder.classList.add('hidden');
            } else {
                previewImg.src = '';
                previewContainer.classList.add('hidden');
                previewContainer.classList.remove('flex');
                if (placeholder) placeholder.classList.remove('hidden');
            }

            document.getElementById('editForm').action = (window.location.pathname.startsWith('/admin') ? '/admin/petugas/' : '/posko/petugas/') + id;

            const modal = document.getElementById('editModal');
            const panel = document.getElementById('editModalPanel');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            requestAnimationFrame(() => {
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            });

            setTimeout(() => document.getElementById('edit_nama').focus(), 200);
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            const panel = document.getElementById('editModalPanel');

            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }, 250);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeEditModal();
        });
    </script>
@endsection
