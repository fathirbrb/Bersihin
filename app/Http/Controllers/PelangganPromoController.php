<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PelangganPromoController extends Controller
{
    public function pakai(Request $request, int $id): RedirectResponse
    {
        $pesanan = $this->pesananBisaDibayar($id);
        $kode = strtoupper(trim((string) $request->input('kode')));

        $diskon = Diskon::with('paket')->where('kode', $kode)->first();
        $alasan = $diskon ? $diskon->alasanDitolak($pesanan) : 'Kode promo tidak ditemukan.';

        if ($alasan) {
            return redirect(route('pelanggan.pesanan.show', $pesanan->id) . '#bayar')
                ->withErrors(['kode' => $alasan], 'promo')
                ->withInput();
        }

        $pesanan->pakaiDiskon($diskon);

        return redirect(route('pelanggan.pesanan.show', $pesanan->id) . '#bayar')
            ->with('success', "Kode {$diskon->kode} dipakai, hemat Rp" . number_format($pesanan->potongan, 0, ',', '.') . '.');
    }

    public function lepas(int $id): RedirectResponse
    {
        $pesanan = $this->pesananBisaDibayar($id);
        $pesanan->pakaiDiskon(null);

        return redirect(route('pelanggan.pesanan.show', $pesanan->id) . '#bayar')
            ->with('success', 'Kode promo dilepas, harga kembali normal.');
    }

    // Hanya pesanan sendiri yang belum dibayar
    private function pesananBisaDibayar(int $id): Pesanan
    {
        $pesanan = Pesanan::with('pembayaran')->where('pelanggan_id', Auth::id())->findOrFail($id);
        $bolehBayar = $pesanan->status !== 'dibatalkan'
            && (! $pesanan->pembayaran || $pesanan->pembayaran->status === 'ditolak');

        abort_unless($bolehBayar, 403, 'Pesanan ini sudah tidak bisa diberi kode promo.');

        return $pesanan;
    }
}
