<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;

/**
 * FR-KRB-09 (2026-10-14): QR surat pengambilan kupon kurban/mustahik,
 * dikirim langsung sebagai gambar lewat chat (bot WhatsApp) -- baik atas
 * permintaan penerima sendiri (FaqService::jawabKurban) maupun atas nama
 * penerima oleh pengurus (DkmMustahik aksi 'qr').
 *
 * PENTING: isi QR HARUS sama persis dengan QR yang tampil di website
 * (modal "Surat Pengambilan", lihat admin/kurban/mustahik.blade.php,
 * renderQr() -> activeCode = kuponCode || kodeMustahik) -- yaitu teks
 * mentah kode kupon, BUKAN URL -- supaya satu kupon = satu QR yang sama
 * di mana pun dicetak/ditampilkan, dan cocok dipindai scanner posko yang
 * sudah ada (admin/kurban/scanner.blade.php).
 */
class KuponQrService
{
    /**
     * Buat PNG QR untuk sebuah kode kupon dan simpan ke public/exports/qr-kupon.
     * Mengembalikan URL publik absolut siap dilampirkan ke chat.
     */
    public function buatUntukKode(string $kodeKupon): string
    {
        $qrCode = new QrCode(
            data: $kodeKupon,
            size: 400,
            margin: 16,
            foregroundColor: new Color(0, 54, 38), // --color-primary DKM Hub
            backgroundColor: new Color(255, 255, 255),
        );

        $png = (new PngWriter())->write($qrCode)->getString();

        $dir = public_path('exports/qr-kupon');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        // Nama berkas deterministik per kode (boleh ditimpa) -- QR suatu
        // kupon isinya selalu sama, tidak perlu token acak baru tiap kirim.
        $namaBerkas = 'QR-' . preg_replace('/[^A-Za-z0-9\-]/', '', $kodeKupon) . '.png';
        file_put_contents($dir . '/' . $namaBerkas, $png);

        return url('exports/qr-kupon/' . $namaBerkas);
    }
}
