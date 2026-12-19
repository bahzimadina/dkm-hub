<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasTransaksi extends Model
{
    protected $table = 'kas_transaksi';

    public $timestamps = false;

    /**
     * Kolom yang dapat diisi secara massal
     */
    protected $fillable = [
        'tanggal',
        'nominal',
        'keterangan',
        'tipe',
        'kategori',
        'lampiran_nota_url',
        'sumber',
        'sumber_ref',
        'penanda',
        'status_audit',
        'created_by',
        'dompet_id',
        'akun_id',
        'event_id',
    ];

    /**
     * Daftar tahun yang ada datanya (untuk filter laporan tahunan).
     *
     * Sengaja dihitung di PHP, bukan `YEAR(tanggal)` SQL, supaya tetap jalan
     * di SQLite (lingkungan tes) maupun MySQL (produksi).
     */
    public static function daftarTahun(): \Illuminate\Support\Collection
    {
        return static::orderByDesc('tanggal')
            ->pluck('tanggal')
            ->map(fn ($tanggal) => (int) substr((string) $tanggal, 0, 4))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Apakah transaksi ini milik dompet TUNAI? (gerbang tulis marbot —
     * marbot hanya boleh ubah/hapus transaksi dompet tunai).
     */
    public function isTunai(): bool
    {
        return (int) $this->dompet_id === (int) KasDompet::dompetTunai()->id;
    }

    /**
     * Relasi ke dompet/rekening
     */
    public function dompet()
    {
        return $this->belongsTo(KasDompet::class, 'dompet_id');
    }

    /**
     * Scope: hanya transaksi milik dompet AKTIF (is_active=true).
     *
     * Dompet nonaktif adalah keranjang internal migrasi (transaksi tanpa
     * referensi rekening resmi) yang sengaja dikecualikan dari total yang
     * ditampilkan ke publik -- sinkron dengan
     * PublicMasjidService::financeReport (baris ~596-598) supaya Total Saldo
     * di landing page dan di halaman /kas selalu sama persis (ditemukan QA
     * 2026-10-23: /kas ikut menjumlahkan dompet migrasi nonaktif sehingga
     * selisih Rp 1.164.000 dari landing page).
     */
    public function scopeDompetAktif($query)
    {
        return $query->whereIn('dompet_id', KasDompet::where('is_active', true)->pluck('id'));
    }

    /**
     * Relasi ke Master Akun (COA)
     */
    public function akun()
    {
        return $this->belongsTo(KasAkun::class, 'akun_id');
    }

    /**
     * Relasi utama ke model User (Pencatat Transaksi)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi alternatif ke model User
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke log audit transaksi ini
     */
    public function auditLogs()
    {
        return $this->hasMany(KasAuditLog::class, 'kas_transaksi_id')->orderBy('created_at', 'asc');
    }
}