<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-KRB-12 (Revisi PRD v1.1 butir 17): Multi-Slot Sapi per Shohibul.
 *
 * Hasil integrasi selektif dari branch rekan (tabel `shohibul_sapi_slots` +
 * master `shohibul_qurban`) yang diadaptasi ke model data kita:
 * di sistem ini "Data Shohibul Qurban" (FR-KRB-04) = baris tabel `kurban`
 * (satu baris = satu pendaftaran). Karena itu tabel pivot ini cukup menyimpan
 * penempatan slot per EKOR SAPI (dikelompokkan lewat kolom `kelompok`) dan
 * menautkan ke pendaftaran lewat `kurban_id` — tanpa membuat master shohibul
 * kedua (mencegah dua sumber kebenaran / duplikasi data).
 *
 * Kapasitas slot TIDAK di-hardcode 7: nilainya diambil dari Settings
 * `kurban.alokasi.sapi` (FR-KRB-08: hak bagian per jenis hewan diatur admin
 * lewat halaman Pengaturan).
 *
 * Portabel: tanpa enum raw / ALTER ... MODIFY, semua operasi lewat Schema
 * (aman untuk sqlite :memory: di test) dan idempoten (guard hasTable).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kurban_sapi_slots')) {
            return;
        }

        Schema::create('kurban_sapi_slots', function (Blueprint $table) {
            $table->id();
            $table->string('kelompok', 50);                       // identitas ekor sapi, mis. 'SAPI-2026-01'
            $table->unsignedBigInteger('kurban_id')->nullable();  // pendaftaran shohibul (kurban.id)
            $table->string('nama_shohibul', 150);
            $table->integer('nomor_slot')->nullable();            // indeks slot awal (1..kuota)
            $table->integer('jumlah_slot')->default(1);           // jumlah slot yang ditempati
            $table->string('opsi_daging', 50)->default('sepertiga');
            $table->string('status', 50)->default('terisi');      // terisi|subsidi|dikonversi|dipindahkan
            $table->unsignedBigInteger('event_id')->nullable();   // musim/periode kurban (events.id)
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('kelompok');
            $table->index('kurban_id');
            $table->index('status');
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kurban_sapi_slots');
    }
};
