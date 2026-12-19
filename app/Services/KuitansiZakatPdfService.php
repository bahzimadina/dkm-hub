<?php

namespace App\Services;

use App\Models\TransaksiTransfer;
use App\Models\Zakat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class KuitansiZakatPdfService
{
    /**
     * Download Kuitansi Zakat PDF by TransaksiTransfer ID or Zakat ID.
     */
    public function download(int $id)
    {
        $transaksi = TransaksiTransfer::with('zakat')->find($id);
        $zakat = null;

        if ($transaksi) {
            $zakat = $transaksi->zakat;
        } else {
            $zakat = Zakat::with('transaksiTransfer')->find($id);
            if ($zakat) {
                $transaksi = $zakat->transaksiTransfer;
            }
        }

        if (! $transaksi) {
            throw new ModelNotFoundException("Data transaksi kuitansi dengan ID #{$id} tidak ditemukan.");
        }

        if (! $zakat) {
            $zakat = (object) [
                'nama_jiwa_keluarga' => 'Hamba Allah',
                'alamat' => '-',
                'jenis' => $transaksi->jenis_pembayaran ?? 'zakat',
                'nominal' => $transaksi->nominal,
                'berat_beras_kg' => null,
                'tanggal' => $transaksi->waktu_transaksi ?? now(),
            ];
        }

        $pdf = Pdf::loadView('pdf.kuitansi_zakat', [
            'transaksi' => $transaksi,
            'zakat' => $zakat,
            'warnaPdf' => app(\App\Services\DynamicThemeService::class)->warnaUntukPdf(),
        ]);

        $fileName = 'kuitansi-zakat-' . ($transaksi->nomor_referensi ?: $transaksi->id) . '.pdf';

        return $pdf->download($fileName);
    }
}
