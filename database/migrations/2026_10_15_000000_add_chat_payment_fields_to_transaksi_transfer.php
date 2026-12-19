<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dukungan pengajuan pembayaran langsung dari WhatsApp (bot), tanpa harus
 * lewat form website lebih dulu -- lihat McpKurbanApiController/MasjidApiController
 * untuk alur barunya. Kolom di bawah TIDAK ADA sebelumnya karena
 * transaksi_transfer selama ini hanya dibuat dari sesi web yang sudah tahu
 * identitas pengaju lewat auth()/form, bukan dari chat anonim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_transfer', function (Blueprint $table) {
            $table->string('kontak_pengaju', 20)->nullable()->after('nomor_referensi')
                ->comment('Nomor WhatsApp jemaah yang mengajukan via bot (format 62...). Null kalau diajukan lewat web.');
            $table->string('nama_pengaju', 150)->nullable()->after('kontak_pengaju')
                ->comment('Nama jemaah seperti yang disebut saat mengajukan via bot.');
            $table->string('metode_pembayaran', 20)->default('transfer')->after('nama_pengaju')
                ->comment('transfer atau qris.');
            $table->foreignId('event_id')->nullable()->after('metode_pembayaran')
                ->constrained('events')->nullOnDelete()
                ->comment('Diisi kalau donasi ditujukan untuk event/kegiatan tertentu (donasi_event).');
            $table->string('bukti_hash', 64)->nullable()->after('bukti_transfer_url')
                ->comment('SHA-256 foto bukti transfer, untuk deteksi foto yang dipakai ulang/duplikat.');
            $table->string('sumber_pengajuan', 20)->default('web')->after('bukti_hash')
                ->comment('web atau whatsapp_bot -- asal pengajuan ini dibuat.');

            $table->index('bukti_hash');
            $table->index('nomor_referensi');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_transfer', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropIndex(['bukti_hash']);
            $table->dropIndex(['nomor_referensi']);
            $table->dropColumn([
                'kontak_pengaju',
                'nama_pengaju',
                'metode_pembayaran',
                'event_id',
                'bukti_hash',
                'sumber_pengajuan',
            ]);
        });
    }
};
