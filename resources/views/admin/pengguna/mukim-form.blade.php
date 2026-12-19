@extends('layouts.panel')

@section('title', ($jemaah->exists ? 'Ubah' : 'Tambah') . ' Jamaah Mukim: DKM Hub Admin')
@section('page-title', ($jemaah->exists ? 'Ubah' : 'Tambah') . ' Jamaah Mukim')
@section('page-subtitle', 'Lengkapi data jemaah yang bermukim di lingkungan masjid')

@section('content')

<div class="mb-5 flex items-center gap-2 text-xs text-[#5a7a8a]">
    <a href="{{ url('admin/pengguna') }}" class="hover:text-[#003626]">Manajemen Pengguna</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <a href="{{ route('admin.mukim.index') }}" class="hover:text-[#003626]">Jamaah Mukim</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="font-medium text-[#17232A]">{{ $jemaah->exists ? 'Ubah' : 'Tambah' }}</span>
</div>

@if ($errors->any())
<div class="mb-5 rounded-xl border border-error/30 bg-error-container/40 px-4 py-3 text-sm text-on-error-container">
    <ul class="list-inside list-disc space-y-1">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ $jemaah->exists ? route('admin.mukim.update', $jemaah) : route('admin.mukim.store') }}"
      class="max-w-3xl rounded-2xl border border-[#E2E8F0] bg-white p-6">
    @csrf
    @if($jemaah->exists) @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Nama Lengkap <span class="text-error">*</span></label>
            <input type="text" name="nama" value="{{ old('nama', $jemaah->nama) }}" required
                   class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Status <span class="text-error">*</span></label>
            <select name="status_mukim" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">
                @foreach(\App\Models\Jemaah::STATUS as $nilai => $label)
                    <option value="{{ $nilai }}" {{ old('status_mukim', $jemaah->status_mukim) === $nilai ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-[#5a7a8a]">Mukim = berdomisili di lingkungan masjid.</p>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">
                <option value="">- tidak diisi -</option>
                <option value="L" {{ old('jenis_kelamin', $jemaah->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                <option value="P" {{ old('jenis_kelamin', $jemaah->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan</option>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Jumlah Tanggungan</label>
            <input type="number" name="tanggungan" min="0" max="50" value="{{ old('tanggungan', $jemaah->tanggungan) }}"
                   class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Nomor WhatsApp</label>
            <input type="text" name="kontak" value="{{ old('kontak', $jemaah->kontak) }}" placeholder="08xxxxxxxxxx"
                   class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">
            <p class="mt-1 text-xs text-[#5a7a8a]">Otomatis dinormalkan ke format 62… (contoh: 0812 → 62812).</p>
        </div>

        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Alamat</label>
            <textarea name="alamat" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">{{ old('alamat', $jemaah->alamat) }}</textarea>
        </div>

        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-[#5a7a8a]">Catatan</label>
            <textarea name="catatan" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#132A36] focus:ring-0">{{ old('catatan', $jemaah->catatan) }}</textarea>
        </div>
    </div>

    <div class="mt-6 flex items-center gap-3">
        <button type="submit" class="rounded-lg bg-[#132A36] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#003626]">
            {{ $jemaah->exists ? 'Simpan Perubahan' : 'Simpan Data' }}
        </button>
        <a href="{{ route('admin.mukim.index') }}" class="rounded-lg border border-[#E2E8F0] px-5 py-2.5 text-sm font-semibold text-[#17232A] hover:bg-[#F8FAFA]">Batal</a>
    </div>
</form>
@endsection
