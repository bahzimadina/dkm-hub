<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran Zakat - {{ $transaksi->nomor_referensi }}</title>
    <style>
        @page {
            margin: 15px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
            font-size: 12px;
            line-height: 1.3;
        }

        .container {
            border: 2px solid {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            padding: 20px;
            border-radius: 8px;
            background-color: #fff;
        }

        .header {
            border-bottom: 2px solid {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header table {
            width: 100%;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
        }

        .ref-number {
            text-align: right;
            font-family: monospace;
            font-size: 11px;
            color: {{ $warnaPdf['primary'] ?? '#0f3d3e' }};
            font-weight: bold;
        }

        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .content-table td {
            padding: 6px 4px;
            vertical-align: middle;
        }

        .label {
            width: 28%;
            font-weight: bold;
            color: #555;
        }

        .value {
            width: 72%;
        }

        .amount-box {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            color: #166534;
            display: inline-block;
        }

        .footer {
            margin-top: 15px;
            width: 100%;
            border-t: 1px dashed #e5e7eb;
            padding-top: 10px;
        }

        .footer table {
            width: 100%;
        }

        .stamp-box {
            text-align: center;
            width: 40%;
        }

        .stamp-title {
            font-size: 11px;
            color: #666;
            margin-bottom: 35px;
        }

        .badge-verified {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header Kuitansi -->
        <div class="header">
            <table>
                <tr>
                    <td>
                        <div class="title">DKM HUB MASJID</div>
                        <div class="subtitle">KUITANSI PEMBAYARAN RESMI ZAKAT & INFAK</div>
                    </td>
                    <td class="ref-number">
                        NO: {{ $transaksi->nomor_referensi }}<br>
                        <span style="font-weight: normal; color: #666;">TGL:
                            {{ \Carbon\Carbon::parse($transaksi->waktu_transaksi)->format('d/m/Y H:i') }} WIB</span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Rincian Transaksi -->
        <table class="content-table">
            <tr>
                <td class="label">Telah Diterima Dari</td>
                <td class="value">: <strong>{{ $zakat->nama_jiwa_keluarga ?? 'Hamba Allah' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Jenis Penyaluran</td>
                <td class="value">: <span
                        style="text-transform: uppercase; font-weight: bold;">{{ $transaksi->jenis_pembayaran }}</span>
                </td>
            </tr>
            <tr>
                <td class="label">Status Verifikasi</td>
                <td class="value">: <span class="badge-verified">LUNAS / TERVERIFIKASI</span></td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td class="value">: Transfer Bank ({{ $transaksi->rekening_tujuan }})</td>
            </tr>
            <tr>
                <td class="label">Jumlah Pembayaran</td>
                <td class="value">
                    : <div class="amount-box">Rp {{ number_format($transaksi->nominal, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <!-- Footer & Tanda Tangan Amil -->
        <div class="footer">
            <table>
                <tr>
                    <td style="font-size: 10px; color: #777; vertical-align: bottom;">
                        <i>* Kuitansi ini diterbitkan secara elektronik oleh sistem DKM Hub dan sah tanpa tanda tangan
                            basah.</i>
                    </td>
                    <td class="stamp-box">
                        <div class="stamp-title">Panitia Amil Zakat DKM Hub</div>
                        <strong>( Amil Terverifikasi )</strong>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>