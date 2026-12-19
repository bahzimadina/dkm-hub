<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Pengambilan - {{ $mustahik->nama }}</title>
    <style>
        /* F2 tahap 2 (2026-09-29): reset margin/padding dihapus dari selector
           universal, gaya tanpa lapisan mengalahkan @layer utilities milik
           Tailwind v4 (bikin mx-auto / m-* / p-* mati). Preflight sudah
           menangani reset-nya. */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }

        .kupon {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            background: white;
            border: 3px solid #003626;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px dashed #003626;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .header h1 {
            color: #003626;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .kode-kupon {
            text-align: center;
            background: #003626;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .kode-kupon .label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        .kode-kupon .kode {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 2px;
            font-family: 'Courier New', monospace;
        }

        .barcode-container {
            text-align: center;
            background: #f9f9f9;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .barcode-wrapper {
            display: inline-block;
            background: white;
            padding: 10px;
            border-radius: 4px;
        }

        .barcode-wrapper svg {
            display: block;
            max-width: 100%;
            height: auto;
        }

        .info-section {
            margin-top: 20px;
        }

        .info-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            flex: 0 0 120px;
            font-weight: bold;
            color: #003626;
            font-size: 13px;
        }

        .info-value {
            flex: 1;
            color: #333;
            font-size: 13px;
        }

        .kategori-badge {
            display: inline-block;
            background: #003626;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px dashed #003626;
            font-size: 12px;
            color: #999;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .kupon {
                box-shadow: none;
                border: 2px solid #003626;
                page-break-inside: avoid;
            }

            .no-print {
                display: none;
            }
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #003626;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .print-button:hover {
            background: #003626; opacity: 0.9;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">🖨️ Cetak Surat Pengambilan</button>

    <div class="kupon">
        <div class="header">
            <h1>SURAT PENGAMBILAN DAGING KURBAN</h1>
            <p>{{ \App\Models\Setting::get('masjid.nama') ?: 'Masjid DKM Hub' }} &bull; Program Kurban {{ date('Y') }} H</p>
        </div>

        @if(!empty($kuponKurban))
        <div class="kode-kupon" style="background: #003626;">
            <div class="label">Kode QR Pengambilan Daging (Posko)</div>
            <div class="kode">{{ $kuponKurban->code }}</div>
            <div style="margin-top: 5px; font-size: 12px; opacity: 0.9;">
                Status: {{ strtoupper($kuponKurban->status) }}
                @if($kuponKurban->berat_daging_gram > 0)
                 &bull; Jatah: {{ number_format($kuponKurban->berat_daging_gram / 1000, 1) }} kg
                @endif
            </div>
        </div>

        <div class="barcode-container" style="border-color: #003626; background: #e8f2ee;">
            <div class="barcode-wrapper" style="padding: 12px; display: inline-block;">
                <div id="kupon-qr" style="width:160px;height:160px;margin:0 auto;"></div>
            </div>
            <p style="margin-top: 8px; color: #003626; font-size: 12px; font-weight: bold;">QR Code Pengambilan Daging di Posko</p>
        </div>
        @endif

        <div class="kode-kupon">
            <div class="label">Kode Identitas Mustahik</div>
            <div class="kode">{{ $mustahik->kode_kupon }}</div>
        </div>

        <div class="barcode-container">
            <!-- FR-KRB-06: Barcode Code 39 aktual yang dapat dipindai -->
            <div class="barcode-wrapper">
                {!! $barcodeSvg !!}
            </div>
            <p style="margin-top: 10px; color: #666; font-size: 12px;">Barcode Kartu Penerima</p>
        </div>

        <div class="info-section">
            <div class="info-row">
                <div class="info-label">Nama Penerima</div>
                <div class="info-value"><strong>{{ $mustahik->nama }}</strong></div>
            </div>

            <div class="info-row">
                <div class="info-label">Kategori</div>
                <div class="info-value">
                    <span class="kategori-badge">{{ $mustahik->kategoriMustahik->nama ?? $mustahik->kategori ?? 'N/A' }}</span>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Alamat</div>
                <div class="info-value">{{ $mustahik->alamat }}</div>
            </div>

            @if($mustahik->kontak)
            <div class="info-row">
                <div class="info-label">Kontak</div>
                <div class="info-value">{{ $mustahik->kontak }}</div>
            </div>
            @endif

            <div class="info-row">
                <div class="info-label">Status Pengambilan</div>
                <div class="info-value" style="text-transform: uppercase; font-weight: bold; color: #003626;">
                    {{ str_replace('_', ' ', $mustahik->status_penerimaan_kupon ?? 'belum_terima') }}
                </div>
            </div>
        </div>

        <div class="footer">
            <p>{{ \App\Models\Setting::get('masjid.nama') ?: 'Masjid DKM Hub' }}</p>
            <p style="margin-top: 5px;">Dicetak: {{ date('d/m/Y H:i') }} WIB</p>
        </div>
    </div>

    <script src="{{ asset('vendor/qrcodejs-1.0.0.min.js') }}"></script>
    <script>
        @if(!empty($kuponKurban))
        new QRCode(document.getElementById('kupon-qr'), {
            text: {{ \Illuminate\Support\Js::from($kuponKurban->code) }},
            width: 160,
            height: 160,
            correctLevel: QRCode.CorrectLevel.H
        });
        @endif
    </script>
</body>
</html>
