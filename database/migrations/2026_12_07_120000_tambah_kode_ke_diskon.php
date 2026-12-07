<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diskon', function (Blueprint $table) {
            $table->string('kode', 30)->nullable()->unique()->after('id');
        });

        // Diskon lama diberi kode sementara
        DB::statement("UPDATE diskon SET kode = 'PROMO' || id WHERE kode IS NULL");

        Schema::table('diskon', function (Blueprint $table) {
            $table->string('kode', 30)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('diskon', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
    }
};
