<?php

namespace Database\Seeders;

use App\Models\PaketLayanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin default
        User::updateOrCreate(
            ['email' => 'admin@bersihin.id'],
            [
                'nama'              => 'Admin Bersihin',
                'password'          => Hash::make('password'),
                'no_hp'               => '081379204815',
                'role'                => 'admin',
                'status_verifikasi'   => 'terverifikasi',
                'status_akun'         => 'aktif',
                'terakhir_aktif_pada' => now(),
            ]
        );

        // Demo pelanggan
        User::updateOrCreate(
            ['email' => 'pelanggan@bersihin.id'],
            [
                'nama'                => 'Budi Santoso',
                'password'            => Hash::make('password'),
                'no_hp'               => '082176539240',
                'role'                => 'pelanggan',
                'status_verifikasi'   => 'terverifikasi',
                'status_akun'         => 'aktif',
                'terakhir_aktif_pada' => now(),
            ]
        );

        // Demo petugas terverifikasi
        User::updateOrCreate(
            ['email' => 'petugas@bersihin.id'],
            [
                'nama'                => 'Siti Rahmawati',
                'password'            => Hash::make('password'),
                'no_hp'               => '085269417302',
                'role'                => 'petugas',
                'status_verifikasi'   => 'terverifikasi',
                'status_akun'         => 'aktif',
                'terakhir_aktif_pada' => now(),
            ]
        );

        // Paket layanan awal
        $pakets = [
            [
                'nama_paket'          => 'Pembersihan Rutin',
                'deskripsi'           => 'Layanan kebersihan harian atau mingguan untuk menjaga rumah tetap bersih. Meliputi menyapu, mengepel, membersihkan debu, dan merapikan ruangan.',
                'harga'               => 150000.00,
                'estimasi_durasi_jam' => 2,
            ],
            [
                'nama_paket'          => 'Deep Cleaning',
                'deskripsi'           => 'Pembersihan menyeluruh dan mendalam untuk seluruh area rumah. Termasuk pembersihan sudut tersembunyi, kamar mandi, dapur, dan desinfeksi permukaan.',
                'harga'               => 350000.00,
                'estimasi_durasi_jam' => 5,
            ],
            [
                'nama_paket'          => 'Cuci Sofa dan Kasur',
                'deskripsi'           => 'Layanan cuci dan pembersihan sofa serta kasur menggunakan mesin ekstraksi dan cairan pembersih khusus bebas bahan kimia berbahaya.',
                'harga'               => 250000.00,
                'estimasi_durasi_jam' => 3,
            ],
            [
                'nama_paket'          => 'Pembersihan Pascarenovasi',
                'deskripsi'           => 'Pembersihan intensif setelah renovasi atau konstruksi. Meliputi pembersihan sisa semen, cat, debu konstruksi, dan poles lantai.',
                'harga'               => 500000.00,
                'estimasi_durasi_jam' => 7,
            ],
        ];

        foreach ($pakets as $paket) {
            PaketLayanan::updateOrCreate(
                ['nama_paket' => $paket['nama_paket']],
                $paket
            );
        }

        $this->call(DataDummySeeder::class);
    }
}
