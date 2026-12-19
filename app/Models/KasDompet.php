<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasDompet extends Model
{
    protected $table = 'kas_dompet';

    protected $fillable = [
        'nama_dompet',
        'tipe_akun',
        'nomor_rekening',
        'atas_nama',
        'keterangan',
        'is_active',
    ];

    /**
     * Relasi ke transaksi kas
     */
    public function transaksi()
    {
        return $this->hasMany(KasTransaksi::class, 'dompet_id');
    }

    /**
     * Hitung total saldo dompet (pemasukan - pengeluaran)
     */
    public function getSaldoAttribute()
    {
        $pemasukan = $this->transaksi()->where('tipe', 'pemasukan')->sum('nominal');
        $pengeluaran = $this->transaksi()->where('tipe', 'pengeluaran')->sum('nominal');

        return $pemasukan - $pengeluaran;
    }

    /**
     * Dompet TUNAI yang dipakai marbot (kas tunai / infak Jumatan).
     * Sumber tunggal: dipakai panel kas admin, halaman /ui/kas-tunai, dan
     * endpoint chat marbot (FR-WA-05) supaya marbot tidak pernah menyentuh
     * dompet bank/rekening.
     */
    public static function dompetTunai(): self
    {
        // Deterministik: utamakan dompet bertipe 'tunai' dengan id terkecil,
        // baru jatuh ke pencocokan nama. Sebelumnya $q->first() tanpa urutan
        // bisa memilih dompet lain yang namanya mengandung "Tunai"/"Infak"
        // (mis. "Dompet Kurban (Tunai)") sehingga kas marbot salah dompet.
        $dompet = self::where('tipe_akun', 'tunai')->orderBy('id')->first()
            ?? self::where('nama_dompet', 'like', '%tunai%')->orderBy('id')->first()
            ?? self::where('nama_dompet', 'like', '%infak%')->orderBy('id')->first();

        if (! $dompet) {
            $dompet = self::firstOrCreate(
                ['nama_dompet' => 'Kas Tunai Infak Jumatan'],
                ['tipe_akun' => 'tunai', 'is_active' => true, 'keterangan' => 'Dompet tunai infak jumatan untuk marbot']
            );
        }

        return $dompet;
    }

    /**
     * Relasi ke transaksi kas
     */
    public function kasTransaksis()
    {
        return $this->hasMany(KasTransaksi::class, 'dompet_id');
    }

    /**
     * Get formatted rekening untuk display
     */
    public function getFormattedRekeningAttribute(): ?string
    {
        if (! $this->nomor_rekening) {
            return null;
        }

        $bank = strtoupper($this->nama_dompet);
        return "{$bank} - {$this->nomor_rekening}" .
               ($this->atas_nama ? " (a.n. {$this->atas_nama})" : '');
    }
}
