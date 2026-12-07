<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PelangganPembayaranController extends Controller
{
    public function store(StorePembayaranRequest $request, int $pesananId): RedirectResponse
    {
        $pesanan = Pesanan::with('pembayaran')->where('pelanggan_id', Auth::id())->findOrFail($pesananId);
        $pembayaran = $pesanan->pembayaran;

        // Hanya pembayaran ditolak yang boleh dikirim ulang
        if ($pembayaran && $pembayaran->status !== 'ditolak') {
            return redirect()
                ->back()
                ->with('error', 'Pesanan ini sudah memiliki data pembayaran.');
        }

        if ($pesanan->status === 'dibatalkan') {
            return redirect()
                ->back()
                ->with('error', 'Tidak dapat melakukan pembayaran untuk pesanan yang dibatalkan.');
        }

        // Kode yang lewat masa berlaku dibatalkan
        if ($pesanan->potongan > 0 && ! $pesanan->diskon?->masihBerlaku()) {
            $kode = $pesanan->diskon?->kode ?? 'promo';
            $pesanan->pakaiDiskon(null);

            return redirect(route('pelanggan.pesanan.show', $pesanan->id) . '#bayar')
                ->with('error', "Kode {$kode} sudah tidak berlaku, potongan dibatalkan. Total sekarang Rp"
                    . number_format($pesanan->total_harga, 0, ',', '.') . '. Cek lagi lalu kirim pembayaran.');
        }

        $disk = Storage::disk(config('bersihin.storage.bukti_disk'));
        $buktiBayarPath = null;
        if ($request->metode === 'transfer' && $request->hasFile('bukti_bayar')) {
            $buktiBayarPath = $disk->putFile('bukti_pembayaran', $request->file('bukti_bayar'));
            if ($buktiBayarPath === false) {
                return back()->with('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');
            }
        }

        $buktiLama = $pembayaran?->bukti_bayar;
        $data = [
            'metode'      => $request->metode,
            'bukti_bayar' => $buktiBayarPath,
            'status'      => 'menunggu',
        ];

        try {
            if ($pembayaran) {
                $pembayaran->update($data);
            } else {
                $pesanan->pembayaran()->create($data);
            }
        } catch (Throwable $error) {
            if ($buktiBayarPath) {
                $disk->delete($buktiBayarPath);
            }

            throw $error;
        }

        if ($buktiLama) {
            $disk->delete($buktiLama);
        }

        return redirect()
            ->route('pelanggan.pesanan.show', $pesanan->id)
            ->with('success', 'Pembayaran berhasil dikirim dan menunggu konfirmasi.');
    }

    // Bukti hanya untuk admin dan pemilik pesanan
    public function bukti(Pembayaran $pembayaran): StreamedResponse
    {
        $user = Auth::user();
        $pemilik = $pembayaran->pesanan->pelanggan_id === $user->id;

        abort_unless($user->role === 'admin' || $pemilik, 403);
        $disk = Storage::disk(config('bersihin.storage.bukti_disk'));
        abort_unless(
            $pembayaran->bukti_bayar && $disk->fileExists($pembayaran->bukti_bayar),
            404
        );

        return $disk->response($pembayaran->bukti_bayar, headers: ['Cache-Control' => 'private, no-store']);
    }
}
