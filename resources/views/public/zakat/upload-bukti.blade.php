@extends('layouts.portal')

@section('title', 'Upload Bukti Transfer - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <a href="{{ route('zakat.create') }}">Zakat & Infak</a>
        <span class="sep">/</span>
        <span>Unggah Bukti Transfer</span>
    </nav>
    <h1 class="pg-title mt-1">Unggah Bukti Transfer</h1>
    <p class="pg-sub">Unggah foto bukti transfer agar pengajuan Anda diverifikasi amil.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <div class="max-w-2xl mx-auto">
        <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant">
            <!-- Header -->
            <div class="bg-primary p-6 text-on-primary">
                <h2 class="font-serif text-xl sm:text-2xl font-bold flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[24px]">upload_file</span>
                    Upload Bukti Transfer
                </h2>
                <p class="text-on-primary-container text-xs mt-1">Transaksi ID: #{{ $transaksi->id }}</p>
            </div>

            <!-- Body -->
            <form action="{{ route('zakat.upload-bukti.submit', $transaksi->id) }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6" x-data="uploadBukti()">
                @csrf

                <!-- Reminder Transfer Amount -->
                <div class="bg-surface-container-low border border-outline-variant/60 rounded-xl p-4">
                    <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Nominal yang Ditransfer:</p>
                    <p class="font-serif text-2xl font-bold text-primary tabular-nums">Rp {{ number_format($transaksi->nominal, 0, ',', '.') }}</p>
                    <p class="text-xs text-on-surface-variant mt-1">Pas tanpa tambahan. Kode unik {{ $transaksi->kode_unik }} hanya penanda konfirmasi.</p>
                </div>

                <!-- Upload Field -->
                <div>
                    <label class="block text-sm font-semibold text-on-surface mb-1.5">File Bukti Transfer <span class="text-error">*</span></label>
                    <p class="text-xs text-on-surface-variant mb-3">Format: JPG, PNG, atau JPEG. Maksimal 2MB.</p>

                    <div class="flex justify-center rounded-2xl border-2 border-dashed border-outline-variant hover:border-primary/60 px-6 py-10 relative bg-surface-container-low/50 hover:bg-surface-container-low transition-colors"
                         @dragover.prevent="dragover = true"
                         @dragleave.prevent="dragover = false"
                         @drop.prevent="dropHandler($event)"
                         :class="{'bg-primary/5 border-primary': dragover}">
                        
                        <input type="file" id="bukti_transfer" name="bukti_transfer" required 
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" 
                               @change="fileChosen" 
                               accept="image/png, image/jpeg, image/jpg">
                        
                        <!-- Preview Image -->
                        <div x-show="imageUrl" class="text-center w-full" x-cloak>
                            <img :src="imageUrl" class="mx-auto max-h-64 rounded-xl border border-outline-variant shadow-sm mb-3">
                            <p class="text-sm font-medium text-on-surface" x-text="fileName"></p>
                            <button type="button" @click="removeImage" class="mt-2 text-error text-xs font-semibold hover:underline">
                                Ganti Gambar
                            </button>
                        </div>

                        <!-- Upload Icon -->
                        <div x-show="!imageUrl" class="text-center">
                            <span class="material-symbols-outlined text-5xl text-outline/40 mb-2">cloud_upload</span>
                            <p class="text-sm font-semibold text-on-surface">Pilih atau letakkan file bukti di sini</p>
                            <p class="text-xs text-on-surface-variant mt-0.5">JPG, PNG (Maks. 2MB)</p>
                        </div>
                    </div>

                    @error('bukti_transfer')
                        <p class="text-error text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Info -->
                <div class="bg-success-container border border-success/30 rounded-xl p-4 flex gap-3 text-on-success-container">
                    <span class="material-symbols-outlined text-success text-xl shrink-0 mt-0.5">info</span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider">Verifikasi Transaksi</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Setelah upload, sistem dan petugas amil akan meninjau serta memverifikasi catatan transaksi Anda.
                        </p>
                    </div>
                </div>

                <!-- Submit Button -->
                <x-m3.tombol jenis="utama" type="submit" class="w-full min-h-[52px]" ikon="check_circle" ::disabled="!imageUrl">
                    Konfirmasi Upload
                </x-m3.tombol>
            </form>
        </div>
    </div>
</div>

<script>
function uploadBukti() {
    return {
        dragover: false,
        imageUrl: null,
        fileName: '',
        fileChosen(event) {
            this.processFile(event.target.files);
        },
        dropHandler(event) {
            this.dragover = false;
            if (event.dataTransfer.files.length > 0) {
                this.processFile(event.dataTransfer.files);
                document.getElementById('bukti_transfer').files = event.dataTransfer.files;
            }
        },
        processFile(files) {
            if (!files || files.length === 0) return;
            const file = files[0];
            if (!file.type.match('image.*')) {
                alert('Hanya file gambar (JPG/PNG) yang diperbolehkan.');
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file maksimal 2MB.');
                return;
            }
            this.fileName = file.name;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.imageUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        removeImage() {
            this.imageUrl = null;
            this.fileName = '';
            document.getElementById('bukti_transfer').value = '';
        }
    }
}
</script>
@endsection
