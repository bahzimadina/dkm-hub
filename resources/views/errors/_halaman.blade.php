{{--
    F1 (2026-09-29): Kerangka halaman galat ramah (dipakai 404/403/419/500/503).
    Material Design 3 Google + Anti-Slop (DKM Hub Design System).
    Mendukung Dynamic Color (FR-TEMA-01) dengan fallback aman bila DB/build bermasalah.
--}}
@php
    try {
        $namaMasjid = \App\Models\Setting::get('masjid.nama') ?: (config('masjid.nama_masjid') ?: 'Masjid');
        $kontakMasjid = (string) (\App\Models\Setting::get('masjid.kontak') ?: '');
    } catch (\Throwable $e) {
        $namaMasjid = config('masjid.nama_masjid') ?: 'Masjid';
        $kontakMasjid = '';
    }

    $temaDinamisAktif = false;
    $temaDinamisVersi = '0';
    try {
        if (class_exists(\App\Services\DynamicThemeService::class)) {
            $temaDinamisAktif = app(\App\Services\DynamicThemeService::class)->aktif();
            if ($temaDinamisAktif) {
                $temaDinamisVersi = (string) (\App\Models\Setting::get('tema.dinamis.diperbarui_pada') ?: '0');
            }
        }
    } catch (\Throwable $e) {
        $temaDinamisAktif = false;
    }

    $waNomor = preg_replace('/\D+/', '', $kontakMasjid);
    if ($waNomor !== '' && str_starts_with($waNomor, '0')) {
        $waNomor = '62' . substr($waNomor, 1);
    }
    $waTeks = rawurlencode('Assalamualaikum, saya butuh bantuan terkait layanan ' . $namaMasjid . '.');

    $ikonMap = [
        403 => 'lock',
        404 => 'search_off',
        419 => 'history_toggle_off',
        500 => 'error_outline',
        503 => 'construction',
    ];
    $ikonTampil = $ikon ?? ($ikonMap[(int) ($kode ?? 0)] ?? 'info');

    // M3 tonal container styling per status code (Dynamic Color tokens dengan fallback kanonik)
    $ikonWadahGaya = match((int) ($kode ?? 0)) {
        403, 419 => 'background-color: var(--color-tertiary-container, var(--color-secondary-container, #FED488)); color: var(--color-on-tertiary-container, var(--color-on-secondary-container, #785A1A));',
        500 => 'background-color: var(--color-error-container, #FFDAD6); color: var(--color-on-error-container, #BA1A1A);',
        404 => 'background-color: var(--color-surface-variant, #F1EEE7); color: var(--color-on-surface-variant, #404944);',
        503 => 'background-color: var(--color-primary-container, #164E3B); color: var(--color-on-primary-container, #87BEA6);',
        default => 'background-color: var(--color-surface-variant, #F1EEE7); color: var(--color-primary, #003626);',
    };

    $badgeLabel = match((int) ($kode ?? 0)) {
        403 => 'Akses Dibatasi · 403',
        404 => 'Tidak Ditemukan · 404',
        419 => 'Sesi Berakhir · 419',
        500 => 'Kendala Sistem · 500',
        503 => 'Pemeliharaan · 503',
        default => 'Galat ' . ($kode ?? ''),
    };
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul }}, {{ $namaMasjid }}</title>
    <meta name="robots" content="noindex">

    {{-- Local fonts: Noto Serif, Plus Jakarta Sans, Material Symbols --}}
    <link rel="stylesheet" href="{{ asset('fonts/noto-serif.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/plus-jakarta-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/material-symbols.css') }}">

    {{-- Dynamic Color (M3) -- override variabel CSS token warna saat tema aktif --}}
    @if ($temaDinamisAktif)
        <link rel="stylesheet" href="{{ asset(\App\Services\DynamicThemeService::CSS_PUBLIK) }}?v={{ $temaDinamisVersi }}">
    @endif

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            /* Default M3 & Design System Tokens (Al-Hikmah Base) */
            --color-primary: #003626;
            --color-on-primary: #FFFFFF;
            --color-primary-container: #164E3B;
            --color-on-primary-container: #87BEA6;
            --color-secondary: #775A19;
            --color-on-secondary: #FFFFFF;
            --color-secondary-container: #FED488;
            --color-on-secondary-container: #785A1A;
            --color-tertiary: #1C3328;
            --color-on-tertiary: #FFFFFF;
            --color-tertiary-container: #324A3E;
            --color-on-tertiary-container: #9EB9A9;
            --color-error: #BA1A1A;
            --color-on-error: #FFFFFF;
            --color-error-container: #FFDAD6;
            --color-on-error-container: #410002;
            --color-surface: #FCF9F2;
            --color-on-surface: #1C1C18;
            --color-surface-variant: #F1EEE7;
            --color-on-surface-variant: #404944;
            --color-outline: #707974;
            --color-outline-variant: #E5E2DB;
            --color-surface-container: #F1EEE7;
            --color-surface-container-low: #F6F3EC;
            --color-surface-container-lowest: #FFFFFF;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background-color: var(--color-surface, #FCF9F2);
            color: var(--color-on-surface, #1C1C18);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .kartu {
            width: 100%;
            max-width: 480px;
            background-color: var(--color-surface-container-lowest, #FFFFFF);
            border: 1px solid var(--color-outline-variant, #E5E2DB);
            border-radius: 28px;
            padding: 36px 28px 32px;
            text-align: center;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05), 0 2px 6px -1px rgba(0, 0, 0, 0.02);
        }

        @media (max-width: 480px) {
            .kartu {
                padding: 28px 20px 24px;
                border-radius: 24px;
            }
        }

        .ikon-wadah {
            width: 64px;
            height: 64px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.15);
        }

        .ikon-wadah .material-symbols-outlined {
            font-size: 32px;
            line-height: 1;
        }

        .badge-kode {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 4px 14px;
            border-radius: 9999px;
            background-color: var(--color-surface-variant, #F1EEE7);
            color: var(--color-primary, #003626);
            border: 1px solid var(--color-outline-variant, #E5E2DB);
            margin-bottom: 14px;
        }

        .judul {
            font-family: 'Noto Serif', Georgia, serif;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.3;
            color: var(--color-primary, #003626);
            margin: 0 0 10px;
            letter-spacing: -0.01em;
        }

        @media (min-width: 480px) {
            .judul {
                font-size: 24px;
            }
        }

        .pesan {
            font-size: 14.5px;
            line-height: 1.6;
            color: var(--color-on-surface-variant, #404944);
            margin: 0 0 20px;
        }

        .kotak-langkah {
            background-color: var(--color-surface-container-low, #F6F3EC);
            border: 1px solid var(--color-outline-variant, #E5E2DB);
            border-radius: 16px;
            padding: 14px 16px;
            margin: 0 0 24px;
            text-align: left;
        }

        .langkah {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .langkah-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13.5px;
            color: var(--color-on-surface-variant, #404944);
            line-height: 1.5;
            padding: 8px 0;
        }

        .langkah-item:not(:last-child) {
            border-bottom: 1px dashed var(--color-outline-variant, #E5E2DB);
        }

        .langkah-ikon {
            font-size: 18px;
            line-height: 1.3;
            color: var(--color-primary, #003626);
            flex-shrink: 0;
            margin-top: 1px;
        }

        .langkah-teks {
            flex: 1;
        }

        .aksi {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .tombol {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            padding: 12px 24px;
            border-radius: 9999px;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease, border-color 0.15s ease, opacity 0.15s ease;
            box-sizing: border-box;
            width: 100%;
        }

        .tombol:active {
            transform: scale(0.98);
        }

        .tombol .material-symbols-outlined {
            font-size: 18px;
            line-height: 1;
        }

        .tombol-utama {
            background-color: var(--color-primary, #003626);
            color: var(--color-on-primary, #FFFFFF);
            border: none;
            box-shadow: 0 2px 8px -1px rgba(0, 0, 0, 0.16);
        }

        .tombol-utama:hover {
            opacity: 0.92;
            color: var(--color-on-primary, #FFFFFF);
        }

        .tombol-kedua {
            background-color: transparent;
            color: var(--color-primary, #003626);
            border: 1.5px solid var(--color-outline, #C0C9C2);
        }

        .tombol-kedua:hover {
            background-color: var(--color-surface-variant, #F1EEE7);
            border-color: var(--color-primary, #003626);
            color: var(--color-primary, #003626);
        }

        .bantuan-teks {
            font-size: 12.5px;
            color: var(--color-on-surface-variant, #707974);
            margin-top: 14px;
        }

        .identitas-masjid {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--color-outline-variant, #E5E2DB);
            font-size: 12px;
            font-weight: 600;
            color: var(--color-on-surface-variant, #707974);
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <main class="kartu">
        <div class="ikon-wadah" style="{{ $ikonWadahGaya }}">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $ikonTampil }}</span>
        </div>

        <div>
            <span class="badge-kode">{{ $badgeLabel }}</span>
        </div>

        <h1 class="judul">{{ $judul }}</h1>
        <p class="pesan">{{ $pesan }}</p>

        @if (! empty($langkah))
            <div class="kotak-langkah">
                <ul class="langkah">
                    @foreach ($langkah as $satu)
                        <li class="langkah-item">
                            <span class="material-symbols-outlined langkah-ikon" aria-hidden="true">check_circle</span>
                            <span class="langkah-teks">{{ $satu }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="aksi">
            @if ($waNomor !== '')
                <a class="tombol tombol-utama" href="https://wa.me/{{ $waNomor }}?text={{ $waTeks }}" target="_blank"
                    rel="noopener noreferrer">
                    <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                    <span>Chat pengurus lewat WhatsApp</span>
                </a>
                <a class="tombol tombol-kedua" href="{{ url('/') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">home</span>
                    <span>Kembali ke beranda</span>
                </a>
            @else
                <a class="tombol tombol-utama" href="{{ url('/') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">home</span>
                    <span>Kembali ke beranda</span>
                </a>
                <p class="bantuan-teks">Butuh bantuan? Silakan hubungi pengurus {{ $namaMasjid }} di masjid.</p>
            @endif
        </div>

        <div class="identitas-masjid">{{ $namaMasjid }}</div>
    </main>
</body>

</html>
