@extends('layouts.auth')

@section('title', 'Verifikasi Keamanan - DKM Hub')

@section('content')
    <div class="w-full space-y-8 bg-surface p-8 rounded-2xl border border-outline-variant shadow-xl">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-primary/10 text-primary mb-4 animate-bounce">
                <span class="material-symbols-outlined text-[36px]">security_key</span>
            </div>
            <h2 class="text-2xl font-bold text-primary tracking-tight">Verifikasi WhatsApp</h2>
            <p class="mt-2 text-sm text-on-surface-variant">
                Untuk keamanan akun Anda, masukkan 4-digit kode OTP yang telah kami kirimkan ke nomor WhatsApp Anda.
            </p>
        </div>

        @if (session('error'))
            <div class="bg-error-container border-l-4 border-red-500 p-4 rounded-md">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <span class="material-symbols-outlined text-red-500">error</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-error font-medium">
                            {{ session('error') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <form class="mt-8 space-y-6" action="{{ route('login.magic.verify', request()->query()) }}" method="POST">
            @csrf
            <input type="hidden" name="api_key" value="{{ request()->query('api_key') }}">


            <div class="rounded-md shadow-sm">
                <div>
                    <label for="otp" class="block text-sm font-semibold text-on-surface mb-2">Kode OTP WhatsApp</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-on-surface-variant">
                            <span class="material-symbols-outlined">key</span>
                        </span>
                        <input id="otp" name="otp" type="text" maxlength="4" required 
                            class="appearance-none rounded-lg relative block w-full pl-10 pr-3 py-3 border border-outline-variant placeholder-gray-400 text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary text-center font-bold tracking-[1em] text-xl" 
                            placeholder="••••">
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" 
                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-bold rounded-lg text-surface bg-primary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all duration-200 shadow-md hover:shadow-lg">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <span class="material-symbols-outlined text-surface/80">login</span>
                    </span>
                    Verifikasi & Login
                </button>
            </div>
        </form>

        <div class="text-center text-xs text-on-surface-variant mt-4">
            Link dan kode OTP ini akan kedaluwarsa dalam 15 menit.
        </div>
    </div>

<script>
    // Membatasi input OTP hanya angka dan otomatis fokus
    document.getElementById('otp').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    window.onload = function() {
        document.getElementById('otp').focus();
    };
</script>
@endsection
