<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token keamanan (KAS_ADMIN_KEY, WA_BRIDGE_SECRET) dikelola dari halaman
 * admin (generate/regenerate), bukan nilai statis di `.env`. Hanya HASH
 * yang disimpan (SHA-256) — nilai asli cuma ditampilkan SEKALI saat
 * di-generate, persis seperti token GitHub/Stripe.
 *
 * `.env` tetap dibaca sebagai FALLBACK sementara masa transisi (lihat
 * SecurityTokenService) — kalau belum ada baris aktif di tabel ini untuk
 * suatu nama, sistem jatuh balik ke config('services.*') lama supaya
 * tidak ada downtime saat migrasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50); // 'kas_admin_key' | 'wa_bridge_secret'
            $table->string('token_hash', 64); // SHA-256 hex
            $table->string('token_preview', 12)->nullable(); // 4 karakter akhir, buat tampilan "••••••1a2b"
            // Disimpan TERENKRIPSI (APP_KEY, Laravel Crypt) -- BUKAN plaintext --
            // hanya dipakai utk panggilan IN-PROCESS (DkmHub::kirim menyuntik
            // X-Admin-Key ke dirinya sendiri). Endpoint HTTP publik manapun
            // TETAP memverifikasi lewat token_hash (hash_equals), kolom ini
            // tidak pernah dipakai buat verifikasi dari luar.
            $table->text('token_plain_enkripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamp('dicabut_at')->nullable();
            $table->timestamps();

            $table->index(['nama', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_tokens');
    }
};
