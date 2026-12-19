<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiTransfer extends Model
{
    // Nama tabel di database db-dkm
    protected $table = 'transaksi_transfer';

    // Matikan timestamps otomatis karena tabel menggunakan created_at kustom
    public $timestamps = false;

    // Kolom yang diizinkan untuk diisi
    protected $fillable = [
        'jenis_pembayaran',
        'jenis_detail',
        'nominal',
        'kode_unik',
        'rekening_tujuan',
        'waktu_transaksi',
        'nomor_referensi',
        'kontak_pengaju',
        'nama_pengaju',
        'metode_pembayaran',
        'event_id',
        'bukti_transfer_url',
        'bukti_hash',
        'sumber_pengajuan',
        'status_verifikasi',
        'catatan_verifikasi',
        'overridden_by',
        'overridden_at',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function userOverridden()
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function zakat()
    {
        return $this->hasOne(Zakat::class, 'transaksi_transfer_id');
    }

    /**
     * Accessor: Nominal yang harus ditransfer = nominal PENGISIAN (pas).
     */
    public function getNominalFinalAttribute(): int
    {
        return (int) $this->nominal;
    }
}