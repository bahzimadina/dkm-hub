<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('kurban_kupon')) {
            Schema::create('kurban_kupon', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kurban_id')->nullable()->index();
                $table->unsignedBigInteger('mustahik_id')->index();
                $table->string('code', 60)->unique();
                $table->dateTime('expired_at')->index();
                $table->enum('status', ['aktif', 'hangus', 'digunakan'])->default('aktif')->index();
                $table->dateTime('sent_at')->nullable();
                $table->timestamps();

                $table->index(['mustahik_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kurban_kupon');
    }
};
