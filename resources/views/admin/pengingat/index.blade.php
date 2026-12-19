@extends('layouts.panel')

@section('title', 'Manajemen Pengingat: DKM Hub Admin')
@section('page-title', 'Pengingat & Siaran')
@section('page-subtitle', 'Kelola jadwal pengingat otomatis via WhatsApp untuk jemaah')

@section('content')
<div class="space-y-6" x-data="reminderApp()" @buka-hapus-reminder.window="bukaHapusModal($event.detail.id, $event.detail.nama, $event.detail.url)">

    {{-- Keadaan Memuat (transisi) --}}
    <div x-show="memuat" x-cloak class="mb-4">
        <x-m3.keadaan-memuat baris="3" />
    </div>

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-6">
        <a href="{{ url('admin/dashboard') }}" class="hover:text-on-surface">Beranda</a>
        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
        <span class="text-on-surface font-medium">Modul Pengelolaan</span>
        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
        <span class="text-on-surface font-medium">Pengingat</span>
    </div>

    @if (session('success'))
        <x-m3.kartu class="bg-success-container border-success text-success mb-4 flex items-center gap-3 p-4">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </x-m3.kartu>
    @endif

    @if (session('error'))
        <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-4">
            <x-m3.tombol jenis="kedua" onclick="window.location.reload()">Muat Ulang</x-m3.tombol>
        </x-m3.keadaan-galat>
    @endif

    @if (isset($errors) && $errors->any())
        <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error" class="mb-4">
            <ul class="list-disc list-inside text-sm space-y-1 text-left text-on-surface-variant mb-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <x-m3.tombol jenis="kedua" onclick="window.location.reload()">Muat Ulang</x-m3.tombol>
        </x-m3.keadaan-galat>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <x-m3.kartu class="p-4 text-center">
            <p class="text-2xl font-bold text-on-surface">{{ $reminders->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5">Total Pengingat</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-4 text-center">
            <p class="text-2xl font-bold text-success">{{ $reminders->where('status_aktif', true)->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5">Aktif</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-4 text-center">
            <p class="text-2xl font-bold text-on-surface">{{ \App\Models\BroadcastLog::where('sumber', 'like', '%reminder%')->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5">Total Siaran</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-4 text-center">
            <p class="text-2xl font-bold text-error">{{ \App\Models\BroadcastLog::where('sumber', 'like', '%reminder%')->where('status', 'failed')->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5">Gagal Kirim</p>
        </x-m3.kartu>
    </div>

    {{-- Daftar Reminder --}}
    <x-m3.kartu class="overflow-hidden p-0">
        <div class="px-5 py-4 border-b border-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface">
            <div>
                <h3 class="font-bold text-on-surface text-sm sm:text-base">Daftar Jadwal Pengingat</h3>
                <p class="text-xs text-on-surface-variant mt-0.5">Konfigurasi isi pesan dan waktu pengiriman siaran WA</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="utama" ukuran="aksi" type="button" @click="tambahReminder()" ikon="add">
                    Tambah Pengingat
                </x-m3.tombol>
            </div>
        </div>

        {{-- Tampilan Ponsel (Daftar Kartu) --}}
        <div class="block md:hidden divide-y divide-outline-variant bg-surface-container-low">
            @forelse($reminders as $reminder)
                <div class="p-4 space-y-3 bg-surface" id="reminder-card-{{ $reminder->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-surface-container text-cobalt flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">notifications</span>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-on-surface uppercase">{{ str_replace('_', ' ', $reminder->jenis) }}</p>
                                <p class="text-xs text-on-surface-variant flex items-center gap-1 mt-0.5">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    {{ $reminder->waktu_kirim ? \Carbon\Carbon::parse($reminder->waktu_kirim)->format('d M Y, H:i') : '-' }} WIB
                                </p>
                            </div>
                        </div>

                        <!-- Saklar Status Aktif -->
                        <label class="relative inline-flex items-center cursor-pointer min-h-[44px]">
                            <input type="checkbox" {{ $reminder->status_aktif ? 'checked' : '' }}
                                   onchange="toggleReminderStatus({{ $reminder->id }})"
                                   class="sr-only toggle-switch-input">
                            <div class="w-9 h-5 rounded-full toggle-switch-track relative">
                                <div class="w-4 h-4 rounded-full toggle-switch-thumb absolute"></div>
                            </div>
                        </label>
                    </div>

                    <div class="text-xs text-on-surface-variant font-mono bg-surface-container-low p-2.5 rounded-xl border border-outline-variant/50 line-clamp-2 leading-relaxed">
                        {{ $reminder->isi_pesan }}
                    </div>

                    <div class="pt-2 border-t border-outline-variant flex items-center justify-end gap-2">
                        <!-- Tombol Ubah -->
                        <x-m3.tombol jenis="kedua" type="button"
                            @click="editReminder({{ $reminder->id }}, {{ \Illuminate\Support\Js::from($reminder->jenis) }}, {{ \Illuminate\Support\Js::from($reminder->waktu_kirim ? \Carbon\Carbon::parse($reminder->waktu_kirim)->format('Y-m-d\TH:i') : '') }}, {{ \Illuminate\Support\Js::from($reminder->isi_pesan) }}, {{ $reminder->status_aktif ? 'true' : 'false' }})"
                            aria-label="Ubah Pengingat">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                            Ubah
                        </x-m3.tombol>

                        <!-- Tombol Kirim Uji Coba -->
                        <form action="{{ route('admin.modul.reminder.kirim-test', $reminder->id) }}" method="POST" class="inline">
                            @csrf
                            <x-m3.tombol jenis="kedua" type="submit" aria-label="Kirim Uji Coba WhatsApp">
                                <span class="material-symbols-outlined text-[18px]">send</span>
                                Uji Coba
                            </x-m3.tombol>
                        </form>

                        <!-- Tombol Hapus -->
                        <x-m3.tombol jenis="kedua" type="button"
                            @click="bukaHapusModal({{ $reminder->id }}, {{ \Illuminate\Support\Js::from(str_replace('_', ' ', $reminder->jenis)) }}, {{ \Illuminate\Support\Js::from(route('admin.modul.reminder.destroy', $reminder->id)) }})"
                            class="text-error" aria-label="Hapus Pengingat">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </x-m3.tombol>
                    </div>
                </div>
            @empty
                <div class="p-6">
                    <x-m3.keadaan-kosong judul="Belum ada jadwal pengingat" penjelasan="Belum ada jadwal pengingat otomatis yang dibuat." ikon="notifications_off">
                        <x-m3.tombol jenis="kedua" @click="tambahReminder()">Tambah Pengingat</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                </div>
            @endforelse
        </div>

        {{-- Tampilan Desktop (Daftar Baris) --}}
        <div class="hidden md:block divide-y divide-outline-variant bg-surface">
            @forelse($reminders as $reminder)
                <div class="flex items-center gap-4 px-5 py-4 hover:bg-surface-container-low transition-colors" id="reminder-row-{{ $reminder->id }}">
                    <div class="w-9 h-9 rounded-xl bg-surface-container text-cobalt flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">notifications</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-on-surface uppercase">{{ str_replace('_', ' ', $reminder->jenis) }}</p>
                        <p class="text-xs text-on-surface-variant flex items-center gap-1 mt-0.5">
                            <span class="material-symbols-outlined text-[14px]">schedule</span>
                            {{ $reminder->waktu_kirim ? \Carbon\Carbon::parse($reminder->waktu_kirim)->format('d M Y, H:i') : '-' }} WIB
                        </p>
                        <p class="text-xs text-on-surface-variant mt-1 line-clamp-1 font-mono bg-surface-container-low px-2.5 py-1.5 rounded-xl border border-outline-variant/50 leading-relaxed">
                            {{ $reminder->isi_pesan }}
                        </p>
                    </div>
                    <!-- Cohesive MD3 Icon Button Group -->
                    <div class="flex items-center gap-1.5 shrink-0 bg-surface-container-low px-2 py-1 rounded-full border border-outline-variant/60 shadow-xs">
                        <!-- Saklar Status Aktif -->
                        <label class="relative inline-flex items-center cursor-pointer px-1 min-h-[36px]" title="Aktifkan / Nonaktifkan Pengingat">
                            <input type="checkbox" {{ $reminder->status_aktif ? 'checked' : '' }}
                                   onchange="toggleReminderStatus({{ $reminder->id }})"
                                   class="sr-only toggle-switch-input">
                            <div class="w-9 h-5 rounded-full toggle-switch-track relative">
                                <div class="w-4 h-4 rounded-full toggle-switch-thumb absolute"></div>
                            </div>
                        </label>

                        <!-- Tombol Ubah -->
                        <button type="button"
                            @click="editReminder({{ $reminder->id }}, {{ \Illuminate\Support\Js::from($reminder->jenis) }}, {{ \Illuminate\Support\Js::from($reminder->waktu_kirim ? \Carbon\Carbon::parse($reminder->waktu_kirim)->format('Y-m-d\TH:i') : '') }}, {{ \Illuminate\Support\Js::from($reminder->isi_pesan) }}, {{ $reminder->status_aktif ? 'true' : 'false' }})"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container-high transition-colors"
                            title="Ubah Pengingat" aria-label="Ubah Pengingat">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                        </button>

                        <!-- Tombol Kirim Uji Coba -->
                        <form action="{{ route('admin.modul.reminder.kirim-test', $reminder->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" 
                                class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:text-success hover:bg-success-container/40 transition-colors"
                                title="Kirim Uji Coba WhatsApp" aria-label="Kirim Uji Coba WhatsApp">
                                <span class="material-symbols-outlined text-[18px]">send</span>
                            </button>
                        </form>

                        <!-- Tombol Hapus -->
                        <button type="button"
                            @click="bukaHapusModal({{ $reminder->id }}, {{ \Illuminate\Support\Js::from(str_replace('_', ' ', $reminder->jenis)) }}, {{ \Illuminate\Support\Js::from(route('admin.modul.reminder.destroy', $reminder->id)) }})"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-error hover:bg-error-container/40 transition-colors"
                            title="Hapus Pengingat" aria-label="Hapus Pengingat">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center">
                    <x-m3.keadaan-kosong judul="Belum ada jadwal pengingat" penjelasan="Belum ada jadwal pengingat otomatis yang dibuat." ikon="notifications_off">
                        <x-m3.tombol jenis="kedua" @click="tambahReminder()">Tambah Pengingat</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                </div>
            @endforelse
        </div>
    </x-m3.kartu>

    <!-- Modal Formulir Tambah / Ubah Reminder (Alpine.js) -->
    <div
        x-show="showModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="tutupModal()"
        @keydown.escape.window="tutupModal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalReminderTitle"
    >
        <div
            x-show="showModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden my-auto"
            @click.stop
        >
            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between bg-surface-container-lowest shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" x-text="isEdit ? 'edit_calendar' : 'add_alert'">add_alert</span>
                    </div>
                    <div>
                        <h2 id="modalReminderTitle" class="font-serif font-bold text-lg sm:text-xl text-on-surface" x-text="isEdit ? 'Ubah Jadwal Pengingat' : 'Tambah Jadwal Pengingat'">Tambah Jadwal Pengingat</h2>
                        <p class="text-xs text-on-surface-variant" x-text="isEdit ? 'Perbarui detail dan pesan pengingat WA' : 'Atur jadwal siaran pengingat WhatsApp otomatis'">Atur jadwal siaran pengingat WhatsApp otomatis</p>
                    </div>
                </div>
                <button type="button" @click="tutupModal()" class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors" aria-label="Tutup dialog">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Modal Form Content --}}
            <form :action="formAction" method="POST" id="form-reminder" class="flex flex-col flex-1 overflow-y-auto">
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="!isEdit">

                <div class="p-6 space-y-4 flex-1">
                    {{-- Jenis / Judul --}}
                    <div>
                        <label for="input-jenis" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">
                            Jenis / Judul Pengingat <span class="text-error">*</span>
                        </label>
                        <input type="text" name="jenis" id="input-jenis" x-model="jenis" required placeholder="misal: jumatan_h1"
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm transition-colors">
                        <p class="mt-1 text-xs text-on-surface-variant">Gunakan pengenal ringkas seperti jumatan_h1, zakat_fitrah, atau idul_adha</p>
                    </div>

                    {{-- Waktu Kirim --}}
                    <div>
                        <label for="input-waktu-kirim" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">
                            Waktu Kirim Siaran <span class="text-error">*</span>
                        </label>
                        <input type="datetime-local" name="waktu_kirim" id="input-waktu-kirim" x-model="waktu_kirim" required
                               class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm transition-colors">
                        <p class="mt-1 text-xs text-on-surface-variant">Pilih tanggal dan waktu pesan disiarkan ke jemaah</p>
                    </div>

                    {{-- Isi Pesan WhatsApp --}}
                    <div>
                        <label for="input-isi-pesan" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">
                            Isi Pesan WhatsApp <span class="text-error">*</span>
                        </label>
                        <textarea name="isi_pesan" id="input-isi-pesan" x-model="isi_pesan" rows="4" required placeholder="Tuliskan template pesan pengingat WA..."
                                  class="w-full min-h-[110px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm transition-colors resize-y leading-relaxed"></textarea>
                        <p class="mt-1 text-xs text-on-surface-variant">Tuliskan template pesan WhatsApp yang akan dikirimkan otomatis</p>
                    </div>

                    {{-- Status Aktif Checkbox --}}
                    <label class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-outline-variant/60 bg-surface-container-low hover:bg-surface-container/60 cursor-pointer transition-colors">
                        <div class="flex-1 text-left pr-3">
                            <p class="text-sm font-semibold text-on-surface">Aktifkan Pengingat Otomatis</p>
                            <p class="text-xs text-on-surface-variant">Pesan akan dikirim otomatis saat waktu siaran tiba</p>
                        </div>
                        <input type="checkbox" name="status_aktif" value="1" id="status_aktif_input" x-model="status_aktif"
                               class="w-5 h-5 rounded text-primary focus:ring-primary border-outline-variant cursor-pointer accent-primary">
                    </label>
                </div>

                {{-- Modal Footer Actions --}}
                <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5 shrink-0">
                    <x-m3.tombol jenis="teks" type="button" @click="tutupModal()">
                        Batal
                    </x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="submit" ikon="save">
                        <span x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Pengingat'">Simpan Pengingat</span>
                    </x-m3.tombol>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Reminder (Alpine.js) -->
    <div
        x-show="showHapusModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="tutupHapusModal()"
        @keydown.escape.window="tutupHapusModal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalHapusTitle"
    >
        <div
            x-show="showHapusModal"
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
                    <h3 id="modalHapusTitle" class="font-serif font-bold text-lg text-on-surface">Hapus Pengingat</h3>
                    <p class="text-xs text-on-surface-variant">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>
            <div class="p-6">
                <p class="text-sm text-on-surface-variant leading-relaxed">
                    Pengingat <span class="font-bold text-on-surface" x-text="hapusData.nama"></span> akan dihapus permanen dari sistem. Lanjutkan penghapusan?
                </p>
            </div>
            <form :action="hapusData.url" method="POST" class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <x-m3.tombol jenis="teks" type="button" @click="tutupHapusModal()">
                    Batal
                </x-m3.tombol>
                <x-m3.tombol jenis="bahaya" type="submit" ikon="delete">
                    Hapus
                </x-m3.tombol>
            </form>
        </div>
    </div>
</div>

<script>
    function reminderApp() {
        return {
            memuat: false,
            showModal: false,
            showHapusModal: false,
            isEdit: false,
            editId: null,
            jenis: '',
            waktu_kirim: '',
            isi_pesan: '',
            status_aktif: true,
            formAction: '{{ route('admin.modul.reminder.store') }}',
            hapusData: {
                id: null,
                nama: '',
                url: ''
            },
            tambahReminder() {
                this.isEdit = false;
                this.editId = null;
                this.jenis = '';
                this.waktu_kirim = '';
                this.isi_pesan = '';
                this.status_aktif = true;
                this.formAction = '{{ route('admin.modul.reminder.store') }}';
                this.showModal = true;
            },
            editReminder(id, jenis, waktuKirim, isiPesan, statusAktif) {
                this.isEdit = true;
                this.editId = id;
                this.jenis = jenis;
                this.waktu_kirim = waktuKirim;
                this.isi_pesan = isiPesan;
                this.status_aktif = Boolean(statusAktif);
                this.formAction = '{{ url('admin/modul/reminder') }}/' + id;
                this.showModal = true;
            },
            tutupModal() {
                this.showModal = false;
            },
            bukaHapusModal(id, nama, urlHapus) {
                this.hapusData = {
                    id: id,
                    nama: nama,
                    url: urlHapus
                };
                this.showHapusModal = true;
            },
            tutupHapusModal() {
                this.showHapusModal = false;
            }
        };
    }

    function konfirmasiHapus(id, nama, urlHapus) {
        window.dispatchEvent(new CustomEvent('buka-hapus-reminder', {
            detail: { id, nama, url: urlHapus }
        }));
    }

    async function toggleReminderStatus(id) {
        try {
            const response = await fetch(`{{ url('admin/modul/reminder') }}/${id}/toggle`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const res = await response.json();
            if (res.success) {
                console.log(res.message);
            }
        } catch (e) {
            console.error("Gagal mengubah status toggle:", e);
        }
    }
</script>

@endsection
