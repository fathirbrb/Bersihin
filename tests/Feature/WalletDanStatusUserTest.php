<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use App\Models\Payout;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\WalletTransaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletDanStatusUserTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $override = []): User
    {
        return User::create(array_merge([
            'nama'                => ucfirst($role) . ' Test',
            'email'               => $role . uniqid() . '@bersihin.id',
            'password'            => 'password',
            'no_hp'               => '081200000000',
            'role'                => $role,
            'status_verifikasi'   => 'terverifikasi',
            'status_akun'         => 'aktif',
            'terakhir_aktif_pada' => now(),
        ], $override));
    }

    public function test_wallet_petugas_bertambah_setelah_pesanan_selesai_dan_lunas_dengan_potongan_fee(): void
    {
        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan');
        $petugas = $this->buatUser('petugas');
        $paket = PaketLayanan::create([
            'nama_paket'          => 'Paket Uji',
            'deskripsi'           => 'Deskripsi uji',
            'harga'               => 200000,
            'estimasi_durasi_jam' => 2,
        ]);

        $pesanan = Pesanan::create([
            'pelanggan_id'     => $pelanggan->id,
            'petugas_id'       => $petugas->id,
            'paket_layanan_id' => $paket->id,
            'alamat'           => 'Jl. Uji No. 1',
            'tanggal'          => now()->toDateString(),
            'jam_mulai'        => '09:00',
            'durasi_jam'       => 2,
            'total_harga'      => 200000,
            'status'           => 'dikerjakan',
        ]);

        $pembayaran = Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'metode'     => 'transfer',
            'status'     => 'menunggu',
        ]);

        // Admin konfirmasi lunas dulu sebelum selesai
        $this->actingAs($admin)
            ->put(route('admin.pembayaran.status', $pembayaran->id), ['status' => 'lunas'])
            ->assertRedirect();

        $this->assertEquals(0, (float) $petugas->fresh()->saldo_wallet);

        // Petugas menandai selesai -> saldo bertambah 200.000 - 10% = 180.000
        $this->actingAs($petugas)
            ->post(route('petugas.pesanan.selesai', $pesanan->id))
            ->assertRedirect();

        $this->assertEquals(180000, (float) $petugas->fresh()->saldo_wallet);
        $this->assertDatabaseHas('wallet_transaksi', [
            'petugas_id'    => $petugas->id,
            'pesanan_id'    => $pesanan->id,
            'tipe'          => 'masuk',
            'jumlah_kotor'  => 200000,
            'fee_sistem'    => 20000,
            'jumlah_bersih' => 180000,
        ]);
    }

    public function test_petugas_tidak_bisa_payout_di_bawah_minimum_dan_bisa_payout_via_admin(): void
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas', ['saldo_wallet' => 450000]);

        // Di bawah 500k ditolak
        $this->actingAs($petugas)
            ->post(route('petugas.dompet.cairkan'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('payout', 0);

        // Naikkan saldo >= 500k -> bisa ajukan payout
        $petugas->update(['saldo_wallet' => 540000]);

        $this->actingAs($petugas)
            ->post(route('petugas.dompet.cairkan'))
            ->assertRedirect(route('petugas.dompet'))
            ->assertSessionHas('success');

        $payout = Payout::firstOrFail();
        $this->assertEquals('menunggu', $payout->status);
        $this->assertEquals(540000, (float) $payout->jumlah);

        // Admin cairkan payout -> saldo petugas jadi 0 dan tercatat transaksi payout
        $this->actingAs($admin)
            ->put(route('admin.pencairan.proses', $payout->id), ['status' => 'selesai'])
            ->assertRedirect();

        $this->assertEquals('selesai', $payout->fresh()->status);
        $this->assertEquals(0, (float) $petugas->fresh()->saldo_wallet);
        $this->assertDatabaseHas('wallet_transaksi', [
            'petugas_id'    => $petugas->id,
            'tipe'          => 'payout',
            'jumlah_bersih' => 540000,
        ]);
    }

    public function test_user_tidak_aktif_30_hari_otomatis_dinonaktifkan_dan_bisa_diaktifkan_admin(): void
    {
        $admin = $this->buatUser('admin');
        $pelanggan = $this->buatUser('pelanggan', [
            'terakhir_aktif_pada' => now()->subDays(31),
        ]);

        // Coba login -> otomatis dinonaktifkan dan ditolak
        $this->post(route('login.post'), [
            'email'    => $pelanggan->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertEquals('nonaktif', $pelanggan->fresh()->status_akun);

        // Admin mengaktifkan kembali -> bisa login lagi
        $this->actingAs($admin)
            ->put(route('admin.pengguna.status', $pelanggan->id), ['status_akun' => 'aktif'])
            ->assertRedirect();

        $this->assertEquals('aktif', $pelanggan->fresh()->status_akun);

        auth()->logout();
        $this->post(route('login.post'), [
            'email'    => $pelanggan->email,
            'password' => 'password',
        ])->assertRedirect(route('pelanggan.beranda'));

        $this->assertAuthenticatedAs($pelanggan);
    }

    public function test_command_menonaktifkan_user_tidak_aktif_30_hari(): void
    {
        $lama = $this->buatUser('pelanggan', ['terakhir_aktif_pada' => now()->subDays(30)]);
        $baru = $this->buatUser('pelanggan', ['terakhir_aktif_pada' => now()->subDays(5)]);

        $this->artisan('users:nonaktifkan-tidak-aktif')->assertSuccessful();

        $this->assertEquals('nonaktif', $lama->fresh()->status_akun);
        $this->assertEquals('aktif', $baru->fresh()->status_akun);
    }

    private function buatPesanan(User $petugas, string $metode, string $status, string $statusBayar): Pesanan
    {
        $paket = PaketLayanan::firstOrCreate(
            ['nama_paket' => 'Paket Uji'],
            ['deskripsi' => 'Deskripsi uji', 'harga' => 200000, 'estimasi_durasi_jam' => 2]
        );

        $pesanan = Pesanan::create([
            'pelanggan_id'     => $this->buatUser('pelanggan')->id,
            'petugas_id'       => $petugas->id,
            'paket_layanan_id' => $paket->id,
            'alamat'           => 'Jl. Uji No. 1',
            'tanggal'          => now()->toDateString(),
            'jam_mulai'        => '09:00',
            'durasi_jam'       => 2,
            'total_harga'      => 200000,
            'status'           => $status,
        ]);

        Pembayaran::create(['pesanan_id' => $pesanan->id, 'metode' => $metode, 'status' => $statusBayar]);

        return $pesanan;
    }

    public function test_pesanan_tunai_hanya_memotong_fee_dari_saldo(): void
    {
        $petugas = $this->buatUser('petugas');
        $pesanan = $this->buatPesanan($petugas, 'tunai', 'dikerjakan', 'lunas');

        $this->actingAs($petugas)->post(route('petugas.pesanan.selesai', $pesanan->id));

        $this->assertEquals(-20000, (float) $petugas->fresh()->saldo_wallet);
        $this->assertDatabaseHas('wallet_transaksi', [
            'pesanan_id'    => $pesanan->id,
            'tipe'          => 'potongan',
            'jumlah_bersih' => 20000,
        ]);
    }

    public function test_pembayaran_yang_sudah_diputuskan_tidak_bisa_diubah(): void
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas');
        $pesanan = $this->buatPesanan($petugas, 'transfer', 'selesai', 'menunggu');

        $this->actingAs($admin)->put(route('admin.pembayaran.status', $pesanan->pembayaran->id), ['status' => 'lunas']);
        $this->actingAs($admin)->put(route('admin.pembayaran.status', $pesanan->pembayaran->id), ['status' => 'ditolak'])
            ->assertSessionHas('error');

        $this->assertEquals('lunas', $pesanan->pembayaran->fresh()->status);
        $this->assertEquals(180000, (float) $petugas->fresh()->saldo_wallet);
    }

    public function test_admin_tidak_pernah_otomatis_nonaktif(): void
    {
        $admin = $this->buatUser('admin', ['terakhir_aktif_pada' => now()->subDays(60)]);

        $this->artisan('users:nonaktifkan-tidak-aktif')->assertSuccessful();
        $this->assertEquals('aktif', $admin->fresh()->status_akun);

        $this->post(route('login.post'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.beranda'));
    }

    public function test_petugas_dinonaktifkan_melepas_pesanan_belum_dimulai(): void
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas');
        $diterima = $this->buatPesanan($petugas, 'transfer', 'diterima', 'menunggu');
        $jalan = $this->buatPesanan($petugas, 'transfer', 'dikerjakan', 'menunggu');

        $this->actingAs($admin)
            ->put(route('admin.pengguna.status', $petugas->id), ['status_akun' => 'nonaktif'])
            ->assertSessionHas('success', "Akun {$petugas->nama} dinonaktifkan. 1 pesanan dikembalikan ke antrean.");

        $this->assertEquals(['menunggu', null], [$diterima->fresh()->status, $diterima->fresh()->petugas_id]);
        $this->assertEquals('dikerjakan', $jalan->fresh()->status);
    }
}
