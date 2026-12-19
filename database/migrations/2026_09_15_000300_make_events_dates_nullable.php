<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B15 (2026-09-15): `events.tanggal_mulai` & `events.tanggal_selesai` dibuat
 * NULLABLE agar sejalan dengan validasi `EventController` (keduanya
 * `nullable`) — sebelumnya membuat agenda tanpa mengisi tanggal menghasilkan
 * SQL error 500 (NOT NULL constraint).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'tanggal_mulai')) {
                $table->dateTime('tanggal_mulai')->nullable()->change();
            }

            if (Schema::hasColumn('events', 'tanggal_selesai')) {
                $table->dateTime('tanggal_selesai')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            $table->dateTime('tanggal_mulai')->nullable(false)->change();
            $table->dateTime('tanggal_selesai')->nullable(false)->change();
        });
    }
};
