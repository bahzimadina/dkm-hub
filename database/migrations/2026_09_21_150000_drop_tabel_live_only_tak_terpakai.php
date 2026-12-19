<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bersih-bersih tabel "hantu" DB live (sisa merge cabang rekan) — 2026-09-21.
 *
 * Delapan tabel ini HANYA ada di DB live, tidak punya file migrasi, dan tidak
 * dipakai kode mana pun (hasil `grep` nama tabel di app/, routes/, resources/,
 * tests/, database/seeders = nol pemakaian nyata):
 *
 *   audit_trail            → audit yang dipakai sekarang: `kas_audit_log`
 *   data_mustahik          → master penerima sekarang: `mustahik`
 *   jadwal_reminder        → (tunggal) yang dipakai: `jadwal_reminders`
 *   jenis_hewan_kurban     → hanya disebut seeder mati KurbanTestingSeeder
 *   kuitansi_digital       → kuitansi sekarang dibuat KuitansiZakatPdfService
 *   permintaan_bagian_daging → hanya disebut model mati ShohibulQurban
 *   shohibul_qurban        → hanya model mati (relasi ke kelas yang tidak ada);
 *                            slot kurban sekarang di `kurban_sapi_slots`
 *   reminder_settings      → 7 baris toggle lama, tidak ada pembaca di kode
 *
 * Tujuan: skema repo = skema DB live (clone tidak lagi punya tabel hantu) dan
 * `php artisan migrate:status` bersih.
 *
 * PENGAMAN: tabel hanya dibuang kalau ADA dan KOSONG. Kalau masih ada isinya,
 * migrasi melewatinya sambil menulis peringatan — data tidak pernah hilang diam-diam.
 */
return new class extends Migration
{
    private const TABEL = [
        // Anak dulu, induk belakangan (permintaan_bagian_daging → shohibul_qurban → jenis_hewan_kurban)
        'permintaan_bagian_daging',
        'shohibul_qurban',
        'kuitansi_digital',
        'jenis_hewan_kurban',
        'audit_trail',
        'data_mustahik',
        'jadwal_reminder',
        'reminder_settings',
    ];

    public function up(): void
    {
        // Matikan pemeriksaan FK selama pembuangan supaya urutan induk/anak tidak
        // mengganggu (MySQL menolak drop tabel induk yang masih direferensikan).
        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABEL as $tabel) {
                if (! Schema::hasTable($tabel)) {
                    continue;
                }

                if (DB::table($tabel)->count() > 0) {
                    echo "  ! {$tabel} DILEWATI — masih ada data (hapus manual bila memang tidak dipakai)\n";
                    continue;
                }

                Schema::drop($tabel);
                echo "  - {$tabel} dibuang\n";
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Rekonstruksi struktur asli (hasil baca information_schema DB live
     * 2026-09-21) supaya `migrate:rollback` tetap aman.
     */
    public function down(): void
    {
        if (! Schema::hasTable('audit_trail')) {
            Schema::create('audit_trail', function (Blueprint $table) {
                $table->id();
                $table->string('entitas', 100);
                $table->unsignedBigInteger('entitas_id');
                $table->string('aksi', 100);
                $table->unsignedBigInteger('pelaku_id');
                $table->timestamp('waktu')->useCurrent();
                $table->longText('detail_perubahan')->nullable();
                if (Schema::hasTable('users')) {
                    $table->foreign('pelaku_id')->references('id')->on('users');
                }
            });
        }

        if (! Schema::hasTable('data_mustahik')) {
            Schema::create('data_mustahik', function (Blueprint $table) {
                $table->id();
                $table->string('nama_penerima', 150);
                $table->string('alamat_identitas', 255);
                $table->string('kode_barcode_qr', 100);
                $table->enum('status_penerimaan', ['belum_terdistribusi', 'diterima']);
                $table->decimal('berat_diterima_gram', 10, 2)->nullable();
                $table->timestamp('waktu_distribusi')->nullable();
            });
        }

        if (! Schema::hasTable('jadwal_reminder')) {
            Schema::create('jadwal_reminder', function (Blueprint $table) {
                $table->id();
                $table->enum('jenis_pengingat', [
                    'jumatan_h1', 'jumatan_pagi', 'idul_fitri', 'idul_adha',
                    '1_muharram', 'ramadhan_awal', 'ramadhan_akhir',
                ]);
                $table->dateTime('waktu_kirim');
                $table->boolean('status_aktif')->default(true);
                $table->text('isi_pesan');
            });
        }

        if (! Schema::hasTable('jenis_hewan_kurban')) {
            Schema::create('jenis_hewan_kurban', function (Blueprint $table) {
                $table->id();
                $table->enum('nama_jenis', ['kambing_domba', 'sapi', 'unta']);
                $table->decimal('harga', 15, 2);
                $table->integer('kapasitas_alokasi_orang');
            });
        }

        if (! Schema::hasTable('kuitansi_digital')) {
            Schema::create('kuitansi_digital', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_kuitansi', 100);
                $table->unsignedBigInteger('transaksi_transfer_id');
                $table->decimal('nominal', 15, 2);
                $table->string('jenis_pembayaran', 50);
                $table->dateTime('tanggal_terbit');
                $table->string('file_pdf_url', 255);
                if (Schema::hasTable('transaksi_transfer')) {
                    $table->foreign('transaksi_transfer_id')->references('id')->on('transaksi_transfer');
                }
            });
        }

        if (! Schema::hasTable('shohibul_qurban')) {
            Schema::create('shohibul_qurban', function (Blueprint $table) {
                $table->id();
                $table->string('nama_pequrban', 150);
                $table->unsignedBigInteger('jenis_hewan_id');
                $table->enum('status_pembayaran', ['cash', 'transfer']);
                $table->unsignedBigInteger('transaksi_transfer_id')->nullable();
                $table->string('nomor_kelompok', 50);
                $table->string('opsi_bagian_daging', 100)->nullable();
                if (Schema::hasTable('jenis_hewan_kurban')) {
                    $table->foreign('jenis_hewan_id')->references('id')->on('jenis_hewan_kurban');
                }
                if (Schema::hasTable('transaksi_transfer')) {
                    $table->foreign('transaksi_transfer_id')->references('id')->on('transaksi_transfer');
                }
            });
        }

        if (! Schema::hasTable('permintaan_bagian_daging')) {
            Schema::create('permintaan_bagian_daging', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shohibul_qurban_id');
                $table->integer('jumlah_bagian');
                if (Schema::hasTable('shohibul_qurban')) {
                    $table->foreign('shohibul_qurban_id')->references('id')->on('shohibul_qurban');
                }
            });
        }

        if (! Schema::hasTable('reminder_settings')) {
            Schema::create('reminder_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 255)->unique();
                $table->boolean('value')->default(true);
                $table->timestamps();
            });
        }
    }
};
