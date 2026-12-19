<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kas Keuangan - {{ $namaMasjid ?? 'DKM Hub' }}</title>
    <style>
        @page {
            margin: 20px;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            text-transform: uppercase;
        }
        .header p {
            margin: 2px 0 0 0;
            color: #666;
            font-size: 11px;
        }
        .summary-box {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .summary-box td {
            width: 33.33%;
            padding: 10px;
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
            text-align: center;
        }
        .summary-title {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            font-weight: bold;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
        }
        .table-data th {
            background-color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            color: {{ $warnaPdf['onPrimary'] ?? '#fff' }};
            padding: 8px;
            font-size: 10px;
            text-transform: uppercase;
            text-align: left;
        }
        .table-data td {
            padding: 7px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-green { color: #166534; font-weight: bold; }
        .text-red { color: #991b1b; font-weight: bold; }
        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
<body>
    @php
        $riwayatKas = $riwayatKas ?? $transaksi ?? collect();
    @endphp
    <div class="header">
        <h1>LAPORAN KELEMBAGAAN KAS MASJID {{ strtoupper($namaMasjid ?? 'DKM HUB') }}</h1>
        @if(isset($periode))
            <p style="font-weight: bold; color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};">Periode: {{ $periode }}</p>
        @endif
        <p>Dicetak Pada: {{ $dicetak ?? date('d F Y, H:i') . ' WIB' }}</p>
        @if(!empty($dipotong))
            <p style="color: #a05a00; font-weight: bold;">
                Catatan: menampilkan {{ number_format($maksBaris ?? 0, 0, ',', '.') }} transaksi TERBARU dari total
                {{ number_format($totalBaris ?? 0, 0, ',', '.') }} transaksi pada periode ini. Untuk data lengkap,
                gunakan ekspor Excel.
            </p>
        @endif
    </div>

    <!-- Summary Box -->
    <table class="summary-box">
        <tr>
            <td>
                <div class="summary-title">Total Pemasukan</div>
                <div class="summary-value text-green">Rp {{ number_format($summary['total_pemasukan'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-title">Total Pengeluaran</div>
                <div class="summary-value text-red">Rp {{ number_format($summary['total_pengeluaran'] ?? 0, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-title">Saldo Kas Akhir</div>
                <div class="summary-value" style="color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};">Rp {{ number_format($summary['total_saldo'] ?? 0, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Detail Transaksi -->
    <table class="table-data">
        <thead>
            <tr>
                <th width="12%">Tanggal</th>
                <th width="38%">Keterangan Transaksi</th>
                <th width="15%" class="text-center">Sumber</th>
                <th width="15%" class="text-center">Tipe</th>
                <th width="20%" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayatKas as $kas)
            <tr>
                <td>{{ $kas->tanggal ? \Carbon\Carbon::parse($kas->tanggal)->format('d/m/Y') : '-' }}</td>
                <td>
                    <strong>{{ $kas->keterangan }}</strong><br>
                    <span style="font-size: 9px; color: #777;">Oleh: {{ $kas->creator->name ?? $kas->user->name ?? 'Marbot Masjid' }}</span>
                </td>
                <td class="text-center" style="font-size: 9px; font-weight: bold;">{{ strtoupper($kas->sumber ?? '-') }}</td>
                <td class="text-center">
                    <span class="{{ $kas->tipe === 'pemasukan' ? 'text-green' : 'text-red' }}">
                        {{ ucfirst($kas->tipe) }}
                    </span>
                </td>
                <td class="text-right {{ $kas->tipe === 'pemasukan' ? 'text-green' : 'text-red' }}">
                    {{ $kas->tipe === 'pengeluaran' ? '-' : '+' }} Rp {{ number_format($kas->nominal, 0, ',', '.') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Belum ada data transaksi kas.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Laporan Resmi {{ $namaMasjid ?? 'DKM Hub' }}: Sah & Terverifikasi Sistem</p>
    </div>
</body>
</html>