<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreignId('diskon_id')->nullable()->after('paket_layanan_id')->constrained('diskon')->nullOnDelete();
            $table->decimal('harga_awal', 12, 2)->nullable()->after('diskon_id');
            $table->decimal('potongan', 12, 2)->default(0)->after('harga_awal');
            $table->decimal('harga_akhir', 12, 2)->nullable()->after('potongan');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['diskon_id']);
            $table->dropColumn(['diskon_id', 'harga_awal', 'potongan', 'harga_akhir']);
        });
    }
};