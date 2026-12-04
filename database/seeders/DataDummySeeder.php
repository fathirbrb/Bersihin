<?php

namespace Database\Seeders;

use App\Models\PaketLayanan;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DataDummySeeder extends Seeder
{
    public function run(WalletService $wallet): void
    {
        // Lewati bila pesanan sudah ada
        if (Pesanan::exists()) {
            return;
        }

        $budi = User::where('email', 'pelanggan@bersihin.id')->firstOrFail();
        $siti = User::where('email', 'petugas@bersihin.id')->firstOrFail();
        $nadia = $this->akun('Nadia Putri', 'nadia@bersihin.id', '081272650894', 'pelanggan');
        $rina = $this->akun('Rina Wulandari', 'rina@bersihin.id', '089631842057', 'pelanggan');
        $this->akun('Andi Saputra', 'andi@bersihin.id', '082377108563', 'petugas', 'menunggu');
        $dewi = $this->akun('Dewi Lestari', 'dewi@bersihin.id', '081369274015', 'petugas');
        $yoga = $this->akun('Yoga Pratama', 'yoga@bersihin.id', '085758309642', 'pelanggan');
        $maya = $this->akun('Maya Anggraini', 'maya@bersihin.id', '089507316284', 'pelanggan');

        $rajabasa = 'Jl. ZA Pagar Alam No. 48, Rajabasa, Bandar Lampung';
        $kedaton = 'Jl. Teuku Umar No. 127, Kedaton, Bandar Lampung';
        $wayHalim = 'Jl. Sultan Agung No. 36, Way Halim, Bandar Lampung';
        $sukarame = 'Jl. Pangeran Antasari No. 82, Sukarame, Bandar Lampung';
        $tanjungKarang = 'Jl. Kartini No. 15, Tanjung Karang Pusat, Bandar Lampung';

        // Selisih hari dihitung dari hari ini
        $daftar = [
            [$budi, $siti, 'Cuci Sofa dan Kasur', -13, '10:00', 'selesai', $rajabasa, null, ['transfer', 'lunas'], [4, 'Sofa bersih, cuma agak lama keringnya.']],
            [$nadia, $siti, 'Pembersihan Rutin', -10, '09:00', 'selesai', $kedaton, null, ['tunai', 'lunas'], [5, 'Datang tepat waktu, lantai sampai kinclong.']],
            [$nadia, null, 'Pembersihan Pascarenovasi', -5, '09:00', 'dibatalkan', $kedaton, null, null, null],
            [$budi, $siti, 'Deep Cleaning', -3, '08:00', 'selesai', $rajabasa, null, ['transfer', 'lunas'], null],
            [$nadia, $siti, 'Pembersihan Rutin', 0, '08:00', 'dikerjakan', $kedaton, null, ['tunai', 'menunggu'], null],
            [$budi, $siti, 'Pembersihan Rutin', 0, '13:00', 'diterima', $rajabasa, 'Pagar hijau, ada kucing di rumah', null, null],
            [$nadia, null, 'Deep Cleaning', 3, '08:00', 'menunggu', $kedaton, null, ['transfer', 'menunggu'], null],
            [$budi, null, 'Cuci Sofa dan Kasur', 4, '09:00', 'menunggu', $rajabasa, 'Sofa tiga dudukan', null, null],
            [$rina, null, 'Pembersihan Rutin', 6, '10:00', 'menunggu', $wayHalim, null, ['transfer', 'ditolak'], null],
            [$yoga, $dewi, 'Deep Cleaning', -8, '08:00', 'selesai', $sukarame, null, ['transfer', 'lunas'], [5, 'Dapur sama kamar mandi bersih banget, keraknya hilang.']],
            [$maya, $dewi, 'Pembersihan Rutin', -6, '10:00', 'selesai', $tanjungKarang, null, ['tunai', 'lunas'], [4, 'Rapi dan ramah. Telat 10 menit tapi ngabarin dulu.']],
            [$yoga, $dewi, 'Pembersihan Rutin', -2, '13:00', 'selesai', $sukarame, null, ['transfer', 'lunas'], [5, 'Langganan tiap minggu, hasilnya selalu sama rapinya.']],
            [$maya, $dewi, 'Pembersihan Pascarenovasi', 1, '08:00', 'diterima', $tanjungKarang, 'Debu semen di lantai dua', null, null],
        ];

        foreach ($daftar as $i => [$pelanggan, $petugas, $namaPaket, $hari, $jam, $status, $alamat, $catatan, $bayar, $ulasan]) {
            $paket = PaketLayanan::where('nama_paket', $namaPaket)->firstOrFail();
            // Urutan "terbaru" mengikuti urutan daftar
            $dibuat = now()->subHours(count($daftar) - $i);

            $pesanan = Pesanan::forceCreate([
                'pelanggan_id'     => $pelanggan->id,
                'petugas_id'       => $petugas?->id,
                'paket_layanan_id' => $paket->id,
                'alamat'           => $alamat,
                'tanggal'          => today()->addDays($hari)->toDateString(),
                'jam_mulai'        => $jam,
                'durasi_jam'       => $paket->estimasi_durasi_jam,
                'catatan'          => $catatan,
                'total_harga'      => $paket->harga,
                'status'           => $status,
                'created_at'       => $dibuat,
                'updated_at'       => $dibuat,
            ]);

            if ($bayar) {
                [$metode, $statusBayar] = $bayar;
                $pesanan->pembayaran()->create([
                    'metode'      => $metode,
                    'bukti_bayar' => $metode === 'transfer' ? $this->bukti($pesanan->id) : null,
                    'status'      => $statusBayar,
                ]);
            }

            if ($ulasan) {
                $pesanan->ulasan()->create(['rating' => $ulasan[0], 'komentar' => $ulasan[1]]);
            }

            // Selesai dan lunas masuk wallet
            $wallet->kreditPesananSelesai($pesanan);
        }
    }

    private function akun(string $nama, string $email, string $noHp, string $peran, string $verifikasi = 'terverifikasi'): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'nama'              => $nama,
                'password'          => Hash::make('password'),
                'no_hp'             => $noHp,
                'role'              => $peran,
                'status_verifikasi' => $verifikasi,
            ]
        );
    }

    // Satu berkas per pembayaran
    private function bukti(int $pesananId): string
    {
        $jalur = "bukti_pembayaran/transfer-{$pesananId}.png";
        $disk = Storage::disk(config('bersihin.storage.bukti_disk'));
        if (!$disk->put($jalur, file_get_contents(__DIR__ . '/berkas/bukti-transfer.png'))) {
            throw new RuntimeException('Gagal menyimpan bukti transfer demo.');
        }

        return $jalur;
    }
}
