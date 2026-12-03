<?php

namespace App\Services;

use App\Models\Payout;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\WalletTransaksi;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletService
{
    // Catat saldo petugas saat pesanan selesai dan lunas
    public function kreditPesananSelesai(Pesanan $pesanan): ?WalletTransaksi
    {
        return DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::with('pembayaran')->lockForUpdate()->find($pesanan->id);

            if (
                !$pesanan
                || $pesanan->status !== 'selesai'
                || !$pesanan->petugas_id
                || $pesanan->pembayaran?->status !== 'lunas'
            ) {
                return null;
            }

            $sudahDikredit = WalletTransaksi::where('pesanan_id', $pesanan->id)->exists();

            if ($sudahDikredit) {
                return null;
            }

            $petugas = User::where('id', $pesanan->petugas_id)->lockForUpdate()->first();
            if (!$petugas) {
                return null;
            }

            $feePersen = (int) config('bersihin.wallet.fee_persen', 10);
            $jumlahKotor = (float) $pesanan->total_harga;
            $feeSistem = round($jumlahKotor * ($feePersen / 100), 2);

            // Tunai sudah dipegang petugas, saldo hanya dipotong fee
            if ($pesanan->pembayaran->metode === 'tunai') {
                $petugas->decrement('saldo_wallet', $feeSistem);

                return WalletTransaksi::create([
                    'petugas_id'    => $petugas->id,
                    'pesanan_id'    => $pesanan->id,
                    'tipe'          => 'potongan',
                    'jumlah_kotor'  => $jumlahKotor,
                    'fee_sistem'    => $feeSistem,
                    'jumlah_bersih' => $feeSistem,
                    'keterangan'    => 'Pesanan #' . $pesanan->id . ' dibayar tunai (potongan sistem ' . $feePersen . '%)',
                ]);
            }

            $jumlahBersih = round($jumlahKotor - $feeSistem, 2);

            $petugas->increment('saldo_wallet', $jumlahBersih);

            return WalletTransaksi::create([
                'petugas_id'    => $petugas->id,
                'pesanan_id'    => $pesanan->id,
                'tipe'          => 'masuk',
                'jumlah_kotor'  => $jumlahKotor,
                'fee_sistem'    => $feeSistem,
                'jumlah_bersih' => $jumlahBersih,
                'keterangan'    => 'Pesanan #' . $pesanan->id . ' selesai (potongan sistem ' . $feePersen . '%)',
            ]);
        });
    }

    // Petugas mengajukan payout setelah mencapai batas minimum
    public function ajukanPayout(User $petugas): Payout
    {
        $minPayout = (float) config('bersihin.wallet.min_payout', 500000);

        return DB::transaction(function () use ($petugas, $minPayout) {
            $petugas = User::where('id', $petugas->id)->lockForUpdate()->firstOrFail();

            if ((float) $petugas->saldo_wallet < $minPayout) {
                throw new InvalidArgumentException('Saldo wallet belum mencapai minimum pencairan.');
            }

            $adaMenunggu = Payout::where('petugas_id', $petugas->id)
                ->where('status', 'menunggu')
                ->exists();

            if ($adaMenunggu) {
                throw new InvalidArgumentException('Masih ada pengajuan payout yang menunggu diproses admin.');
            }

            return Payout::create([
                'petugas_id' => $petugas->id,
                'jumlah'     => $petugas->saldo_wallet,
                'status'     => 'menunggu',
            ]);
        });
    }

    // Admin memproses pencairan atau menolak payout
    public function prosesPayout(Payout $payout, string $status, ?string $catatanAdmin = null): Payout
    {
        return DB::transaction(function () use ($payout, $status, $catatanAdmin) {
            $payout = Payout::where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($payout->status !== 'menunggu') {
                throw new InvalidArgumentException('Payout ini sudah diproses.');
            }

            if ($status === 'selesai') {
                $petugas = User::where('id', $payout->petugas_id)->lockForUpdate()->firstOrFail();

                if ((float) $petugas->saldo_wallet < (float) $payout->jumlah) {
                    throw new InvalidArgumentException('Saldo wallet petugas tidak mencukupi.');
                }

                $petugas->decrement('saldo_wallet', (float) $payout->jumlah);

                WalletTransaksi::create([
                    'petugas_id'    => $petugas->id,
                    'pesanan_id'    => null,
                    'tipe'          => 'payout',
                    'jumlah_kotor'  => $payout->jumlah,
                    'fee_sistem'    => 0,
                    'jumlah_bersih' => $payout->jumlah,
                    'keterangan'    => 'Payout #' . $payout->id . ' dicairkan admin',
                ]);
            }

            $payout->update([
                'status'        => $status,
                'catatan_admin' => $catatanAdmin,
                'diproses_pada' => now(),
            ]);

            return $payout->fresh();
        });
    }
}
