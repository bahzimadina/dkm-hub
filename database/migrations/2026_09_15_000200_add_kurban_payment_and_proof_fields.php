<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyelarasan view owner (2026-09-15) — alur bukti transfer kurban.
 *
 * View `public/kurban/create.blade.php` + `public/kurban/transfer-info.blade.php`
 * memakai field: payment_method, account_number, account_name, organ_detail,
 * proof_image, plus atribut `whatsapp` dan `meat_share_option`.
 *
 * Dua atribut terakhir SENGAJA tidak dibuat sebagai kolom kembar — dipetakan di
 * model Kurban lewat accessor ke kolom yang sudah ada (`nomor_whatsapp`,
 * `opsi_daging`) supaya tetap satu sumber kebenaran.
 *
 * Semua kolom bertipe string (BUKAN enum) + guard hasColumn → idempoten dan
 * portabel (sqlite :memory: untuk test, MySQL untuk server live).
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            // cash|transfer — metode pembayaran pendaftaran
            'payment_method' => function (Blueprint $table) {
                $table->string('payment_method', 20)->default('cash');
            },
            // rekening TUJUAN transfer (selalu dari config/masjid.php)
            'account_number' => function (Blueprint $table) {
                $table->string('account_number', 50)->nullable();
            },
            'account_name' => function (Blueprint $table) {
                $table->string('account_name', 150)->nullable();
            },
            // detail organ kalau opsi_daging = 'paha'
            'organ_detail' => function (Blueprint $table) {
                $table->string('organ_detail', 255)->nullable();
            },
            // path bukti transfer di disk `public` (mis. bukti_kurban/xxx.jpg)
            'proof_image' => function (Blueprint $table) {
                $table->string('proof_image', 255)->nullable();
            },
        ];

        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn('kurban', $name)) {
                continue;
            }

            Schema::table('kurban', $definition);
        }
    }

    public function down(): void
    {
        foreach (['proof_image', 'organ_detail', 'account_name', 'account_number', 'payment_method'] as $name) {
            if (Schema::hasColumn('kurban', $name)) {
                Schema::table('kurban', function (Blueprint $table) use ($name) {
                    $table->dropColumn($name);
                });
            }
        }
    }
};
