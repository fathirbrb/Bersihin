<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('saldo_wallet', 12, 2)->default(0)->after('status_verifikasi');
            $table->string('status_akun', 20)->default('aktif')->after('saldo_wallet');
            $table->timestamp('terakhir_aktif_pada')->nullable()->after('status_akun');
            $table->index('status_akun');
        });

        Schema::create('wallet_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $table->string('tipe', 20);
            $table->decimal('jumlah_kotor', 12, 2);
            $table->decimal('fee_sistem', 12, 2)->default(0);
            $table->decimal('jumlah_bersih', 12, 2);
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index('petugas_id');
            $table->unique('pesanan_id');
        });

        Schema::create('payout', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('jumlah', 12, 2);
            $table->string('status', 20)->default('menunggu');
            $table->string('catatan_admin')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->index(['petugas_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout');
        Schema::dropIfExists('wallet_transaksi');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['status_akun']);
            $table->dropColumn(['saldo_wallet', 'status_akun', 'terakhir_aktif_pada']);
        });
    }
};
