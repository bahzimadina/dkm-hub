@extends('layouts.portal')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <a href="{{ route('kurban.public.create') }}">Pendaftaran Kurban</a>
        <span class="sep">/</span>
        <span>Bukti Terkirim</span>
    </nav>
    <h1 class="pg-title mt-1">Bukti Terkirim</h1>
    <p class="pg-sub">Pendaftaran Anda menunggu verifikasi amil.</p>
@endsection

@section('content')
<div class="pg-wrap">
<div class="max-w-2xl mx-auto p-6 bg-white rounded-lg shadow-md mt-12">
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-success px-4 py-3 rounded mb-4" role="alert">
            {{ session('success') }}
        </div>
    @endif
    <h1 class="text-3xl font-bold text-primary mb-4">Bukti Transfer Terkirim</h1>
    <p class="text-lg text-gray-700 mb-6">
        Terima kasih! Bukti transfer Anda telah berhasil diunggah. Tim administrasi akan memverifikasi dalam 1‑2 hari kerja.
    </p>
    <a href="{{ route('kurban.public.create') }}" class="inline-block bg-primary text-surface hover:bg-primary-light transition py-2 px-4 rounded">
        Daftar Qurban Lainnya
    </a>
</div>
</div>
@endsection
