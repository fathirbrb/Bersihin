<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePesananRequest;
use App\Models\Diskon;
use App\Models\PaketLayanan;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PelangganPesananController extends Controller
{
    public function beranda(): View
    {
        $pesananAktif = Pesanan::with(['paketLayanan', 'petugas', 'pembayaran'])
            ->where('pelanggan_id', Auth::id())
            ->whereIn('status', ['menunggu', 'diterima', 'dikerjakan'])
            // Dikerjakan dulu, lalu jadwal terdekat
            ->orderByRaw("CASE WHEN status = 'dikerjakan' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN tanggal < ? THEN 1 ELSE 0 END', [today()->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        $paketLayanan = PaketLayanan::orderBy('harga')->get();

        $promo = Diskon::berlaku()->with('paket')->orderBy('tanggal_berakhir')->get();

        return view('pelanggan.beranda', compact('pesananAktif', 'paketLayanan', 'promo'));
    }

    public function index(): View
    {
        $pesanan = Pesanan::with('paketLayanan')
            ->where('pelanggan_id', Auth::id())
            ->latest('tanggal')
            ->latest('jam_mulai')
            ->get();

        $pesananJalan = $pesanan->whereIn('status', ['menunggu', 'diterima', 'dikerjakan']);
        $riwayat = $pesanan->whereIn('status', ['selesai', 'dibatalkan']);

        return view('pelanggan.pesanan.index', compact('pesanan', 'pesananJalan', 'riwayat'));
    }

    public function create(Request $request): View
    {
        $paketLayanan = PaketLayanan::orderBy('harga')->get();
        $selectedPaketId = $request->query('paket');

        return view('pelanggan.pesanan.create', compact('paketLayanan', 'selectedPaketId'));
    }

    public function store(StorePesananRequest $request): RedirectResponse
    {
        $paket = PaketLayanan::findOrFail($request->paket_layanan_id);

        $pesanan = Pesanan::create([
            'pelanggan_id'     => Auth::id(),
            'paket_layanan_id' => $paket->id,
            'alamat'           => $request->alamat,
            'tanggal'          => $request->tanggal,
            'jam_mulai'        => $request->jam_mulai,
            'durasi_jam'       => $paket->estimasi_durasi_jam,
            'catatan'          => $request->catatan,
            'harga_awal'       => $paket->harga,
            'potongan'         => 0,
            'harga_akhir'      => $paket->harga,
            'total_harga'      => $paket->harga,
            'status'           => 'menunggu',
        ]);

        return redirect()
            ->route('pelanggan.pesanan.show', $pesanan->id)
            ->with('success', 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.');
    }

    public function show(int $id): View
    {
        $pesanan = Pesanan::with(['paketLayanan', 'petugas', 'ulasan', 'pembayaran'])
            ->where('pelanggan_id', Auth::id())
            ->findOrFail($id);

        $promoTersedia = Diskon::berlaku()->with('paket')->orderByDesc('persen')->get()
            ->filter(fn (Diskon $d) => $d->id !== $pesanan->diskon_id && ! $d->alasanDitolak($pesanan));

        return view('pelanggan.pesanan.show', compact('pesanan', 'promoTersedia'));
    }

    public function batalkan(int $id): RedirectResponse
    {
        $pesanan = Pesanan::with('pembayaran')->where('pelanggan_id', Auth::id())->findOrFail($id);
        $pembayaran = $pesanan->pembayaran;

        if ($pembayaran && $pembayaran->status === 'lunas') {
            return redirect()
                ->back()
                ->with('error', 'Pesanan sudah dibayar. Hubungi admin untuk pembatalan.');
        }

        // Update bersyarat, anti balapan dengan petugas
        $dibatalkan = DB::transaction(function () use ($pesanan, $pembayaran) {
            $berubah = Pesanan::where('id', $pesanan->id)
                ->where('status', 'menunggu')
                ->update(['status' => 'dibatalkan']);

            if ($berubah && $pembayaran && $pembayaran->status === 'menunggu') {
                $pembayaran->update(['status' => 'ditolak']);
            }

            return $berubah;
        });

        if (! $dibatalkan) {
            return redirect()
                ->back()
                ->with('error', 'Pesanan tidak bisa dibatalkan karena sudah diproses.');
        }

        return redirect()
            ->route('pelanggan.pesanan.index')
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
