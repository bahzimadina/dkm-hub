@extends('layouts.panel')

@section('title', 'Manajemen Petugas: Admin DKM Hub')
@section('page-title', 'Manajemen Petugas Shalat Jumat')
@section('page-subtitle', 'Kelola data imam, khatib, muazin, dan bilal shalat Jumat.')

@section('content')
    <!-- Alert Flash Message -->
    @if (session('success'))
        <div
            class="bg-success-container border border-success-container text-success px-4 py-3 rounded-lg relative flex items-center gap-2 mb-8 shadow-sm">
            <span class="material-symbols-outlined text-success">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-error-container border border-error-container text-error px-4 py-3 rounded-lg mb-8 shadow-sm">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(auth()->user()->hasRole('super_admin'))
        <!-- Card Form Tambah Petugas -->
        <div class="bg-surface rounded-xl border border-outline-variant shadow-sm mb-8 overflow-hidden">
            <div class="bg-surface/50 border-b border-outline-variant px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary shrink-0">
                    <span class="material-symbols-outlined">person_add</span>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-primary">Tambah Petugas Baru</h2>
                    <p class="text-xs text-on-surface-variant">Isi formulir untuk mendaftarkan petugas baru</p>
                </div>
            </div>

            <div class="p-6">
                <form action="{{ request()->is('admin*') ? route('admin.petugas.store') : route('petugas.store') }}"
                    method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Nama Lengkap -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-1">
                                Nama Lengkap <span class="text-error">*</span>
                            </label>
                            <input type="text" name="nama" required placeholder="Contoh: Ust. Ahmad Fauzi"
                                class="w-full px-4 py-2.5 border border-outline-variant rounded-xl bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                        </div>

                        <!-- Peran Utama -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-1">
                                Peran Utama <span class="text-error">*</span>
                            </label>
                            <select name="jabatan" required
                                class="w-full px-4 py-2.5 border border-outline-variant rounded-xl bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                                <option value="khatib">Khatib</option>
                                <option value="imam">Imam</option>
                                <option value="muazin">Muazin</option>
                                <option value="bilal">Bilal</option>
                            </select>
                        </div>

                        <!-- Tanggal Jadwal -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-1">
                                Tanggal Jadwal <span class="text-error">*</span>
                            </label>
                            <input type="date" name="tanggal_jadwal" required
                                class="w-full px-3 py-2 border border-outline-variant rounded-xl bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-all [&::-webkit-calendar-picker-indicator]:opacity-80 [&::-webkit-calendar-picker-indicator]:cursor-pointer">
                        </div>

                        <!-- Nomor Telepon / WA -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-1">Nomor Telepon / WA</label>
                            <input type="text" name="kontak" placeholder="08123456789"
                                class="w-full px-4 py-2.5 border border-outline-variant rounded-xl bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                        </div>

                        <!-- Foto Petugas -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-on-surface mb-1">Foto Petugas</label>
                            <div class="flex items-center gap-4">
                                <div id="create_foto_preview_container"
                                    class="hidden w-12 h-12 rounded-full overflow-hidden border border-outline-variant shrink-0 shadow-sm">
                                    <img id="create_foto_preview" src="" alt="Preview Foto" class="w-full h-full object-cover">
                                </div>
                                <input type="file" name="foto" id="create_foto_input" accept="image/*"
                                    class="w-full px-4 py-2 border border-outline-variant rounded-lg bg-surface text-sm text-on-surface"
                                    onchange="previewImage(this, 'create_foto_preview', 'create_foto_preview_container')">
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="submit"
                            class="bg-primary text-on-primary font-bold text-sm px-6 py-2.5 rounded-full hover:bg-primary/90 active:scale-[0.98] transition-all flex items-center gap-2 shadow-xs cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">add</span> Tambah Petugas
                        </button>
                    </div>
                </form>
            </div>
        </div>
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
    <div class="bg-surface rounded-xl border border-outline-variant shadow-sm overflow-hidden">
        <div class="p-6 border-b border-outline-variant flex justify-between items-center bg-surface/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-on-surface-variant">assignment</span>
                <h2 class="text-lg font-bold text-primary">Daftar Petugas Jumat</h2>
            </div>
            <span class="text-xs text-on-surface-variant font-medium">{{ count($daftarPetugas ?? []) }} petugas terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface text-on-surface-variant text-xs uppercase tracking-wider">
                        <th class="p-4 font-semibold border-b border-outline-variant">Nama Petugas</th>
                        <th class="p-4 font-semibold border-b border-outline-variant">Peran</th>
                        <th class="p-4 font-semibold border-b border-outline-variant">Tanggal Jadwal</th>
                        <th class="p-4 font-semibold border-b border-outline-variant">No. Telepon</th>
                        <th class="p-4 font-semibold border-b border-outline-variant text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border text-on-surface">
                    @forelse($daftarPetugas as $p)
                        <tr class="hover:bg-surface/50 transition-colors">
                            <td class="p-4 flex items-center gap-3">
                                @if($p->foto_url && Storage::disk('public')->exists($p->foto_url))
                                    <img src="{{ asset('storage/' . $p->foto_url) }}" alt="{{ $p->nama }}"
                                        class="w-9 h-9 rounded-full object-cover border border-outline-variant shrink-0 shadow-sm">
                                @elseif($p->foto_url)
                                    <img src="{{ \Illuminate\Support\Str::startsWith($p->foto_url, ['http://', 'https://', '/']) ? $p->foto_url : asset($p->foto_url) }}"
                                        alt="{{ $p->nama }}"
                                        class="w-9 h-9 rounded-full object-cover border border-outline-variant shrink-0 shadow-sm">
                                @else
                                    <div
                                        class="w-9 h-9 rounded-full bg-accent-peach/20 text-accent-peach font-bold flex items-center justify-center text-sm shrink-0">
                                        {{ strtoupper(substr($p->nama, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="font-bold text-sm">{{ $p->nama }}</span>
                            </td>
                            <td class="p-4 text-sm">
                                @php
                                    $badgeNada = match(strtolower($p->jabatan)) {
                                        'khatib' => 'utama',
                                        'imam' => 'berhasil',
                                        'muazin' => 'kedua',
                                        default => 'netral',
                                    };
                                @endphp
                                <x-m3.lencana nada="{{ $badgeNada }}">{{ ucfirst($p->jabatan) }}</x-m3.lencana>
                            </td>
                            <td class="p-4 text-sm text-on-surface-variant font-medium">
                                {{ $p->tanggal_jadwal }}
                            </td>
                            <td class="p-4 text-sm text-on-surface-variant font-medium">
                                {{ $p->kontak ?? '-' }}
                            </td>
                            <td class="p-4 text-right">
                                @if(auth()->user()->hasRole('super_admin'))
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Tombol Edit -->
                                        <button type="button"
                                            onclick="openEditModal({{ $p->id }}, '{{ addslashes($p->nama) }}', '{{ $p->jabatan }}', '{{ $p->tanggal_jadwal }}', '{{ addslashes($p->kontak ?? '') }}', '{{ $p->foto_url ? ($p->foto_url && Storage::disk('public')->exists($p->foto_url) ? asset('storage/' . $p->foto_url) : (\Illuminate\Support\Str::startsWith($p->foto_url, ['http://', 'https://', '/']) ? $p->foto_url : asset($p->foto_url))) : '' }}')"
                                            class="text-xs font-bold text-primary bg-primary/10 hover:bg-primary/20 px-3 py-1.5 rounded-lg transition-colors inline-flex items-center gap-1 cursor-pointer">
                                            <span class="material-symbols-outlined text-[14px]">edit</span> Edit
                                        </button>

                                        <!-- Tombol Hapus -->
                                        <button type="button"
                                            onclick="bukaModalHapusPetugas({{ $p->id }}, '{{ addslashes($p->nama) }}', '{{ $p->jabatan }}', '{{ $p->tanggal_jadwal }}', '{{ request()->is('admin*') ? route('admin.petugas.destroy', $p->id) : route('petugas.destroy', $p->id) }}')"
                                            class="text-xs font-bold text-error bg-error-container/40 hover:bg-error-container px-3 py-1.5 rounded-lg transition-colors inline-flex items-center gap-1 cursor-pointer"
                                            aria-label="Hapus Petugas {{ $p->nama }}">
                                            <span class="material-symbols-outlined text-[14px]">delete</span> Hapus
                                        </button>
                                    </div>
                                @else
                                    <span class="text-xs uppercase tracking-wider text-on-surface-variant font-semibold bg-surface-container px-2.5 py-1 rounded-full border border-outline-variant/50">Hanya Lihat</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-4 text-center text-sm text-on-surface-variant">Belum ada data petugas terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ===== MODAL EDIT PETUGAS ===== -->
    <div id="editModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeEditModal()"></div>

        <!-- Modal Panel -->
        <div class="relative bg-surface rounded-2xl border border-outline-variant shadow-2xl w-full max-w-lg overflow-hidden transform transition-all duration-300 scale-95 opacity-0"
            id="editModalPanel">
            <!-- Header -->
            <div class="bg-surface-container-low border-b border-outline-variant px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary shrink-0">
                    <span class="material-symbols-outlined">edit</span>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-bold text-primary">Edit Petugas</h3>
                    <p class="text-xs text-on-surface-variant">Perbarui informasi data petugas</p>
                </div>
                <button onclick="closeEditModal()"
                    class="w-8 h-8 rounded-full hover:bg-border flex items-center justify-center transition-colors text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Form -->
            <form id="editForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nama Lengkap -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-on-surface mb-1">
                            Nama Lengkap <span class="text-error">*</span>
                        </label>
                        <input type="text" id="edit_nama" name="nama" required placeholder="Contoh: Ust. Ahmad Fauzi"
                            class="w-full px-4 py-2.5 border border-outline-variant rounded-lg bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                    </div>

                    <!-- Peran Utama -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-1">
                            Peran Utama <span class="text-error">*</span>
                        </label>
                        <select id="edit_jabatan" name="jabatan" required
                            class="w-full px-4 py-2.5 border border-outline-variant rounded-lg bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                            <option value="khatib">Khatib</option>
                            <option value="imam">Imam</option>
                            <option value="muazin">Muazin</option>
                            <option value="bilal">Bilal</option>
                        </select>
                    </div>

                    <!-- Tanggal Jadwal -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-1">
                            Tanggal Jadwal <span class="text-error">*</span>
                        </label>
                        <input type="date" id="edit_tanggal" name="tanggal_jadwal" required
                            class="w-full px-3 py-2 border border-outline-variant rounded-lg bg-surface focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm text-on-surface transition-all [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:cursor-pointer">
                    </div>

                    <!-- Nomor Telepon / WA -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-on-surface mb-1">Nomor Telepon / WA</label>
                        <input type="text" id="edit_kontak" name="kontak" placeholder="08123456789"
                            class="w-full px-4 py-2.5 border border-outline-variant rounded-lg bg-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm text-on-surface transition-colors">
                    </div>

                    <!-- Foto Petugas (Opsional) -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-on-surface mb-1">
                            Foto Petugas
                            <span class="text-xs font-normal text-on-surface-variant">(biarkan kosong jika tidak ingin
                                mengubah)</span>
                        </label>
                        <div id="edit_foto_preview_container"
                            class="hidden items-center gap-3 mb-2 p-2.5 bg-surface rounded-lg border border-outline-variant">
                            <img id="edit_foto_preview" src="" alt="Foto Petugas"
                                class="w-12 h-12 rounded-full object-cover border border-outline-variant shrink-0 shadow-sm">
                            <div class="text-xs">
                                <span class="font-medium text-on-surface block">Foto Petugas</span>
                                <p class="text-on-surface-variant">Pilih file baru di bawah untuk mengganti foto ini</p>
                            </div>
                        </div>
                        <input type="file" name="foto" id="edit_foto_input" accept="image/*"
                            class="w-full px-4 py-2 border border-outline-variant rounded-lg bg-surface text-sm text-on-surface"
                            onchange="previewImage(this, 'edit_foto_preview', 'edit_foto_preview_container')">
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-outline-variant">
                    <button type="button" onclick="closeEditModal()"
                        class="text-sm font-semibold px-5 py-2.5 rounded-full border border-outline-variant text-on-surface hover:bg-surface-container transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="bg-primary text-on-primary font-bold text-sm px-6 py-2.5 rounded-full hover:bg-primary/90 active:scale-[0.98] transition-all flex items-center gap-2 shadow-xs cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">save</span> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form Delete Petugas Hidden -->
    <form id="form-delete-petugas" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <!-- ===== MODAL HAPUS PETUGAS (Alpine.js Overlay - Google Material Design 3) ===== -->
    <div
        x-data="modalHapusPetugas()"
        @buka-modal-hapus-petugas.window="buka($event.detail)"
        @tutup-modal-hapus-petugas.window="tutup()"
        x-show="showModal"
        x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="tutup()"
        @keydown.escape.window="tutup()"
        @keydown.tab="trapFocus($event)"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalHapusPetugasTitle"
        aria-describedby="modalHapusPetugasDesc"
    >
        <div
            x-ref="modalPanel"
            x-show="showModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
            @click.stop
        >
            <!-- Header Dialog M3 -->
            <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
                <div class="w-12 h-12 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[24px]">delete</span>
                </div>
                <div class="min-w-0">
                    <h3 id="modalHapusPetugasTitle" class="font-serif font-bold text-lg text-on-surface truncate">
                        Hapus Petugas Jumat?
                    </h3>
                    <p class="text-xs text-on-surface-variant truncate">
                        Konfirmasi penghapusan data penugasan
                    </p>
                </div>
            </div>

            <!-- Body Dialog -->
            <div class="p-6 space-y-4">
                <p id="modalHapusPetugasDesc" class="text-sm text-on-surface-variant leading-relaxed">
                    Apakah Anda yakin ingin menghapus jadwal penugasan untuk <strong class="text-on-surface font-semibold" x-text="petugasData.nama || 'petugas ini'"></strong>?
                </p>

                <template x-if="petugasData.jabatan || petugasData.tanggal">
                    <div class="p-3.5 rounded-2xl bg-surface-container-low border border-outline-variant/40 space-y-2 text-xs">
                        <template x-if="petugasData.jabatan">
                            <div class="flex items-center justify-between">
                                <span class="text-on-surface-variant">Peran:</span>
                                <span class="font-semibold text-primary uppercase" x-text="petugasData.jabatan"></span>
                            </div>
                        </template>
                        <template x-if="petugasData.tanggal">
                            <div class="flex items-center justify-between">
                                <span class="text-on-surface-variant">Tanggal Jadwal:</span>
                                <span class="font-medium text-on-surface" x-text="petugasData.tanggal"></span>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Warning Callout M3 (Anti-Slop, informative, high contrast) -->
                <div class="p-3.5 rounded-2xl bg-surface-container border border-outline-variant/60 flex items-start gap-2.5 text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-error text-[18px] shrink-0 mt-0.5">info</span>
                    <span class="leading-relaxed">
                        Tindakan ini permanen. Nama petugas akan dihapus dari jadwal Shalat Jumat minggu bersangkutan dan flyer jadwal yang terbit.
                    </span>
                </div>
            </div>

            <!-- Footer Actions M3 -->
            <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
                <x-m3.tombol jenis="teks" ukuran="standar" type="button" x-ref="batalBtn" @click="tutup()">
                    Batal
                </x-m3.tombol>
                <x-m3.tombol jenis="bahaya" ukuran="standar" type="button" @click="konfirmasiHapus()" ikon="delete">
                    Hapus Petugas
                </x-m3.tombol>
            </div>
        </div>
    </div>

    <script>
        function bukaModalHapusPetugas(id, nama, jabatan, tanggal, action) {
            window.dispatchEvent(new CustomEvent('buka-modal-hapus-petugas', {
                detail: { id, nama, jabatan, tanggal, action }
            }));
        }

        function modalHapusPetugas() {
            return {
                showModal: false,
                petugasData: {
                    id: null,
                    nama: '',
                    jabatan: '',
                    tanggal: '',
                    action: ''
                },
                buka(detail) {
                    this.petugasData = {
                        id: detail.id,
                        nama: detail.nama,
                        jabatan: detail.jabatan,
                        tanggal: detail.tanggal,
                        action: detail.action
                    };
                    this.showModal = true;
                    this.$nextTick(() => {
                        this.$refs.batalBtn?.focus();
                    });
                },
                tutup() {
                    this.showModal = false;
                },
                konfirmasiHapus() {
                    this.showModal = false;
                    const form = document.getElementById('form-delete-petugas');
                    if (form && this.petugasData.action) {
                        form.action = this.petugasData.action;
                        form.submit();
                    }
                },
                trapFocus(event) {
                    const panel = this.$refs.modalPanel;
                    if (!panel) return;
                    const focusable = panel.querySelectorAll(
                        'button:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    );
                    if (focusable.length === 0) return;
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            };
        }

        function previewImage(input, imgId, containerId) {
            const file = input.files && input.files[0];
            const preview = document.getElementById(imgId);
            const container = document.getElementById(containerId);
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    container.classList.remove('hidden');
                    container.classList.add('flex');
                }
                reader.readAsDataURL(file);
            }
        }

        function openEditModal(id, nama, jabatan, tanggal, kontak, fotoUrl = '') {
            // Isi nilai form dengan data petugas yang dipilih
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_jabatan').value = jabatan;
            document.getElementById('edit_tanggal').value = tanggal;
            document.getElementById('edit_kontak').value = kontak;

            // Reset input file edit jika sebelumnya ada yang dipilih
            const fileInput = document.getElementById('edit_foto_input');
            if (fileInput) fileInput.value = '';

            const previewContainer = document.getElementById('edit_foto_preview_container');
            const previewImg = document.getElementById('edit_foto_preview');
            if (fotoUrl && fotoUrl.trim() !== '') {
                previewImg.src = fotoUrl;
                previewContainer.classList.remove('hidden');
                previewContainer.classList.add('flex');
            } else {
                previewImg.src = '';
                previewContainer.classList.add('hidden');
                previewContainer.classList.remove('flex');
            }

            // Tentukan action URL form ke route update
            document.getElementById('editForm').action = (window.location.pathname.startsWith('/admin') ? '/admin/petugas/' : '/posko/petugas/') + id;

            // Tampilkan modal
            const modal = document.getElementById('editModal');
            const panel = document.getElementById('editModalPanel');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            // Animasi masuk
            requestAnimationFrame(() => {
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            });

            // Fokus ke input nama setelah animasi
            setTimeout(() => document.getElementById('edit_nama').focus(), 200);
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            const panel = document.getElementById('editModalPanel');

            // Animasi keluar
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }, 250);
        }

        // Tutup modal dengan tombol ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeEditModal();
        });
    </script>
@endsection