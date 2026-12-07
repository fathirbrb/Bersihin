<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('diskon', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->integer('persen');
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir');
            $table->boolean('aktif')->default(true);
            $table->foreignId('paket_layanan_id')->nullable()->constrained('paket_layanan')->nullOnDelete();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE diskon ADD CONSTRAINT diskon_persen_check CHECK (persen >= 0 AND persen <= 100)");
        DB::statement("ALTER TABLE diskon ADD CONSTRAINT diskon_tanggal_check CHECK (tanggal_berakhir >= tanggal_mulai)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diskon');
    }
};
