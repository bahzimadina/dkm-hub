<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kategori_mustahik')) {
            return;
        }

        Schema::create('kategori_mustahik', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        $defaults = [
            ['nama' => 'Fakir', 'deskripsi' => 'Kategori fakir', 'status' => 'aktif'],
            ['nama' => 'Miskin', 'deskripsi' => 'Kategori miskin', 'status' => 'aktif'],
            ['nama' => 'Organisasi', 'deskripsi' => 'Kategori organisasi', 'status' => 'aktif'],
        ];

        foreach ($defaults as $default) {
            DB::table('kategori_mustahik')->updateOrInsert(
                ['nama' => $default['nama']],
                [
                    'deskripsi' => $default['deskripsi'],
                    'status' => $default['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_mustahik');
    }
};
