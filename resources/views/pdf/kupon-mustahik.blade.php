<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kupon Penerima - {{ $mustahik->nama }}</title>
    <style>
        @page { margin: 12px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #1f2937; }

        .kupon {
            border: 3px solid {{ $warnaPdf['primary'] ?? '#003626' }};
            border-radius: 12px;
            padding: 18px 20px;
        }
        .header { text-align: center; border-bottom: 2px dashed {{ $warnaPdf['primary'] ?? '#003626' }}; padding-bottom: 12px; }
        .header h1 { color: {{ $warnaPdf['primary'] ?? '#003626' }}; font-size: 18px; letter-spacing: 1px; }
        .header p { color: #6b7280; font-size: 10px; margin-top: 3px; }

        .kode-box {
            text-align: center;
            background: {{ $warnaPdf['primary'] ?? '#003626' }};
            color: {{ $warnaPdf['onPrimary'] ?? '#ffffff' }};
            border-radius: 8px;
            padding: 12px;
            margin: 14px 0 10px 0;
        }
        .kode-box .label { font-size: 8px; letter-spacing: 2px; text-transform: uppercase; }
        .kode-box .kode { font-size: 24px; font-weight: bold; letter-spacing: 2px; margin-top: 4px; }

        .barcode { text-align: center; margin: 10px 0 16px 0; }
        .barcode svg { max-width: 100%; }

        table.info { width: 100%; border-collapse: collapse; }
        table.info td { font-size: 11px; padding: 6px 4px; border-bottom: 1px solid #eef2f7; vertical-align: top; }
        table.info td.label { width: 32%; color: {{ $warnaPdf['primary'] ?? '#003626' }}; font-weight: bold; }

        .catatan {
            margin-top: 14px;
            background: #f8fafc;
            border-left: 3px solid #C67B5C;
            padding: 8px 10px;
            font-size: 9.5px;
            color: #475569;
        }

        .footer { text-align: center; font-size: 9px; color: #94a3b8; margin-top: 14px; }
    </style>
</head>
<body>
<div class="kupon">
    <div class="header">
        <h1>KUPON PENERIMA</h1>
        <p>{{ $masjid }} &bull; Distribusi Daging Kurban</p>
    </div>

    <div class="kode-box">
        <div class="label">Kode Kupon</div>
        <div class="kode">{{ $kupon->code ?? ($mustahik->kode_kupon ?: '-') }}</div>
    </div>

    @if(!empty($barcodeSvg))
    <div class="barcode">{!! $barcodeSvg !!}</div>
    @endif

    <table class="info">
        <tr><td class="label">Nama</td><td>{{ $mustahik->nama }}</td></tr>
        <tr><td class="label">Kategori</td><td>{{ $mustahik->kategoriMustahik->nama ?? $mustahik->kategori ?: '-' }}</td></tr>
        <tr><td class="label">Tanggungan</td><td>{{ (int) $mustahik->tanggungan }} jiwa</td></tr>
        <tr><td class="label">Alamat</td><td>{{ $mustahik->alamat ?: '-' }}</td></tr>
        <tr><td class="label">Kontak</td><td>{{ $mustahik->kontak ?: '-' }}</td></tr>
    </table>

    <div class="catatan">
        Tunjukkan kupon ini (cetak atau digital) saat pengambilan daging kurban.
        Satu kupon berlaku untuk satu kepala keluarga.
    </div>

    <div class="footer">
        Dicetak {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }} &bull; {{ $masjid }}
    </div>
</div>
</body>
</html>
