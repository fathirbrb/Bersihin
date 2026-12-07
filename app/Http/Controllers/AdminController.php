<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\KelolaProfil;
use App\Models\Diskon;
use App\Models\PaketLayanan;
use App\Models\Payout;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AdminController extends Controller
{
    use KelolaProfil;

    // Beranda Admin
    public function beranda()
    {
        User::nonaktifkanAkunTidakAktif(30);

        $pembayaranMenungguCount = Pembayaran::where('status', 'menunggu')->count();
        $pembayaranMenungguTerbaru = Pembayaran::with('pesanan.pelanggan')
            ->where('status', 'menunggu')
            ->latest()
            ->first();

        $petugasMenungguCount = User::where('role', 'petugas')
            ->where('status_verifikasi', 'menunggu')
            ->count();
        $petugasMenungguTerbaru = User::where('role', 'petugas')
            ->where('status_verifikasi', 'menunggu')
            ->latest()
            ->first();

        $payoutMenungguCount = Payout::where('status', 'menunggu')->count();
        $payoutMenungguTerbaru = Payout::with('petugas')
            ->where('status', 'menunggu')
            ->latest()
            ->first();

        $pesananTerbaru = Pesanan::with(['pelanggan', 'petugas', 'paketLayanan'])
            ->latest()
            ->take(5)
            ->get();

        $totalPesanan = Pesanan::count();
        $totalPaket = PaketLayanan::count();
        $totalPetugasAktif = User::where('role', 'petugas')
            ->where('status_verifikasi', 'terverifikasi')
            ->count();
        $totalPelanggan = User::where('role', 'pelanggan')->count();

        return view('admin.beranda', compact(
            'pembayaranMenungguCount',
            'pembayaranMenungguTerbaru',
            'petugasMenungguCount',
            'petugasMenungguTerbaru',
            'payoutMenungguCount',
            'payoutMenungguTerbaru',
            'pesananTerbaru',
            'totalPesanan',
            'totalPaket',
            'totalPetugasAktif',
            'totalPelanggan'
        ));
    }

    // Profil Admin
    public function profil()
    {
        return view('admin.profil');
    }

    public function updateProfil(Request $request)
    {
        return $this->simpanProfil($request, 'admin.profil');
    }

    public function updatePassword(Request $request)
    {
        return $this->simpanSandi($request, 'admin.profil');
    }

    // Verifikasi petugas
    public function indexPetugas()
    {
        User::nonaktifkanAkunTidakAktif(30);

        $petugas = User::where('role', 'petugas')
            ->orderByRaw("CASE WHEN status_verifikasi = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $petugasMenungguCount = $petugas->where('status_verifikasi', 'menunggu')->count();

        return view('admin.petugas.index', compact('petugas', 'petugasMenungguCount'));
    }

    public function updateVerifikasiPetugas(Request $request, $id)
    {
        $request->validate([
            'status_verifikasi' => 'required|in:menunggu,terverifikasi,ditolak',
        ]);

        $petugas = User::where('role', 'petugas')->findOrFail($id);

        $dilepas = DB::transaction(function () use ($request, $petugas) {
            $petugas->update([
                'status_verifikasi' => $request->status_verifikasi,
            ]);

            if ($request->status_verifikasi === 'terverifikasi') {
                return 0;
            }

            return $petugas->lepasPesananBelumDimulai();
        });

        $pesan = $request->status_verifikasi === 'terverifikasi'
            ? "{$petugas->nama} sudah diverifikasi."
            : 'Status verifikasi petugas berhasil diperbarui.';

        if ($dilepas > 0) {
            $pesan .= " {$dilepas} pesanan dikembalikan ke antrean.";
        }

        return redirect()->back()->with('success', $pesan);
    }

    // Kelola harga dan deskripsi paket
    public function indexPaket()
    {
        $paketLayanan = PaketLayanan::all();
        $diskon = Diskon::with('paket')
            ->withCount(['pesanan' => fn ($q) => $q->where('status', '!=', 'dibatalkan')])
            ->latest()
            ->get();

        return view('admin.paket_layanan', compact('paketLayanan', 'diskon'));
    }

    public function updatePaket(Request $request, PaketLayanan $paketLayanan)
    {
        // Batas mengikuti tipe kolom database
        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:255', Rule::unique('paket_layanan')->ignore($paketLayanan->id)],
            'deskripsi' => ['required', 'string'],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'estimasi_durasi_jam' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $paketLayanan->update($data);

        return redirect()->route('admin.paket.index')->with('success', 'Paket disimpan.');
    }

    // Daftar seluruh pesanan
    public function indexPesanan()
    {
        $pesanan = Pesanan::with(['pelanggan', 'petugas', 'paketLayanan'])
            ->latest()
            ->get();

        $countStatus = [
            'semua' => $pesanan->count(),
            'menunggu' => $pesanan->where('status', 'menunggu')->count(),
            'diterima' => $pesanan->where('status', 'diterima')->count(),
            'dikerjakan' => $pesanan->where('status', 'dikerjakan')->count(),
            'selesai' => $pesanan->where('status', 'selesai')->count(),
            'dibatalkan' => $pesanan->where('status', 'dibatalkan')->count(),
        ];

        return view('admin.pesanan', compact('pesanan', 'countStatus'));
    }

    // Konfirmasi pembayaran
    public function indexPembayaran()
    {
        $pembayaran = Pembayaran::with(['pesanan.pelanggan', 'pesanan.paketLayanan'])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $pembayaranMenungguCount = $pembayaran->where('status', 'menunggu')->count();

        return view('admin.pembayaran', compact('pembayaran', 'pembayaranMenungguCount'));
    }

    public function updateStatusPembayaran(Request $request, $id, WalletService $walletService)
    {
        $request->validate([
            'status' => 'required|in:lunas,ditolak',
        ]);

        $pembayaran = Pembayaran::with('pesanan')->findOrFail($id);

        if ($pembayaran->pesanan->status === 'dibatalkan') {
            return redirect()->back()->with('error', 'Pesanan ini sudah dibatalkan.');
        }

        // Keputusan admin final, saldo sudah terhitung
        if ($pembayaran->status !== 'menunggu') {
            return redirect()->back()->with('error', 'Pembayaran ini sudah diputuskan.');
        }

        $pembayaran->update([
            'status' => $request->status,
        ]);

        if ($request->status === 'lunas') {
            $walletService->kreditPesananSelesai($pembayaran->pesanan);
        }

        $pesan = $request->status === 'lunas'
            ? "Pembayaran pesanan #{$pembayaran->pesanan_id} ditandai lunas."
            : 'Status pembayaran berhasil diperbarui.';

        return redirect()->back()->with('success', $pesan);
    }

    // Daftar status aktif/nonaktif pengguna
    public function indexPengguna()
    {
        User::nonaktifkanAkunTidakAktif(30);

        $users = User::orderByRaw("CASE WHEN status_akun = 'nonaktif' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $nonaktifCount = $users->where('status_akun', 'nonaktif')->count();

        return view('admin.pengguna', compact('users', 'nonaktifCount'));
    }

    public function updateStatusAkun(Request $request, $id)
    {
        $request->validate([
            'status_akun' => 'required|in:aktif,nonaktif',
        ]);

        $user = User::findOrFail($id);

        if ($user->id === $request->user()?->id && $request->status_akun === 'nonaktif') {
            return redirect()->back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        $data = ['status_akun' => $request->status_akun];
        if ($request->status_akun === 'aktif') {
            $data['terakhir_aktif_pada'] = now();
        }

        $dilepas = DB::transaction(function () use ($user, $data) {
            $user->update($data);

            return $data['status_akun'] === 'nonaktif' && $user->role === 'petugas'
                ? $user->lepasPesananBelumDimulai()
                : 0;
        });

        $pesan = $request->status_akun === 'aktif'
            ? "Akun {$user->nama} diaktifkan kembali."
            : "Akun {$user->nama} dinonaktifkan.";

        if ($dilepas > 0) {
            $pesan .= " {$dilepas} pesanan dikembalikan ke antrean.";
        }

        return redirect()->back()->with('success', $pesan);
    }

    // Daftar pencairan dompet petugas
    public function indexPencairan()
    {
        $pencairan = Payout::with('petugas')
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $menungguCount = $pencairan->where('status', 'menunggu')->count();

        return view('admin.pencairan', compact('pencairan', 'menungguCount'));
    }

    public function prosesPencairan(Request $request, Payout $payout, WalletService $walletService)
    {
        $request->validate([
            'status'        => 'required|in:selesai,ditolak',
            'catatan_admin' => 'nullable|string|max:255',
        ]);

        try {
            $walletService->prosesPayout($payout, $request->status, $request->catatan_admin);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $pesan = $request->status === 'selesai'
            ? "Pencairan Rp" . number_format($payout->jumlah, 0, ',', '.') . " untuk {$payout->petugas->nama} sudah cair."
            : "Pencairan {$payout->petugas->nama} ditolak.";

        return redirect()->back()->with('success', $pesan);
    }
}
