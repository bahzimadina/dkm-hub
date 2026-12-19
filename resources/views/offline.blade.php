@extends('layouts.portal')

@section('title', 'Koneksi Offline: DKM Hub')

@section('content')
<div class="pg-wrap py-12 sm:py-16">
    <div class="max-w-xl mx-auto">
        <x-m3.kartu class="text-center p-8 sm:p-10 shadow-sm border border-outline-variant bg-surface-container-lowest rounded-3xl">
            <x-m3.keadaan-kosong 
                ikon="wifi_off" 
                judul="Koneksi Internet Terputus" 
                penjelasan="Anda sedang offline. Periksa jaringan seluler atau Wi-Fi Anda. Halaman yang pernah Anda buka tetap tersimpan di memori perangkat.">
                
                <div class="flex flex-wrap items-center justify-center gap-3 mt-6">
                    <button type="button" 
                            onclick="window.location.reload()" 
                            class="min-h-[44px] px-6 py-2.5 rounded-full text-xs sm:text-sm font-bold bg-primary text-on-primary hover:bg-primary/90 transition-colors shadow-sm flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                        <span class="material-symbols-outlined text-[18px]">refresh</span>
                        <span>Coba Muat Ulang</span>
                    </button>
                    <a href="{{ url('/') }}" 
                       class="min-h-[44px] px-6 py-2.5 rounded-full text-xs sm:text-sm font-semibold bg-surface-container hover:bg-surface-container-high text-on-surface border border-outline-variant transition-colors flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-outline">
                        <span class="material-symbols-outlined text-[18px]">home</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </x-m3.keadaan-kosong>
        </x-m3.kartu>
    </div>
</div>
@endsection
