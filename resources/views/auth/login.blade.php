@extends('layouts.auth')

@section('title', 'Masuk - DKM Hub')

@section('content')
    <div class="w-full space-y-8 bg-surface p-8 rounded-2xl border border-outline-variant shadow-xl">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-primary/10 text-primary mb-4">
                <span class="material-symbols-outlined text-[36px]">lock</span>
            </div>
            <h2 class="text-2xl font-bold text-primary tracking-tight">Masuk ke DKM Hub</h2>
            <p class="mt-2 text-sm text-on-surface-variant">
                Masukkan kontak dan password akun kamu untuk melanjutkan.
            </p>
        </div>

        @if ($errors->any())
            <div class="bg-error-container border-l-4 border-red-500 p-4 rounded-md">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <span class="material-symbols-outlined text-red-500">error</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-error font-medium">
                            {{ $errors->first() }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <form class="mt-8 space-y-6" action="{{ route('login.attempt') }}" method="POST">
            @csrf

            <div class="space-y-4">
                <div>
                    <label for="kontak" class="block text-sm font-semibold text-on-surface mb-2">Kontak</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-on-surface-variant">
                            <span class="material-symbols-outlined">person</span>
                        </span>
                        <input id="kontak" name="kontak" type="text" required autofocus
                            value="{{ old('kontak') }}"
                            class="appearance-none rounded-lg relative block w-full pl-10 pr-3 py-3 border border-outline-variant placeholder-gray-400 text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="Nomor WhatsApp atau kontak terdaftar">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-on-surface mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-on-surface-variant">
                            <span class="material-symbols-outlined">lock</span>
                        </span>
                        <input id="password" name="password" type="password" required
                            class="appearance-none rounded-lg relative block w-full pl-10 pr-3 py-3 border border-outline-variant placeholder-gray-400 text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="Password">
                    </div>
                </div>
            </div>

            <div>
                <button type="submit"
                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-bold rounded-lg text-surface bg-primary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all duration-200 shadow-md hover:shadow-lg">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <span class="material-symbols-outlined text-surface/80">login</span>
                    </span>
                    Masuk
                </button>
            </div>
        </form>

        <div class="text-center text-xs text-on-surface-variant mt-4">
            Jalur ini terpisah dari login via tautan WhatsApp.
        </div>
    </div>
@endsection
