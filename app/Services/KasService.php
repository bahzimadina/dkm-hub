<?php

namespace App\Services;

use App\Models\KasTransaksi;
use App\Models\KasDompet;
use Illuminate\Support\Facades\Schema;

class KasService
{
    /**
     * FR-KAS-02: Auto entry entri infak / transfer ke kas_transaksi
     *
     * @param string $tanggal
     * @param float $nominal
     * @param string $keterangan
     * @param string $sumber
     * @param int $userId
     * @return KasTransaksi
     */

    /**
     * Menghitung total saldo kas akhir (Pemasukan - Pengeluaran)
     *
     * HANYA dompet AKTIF (is_active=true) -- konsisten dengan landing page
     * (PublicMasjidService::financeReport) dan halaman /kas (KasController).
     * Dipakai juga sebagai "Total Saldo Keseluruhan" di export PDF/Excel,
     * jadi kalau tidak di-scope dompet aktif, angka di PDF/Excel akan beda
     * lagi dari /kas setelah bug utamanya diperbaiki (bug QA 2026-10-23).
     */
    public function hitungTotalSaldo(): float
    {
        // Cek nama kolom yang digunakan pada tabel kas_transaksi
        $kolomTipe = Schema::hasColumn('kas_transaksi', 'tipe') ? 'tipe' : 'jenis_transaksi';

        $pemasukan = KasTransaksi::dompetAktif()->where($kolomTipe, 'pemasukan')->sum('nominal');
        $pengeluaran = KasTransaksi::dompetAktif()->where($kolomTipe, 'pengeluaran')->sum('nominal');

        return (float) ($pemasukan - $pengeluaran);
    }

    /**
     * Dompet default untuk jalur API/bot (FR-KAS-05): dompet aktif pertama.
     * Form web admin tetap mewajibkan pilihan dompet secara eksplisit.
     */
    public function defaultDompetId(): ?int
    {
        $id = KasDompet::where('is_active', true)->orderBy('id')->value('id')
            ?? KasDompet::orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * Saldo dompet saat ini (pemasukan - pengeluaran seluruh riwayat).
     */
    public function saldoDompet(int $dompetId): float
    {
        return (float) (KasDompet::find($dompetId)?->saldo ?? 0);
    }

    /**
     * Cegah saldo dompet jadi negatif (revisi 2026-10-16, laporan owner):
     * pengeluaran baru (atau hasil edit) tidak boleh melebihi saldo yang
     * tersedia pada dompet tsb. $excludeTransaksiId dipakai saat EDIT supaya
     * efek transaksi lama dibalik dulu (tidak dihitung dua kali).
     *
     * Return null bila aman untuk disimpan, atau pesan siap tampil (bahasa
     * manusia, tanpa istilah sistem) bila harus ditolak.
     */
    public function pesanJikaPengeluaranMelebihiSaldo(int $dompetId, float $nominal, ?int $excludeTransaksiId = null): ?string
    {
        $dompet = KasDompet::find($dompetId);
        if (! $dompet) {
            return null;
        }

        $kolomTipe = Schema::hasColumn('kas_transaksi', 'tipe') ? 'tipe' : 'jenis_transaksi';
        $saldo = (float) $dompet->saldo;

        if ($excludeTransaksiId) {
            $lama = KasTransaksi::find($excludeTransaksiId);
            if ($lama && (int) $lama->dompet_id === $dompetId) {
                $tipeLama = $lama->{$kolomTipe};
                $nominalLama = (float) $lama->nominal;
                // Balikkan efek transaksi lama supaya saldo dihitung "sebelum" transaksi ini.
                $saldo += $tipeLama === 'pengeluaran' ? $nominalLama : -$nominalLama;
            }
        }

        if ($nominal > $saldo) {
            $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

            return "Saldo {$dompet->nama_dompet} tidak cukup. Saldo saat ini {$rupiah($saldo)}, "
                . "tidak bisa mencatat pengeluaran {$rupiah($nominal)}.";
        }

        return null;
    }

    /**
     * Otomatis mencatat transaksi kas (misal dari Zakat / Infak Transfer /
     * persetujuan draft kas). $tipe menentukan pemasukan/pengeluaran.
     */
    public function autoEntry(string $tanggal, float $nominal, string $keterangan, string $sumber, int $userId, string $tipe = 'pemasukan', ?int $dompetId = null): KasTransaksi
    {
        $kolomTipe = Schema::hasColumn('kas_transaksi', 'tipe') ? 'tipe' : 'jenis_transaksi';

        // Get default dompet if not specified
        if ($dompetId === null) {
            $dompetId = \App\Models\KasDompet::where('is_active', true)
                ->where('tipe_akun', 'tunai')
                ->value('id');
        }

        return KasTransaksi::create([
            'tanggal' => $tanggal,
            'nominal' => $nominal,
            'keterangan' => $keterangan,
            $kolomTipe => $tipe,
            'kategori' => $tipe,
            'sumber' => $sumber,
            'created_by' => $userId,
            'dompet_id' => $dompetId ?? $this->defaultDompetId(),
        ]);
    }
    
}
