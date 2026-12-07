<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesanan_yang_sudah_diulas_dialihkan_ke_daftar_ulasan(): void
    {
        $pelanggan = User::factory()->create();
        $paket = PaketLayanan::create([
            'nama_paket' => 'Paket Rumah Bersih',
            'deskripsi' => 'Membersihkan seluruh rumah',
            'harga' => 150000,
            'estimasi_durasi_jam' => 3,
        ]);
        $pesanan = Pesanan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_layanan_id' => $paket->id,
            'alamat' => 'Jl. Merdeka No. 45',
            'tanggal' => now()->subDay()->format('Y-m-d'),
            'jam_mulai' => '09:00',
            'durasi_jam' => 3,
            'total_harga' => 150000,
            'status' => 'selesai',
        ]);
        Ulasan::create([
            'pesanan_id' => $pesanan->id,
            'rating' => 5,
            'komentar' => 'Bersih dan rapi.',
        ]);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.ulasan.create', $pesanan->id))
            ->assertRedirect(route('pelanggan.ulasan.index'))
            ->assertSessionHas('error');
    }
}
