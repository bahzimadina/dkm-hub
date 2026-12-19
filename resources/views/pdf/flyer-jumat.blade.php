<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Flyer Shalat Jumat - {{ $tanggal }}</title>
    <style>
        @page {
            margin: 0;
            padding: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            background-color: #1e293b;
            color: #ffffff;
        }

        /* Full-page wrapper */
        .page {
            position: relative;
            width: 100%;
            min-height: 100vh;
            background-color: #1e293b;
            padding: 0;
        }

        /* Top & bottom amber bars */
        .bar-top {
            width: 100%;
            height: 8px;
            background-color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};
        }
        .bar-bottom {
            width: 100%;
            height: 8px;
            background-color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};
            position: absolute;
            bottom: 0;
            left: 0;
        }

        /* Inner content */
        .content {
            padding: 44px 48px 60px 48px;
            text-align: center;
        }

        /* Badge pill */
        .badge {
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 3.5px;
            text-transform: uppercase;
            color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};
            border: 1.5px solid {{ $warnaFlyer['aksen'] ?? '#E9C176' }};
            padding: 5px 18px;
            border-radius: 30px;
            margin-bottom: 18px;
        }

        /* Main title */
        .title {
            font-size: 40px;
            font-weight: bold;
            color: #ffffff;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        /* Subtitle */
        .subtitle {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 8px;
        }

        /* Date */
        .date-label {
            font-size: 13px;
            font-weight: bold;
            color: {{ $warnaFlyer['aksen'] ?? '#fcd34d' }};
            margin-bottom: 28px;
        }

        /* Divider */
        .divider {
            width: 60px;
            height: 2px;
            background-color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};
            margin: 0 auto 24px auto;
        }

        /* Section label */
        .section-label {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 16px;
        }

        /* Petugas list */
        .petugas-list {
            text-align: left;
        }

        .petugas-item {
            background-color: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 8px;
            padding: 14px 20px;
            margin-bottom: 10px;
        }

        .jabatan {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            color: {{ $warnaFlyer['aksen'] ?? '#fbbf24' }};
            margin-bottom: 5px;
        }

        .nama {
            font-size: 17px;
            font-weight: bold;
            color: #f1f5f9;
        }

        /* Empty state */
        .empty-state {
            border: 1px dashed rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 24px;
            text-align: center;
        }
        .empty-state p {
            color: #64748b;
            font-size: 13px;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 10px;
            color: #475569;
            letter-spacing: 1.5px;
            padding: 28px 0 36px 0;
        }

        /* Left and right subtle side lines */
        .side-left {
            position: absolute;
            top: 8px;
            left: 0;
            width: 3px;
            height: calc(100% - 16px);
            background-color: {{ $warnaFlyer['aksen_tipis'] ?? 'rgba(245, 158, 11, 0.25)' }};
        }
        .side-right {
            position: absolute;
            top: 8px;
            right: 0;
            width: 3px;
            height: calc(100% - 16px);
            background-color: {{ $warnaFlyer['aksen_tipis'] ?? 'rgba(245, 158, 11, 0.25)' }};
        }
    </style>
</head>
<body>
<div class="page">
    <div class="bar-top"></div>
    <div class="side-left"></div>
    <div class="side-right"></div>

    <div class="content">
        <div class="badge">Jum&#39;at Berkah</div>

        <h1 class="title">Shalat Jum&#39;at</h1>
        <p class="subtitle">{{ \App\Models\Setting::get('masjid.nama') ?: 'Masjid DKM Hub' }}</p>
        <p class="date-label">
            @php
                $hari = ['Sunday'=>'Ahad','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
                $bulan = ['January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus','September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'];
                $dt = \Carbon\Carbon::parse($tanggal);
                $namaHari = $hari[$dt->format('l')] ?? $dt->format('l');
                $namaBulan = $bulan[$dt->format('F')] ?? $dt->format('F');
            @endphp
            {{ $namaHari }}, {{ $dt->format('d') }} {{ $namaBulan }} {{ $dt->format('Y') }}
        </p>

        <div class="divider"></div>
        <p class="section-label">Petugas Shalat Jumat</p>

        <div class="petugas-list">
            @forelse($petugasList as $petugas)
            <div class="petugas-item">
                <p class="jabatan">{{ $petugas->jabatan }}</p>
                <p class="nama">{{ $petugas->nama }}</p>
            </div>
            @empty
            <div class="empty-state">
                <p>Petugas belum diatur untuk tanggal ini.</p>
            </div>
            @endforelse
        </div>
    </div>

    <p class="footer">{{ \App\Models\Setting::get('masjid.nama') ?: 'DKM Hub' }} &bull; Sistem Informasi Masjid</p>

    <div class="bar-bottom"></div>
</div>
</body>
</html>
