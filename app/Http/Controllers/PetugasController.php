<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\KelolaProfil;
use App\Models\Payout;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\WalletTransaksi;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PetugasController extends Controller
{
    use KelolaProfil;

    // Pesanan berikutnya dan ringkasan petugas
    public function dashboard()
    {
        $petugas = Auth::user();

        $jumlahPesananMasuk = Pesanan::bisaDiambil()->count();

        $jumlahDikerjakan = Pesanan::where('petugas_id', $petugas->id)
            ->whereIn('status', ['diterima', 'dikerjakan'])
            ->count();

        $jumlahSelesai = Pesanan::where('petugas_id', $petugas->id)
            ->where('status', 'selesai')
            ->count();

        $rataRating = Ulasan::whereHas('pesanan', function ($query) use ($petugas) {
            $query->where('petugas_id', $petugas->id);
        })->avg('rating');

        $pesananBerikutnya = Pesanan::with(['pelanggan', 'paketLayanan'])
            ->where('petugas_id', $petugas->id)
            ->whereIn('status', ['diterima', 'dikerjakan'])
            ->orderByRaw("CASE WHEN status = 'dikerjakan' THEN 0 ELSE 1 END")
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        $minPayout = (int) config('bersihin.wallet.min_payout', 500000);
        $adaPencairan = Payout::where('petugas_id', $petugas->id)->where('status', 'menunggu')->exists();

        return view('petugas.dashboard', compact(
            'petugas',
            'pesananBerikutnya',
            'jumlahPesananMasuk',
            'jumlahDikerjakan',
            'jumlahSelesai',
            'rataRating',
            'minPayout',
            'adaPencairan'
        ));
    }

    // Pesanan menunggu yang belum diambil petugas
    public function pesananMasuk()
    {
        if (Auth::user()->status_verifikasi != 'terverifikasi') {
            return redirect()->route('petugas.dashboard')
                ->with('error', $this->pesanBelumVerifikasi());
        }

        $pesanan = Pesanan::with('paketLayanan')
            ->bisaDiambil()
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        return view('petugas.pesanan-masuk', compact('pesanan'));
    }

    // Pesanan yang sudah diambil petugas ini
    public function pesananSaya()
    {
        $pesanan = Pesanan::with(['pelanggan', 'paketLayanan'])
            ->where('petugas_id', Auth::id())
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam_mulai', 'desc')
            ->get();

        return view('petugas.pesanan-saya', compact('pesanan'));
    }

    // Detail pesanan milik sendiri atau tersedia
    public function show($id)
    {
        $pesanan = Pesanan::with(['pelanggan', 'paketLayanan', 'pembayaran', 'ulasan'])
            ->findOrFail($id);

        $bolehLihat = $pesanan->petugas_id == Auth::id() || $pesanan->masihTerbuka();

        if (!$bolehLihat) {
            abort(403);
        }

        return view('petugas.detail', compact('pesanan'));
    }

    // Ambil pesanan, cek verifikasi dan bentrok
    public function terima($id)
    {
        if (Auth::user()->status_verifikasi != 'terverifikasi') {
            return redirect()->back()->with('error', $this->pesanBelumVerifikasi());
        }

        $pesanan = Pesanan::findOrFail($id);

        if ($pesanan->status != 'menunggu' || $pesanan->petugas_id != null) {
            return redirect()->back()->with('error', 'Pesanan ini sudah diambil petugas lain.');
        }

        if ($pesanan->jadwalLewat()) {
            return redirect()->back()->with('error', 'Jadwal pesanan ini sudah lewat.');
        }

        if ($this->jadwalBentrok($pesanan)) {
            return redirect()->back()->with('error', 'Jamnya bentrok dengan pesanan kamu yang lain di hari itu.');
        }

        // Update atomik, hanya satu petugas yang menang
        $diambil = Pesanan::bisaDiambil()
            ->whereKey($pesanan->id)
            ->update(['petugas_id' => Auth::id(), 'status' => 'diterima']);

        if ($diambil === 0) {
            return redirect()->back()->with('error', 'Pesanan ini sudah diambil petugas lain.');
        }

        $jadwal = $pesanan->tanggal->translatedFormat('l, d F') . ' jam ' . $pesanan->jam_tampil;

        return redirect()->route('petugas.pesanan.show', $pesanan->id)
            ->with('success', 'Pesanan kamu ambil. Datang ' . $jadwal . '.');
    }

    // Status diterima menjadi dikerjakan
    public function kerjakan($id)
    {
        if (Auth::user()->status_verifikasi != 'terverifikasi') {
            return redirect()->back()->with('error', $this->pesanBelumVerifikasi());
        }

        $pesanan = Pesanan::where('petugas_id', Auth::id())->findOrFail($id);

        if ($pesanan->status != 'diterima') {
            return redirect()->back()->with('error', 'Pesanan ini belum bisa dimulai.');
        }

        if (!$pesanan->jadwalTiba()) {
            $hari = $pesanan->tanggal->translatedFormat('l, d F');

            return redirect()->back()->with('error', 'Pesanan ini baru bisa dimulai ' . $hari . '.');
        }

        $pesanan->update(['status' => 'dikerjakan']);

        return redirect()->back()->with('success', 'Oke, pesanan sedang dikerjakan. Tekan Tandai beres kalau sudah selesai.');
    }

    // Status dikerjakan menjadi selesai
    public function selesai($id, WalletService $walletService)
    {
        $pesanan = Pesanan::where('petugas_id', Auth::id())->findOrFail($id);

        if ($pesanan->status != 'dikerjakan') {
            return redirect()->back()->with('error', 'Pesanan ini belum bisa ditandai beres.');
        }

        $pesanan->update(['status' => 'selesai']);
        $walletService->kreditPesananSelesai($pesanan);

        return redirect()->back()->with('success', 'Mantap, pesanan beres.');
    }

    // Saldo dan riwayat dompet petugas
    public function dompet()
    {
        $petugas = Auth::user();
        $minPayout = (int) config('bersihin.wallet.min_payout', 500000);
        $feePersen = (int) config('bersihin.wallet.fee_persen', 10);

        $transaksi = WalletTransaksi::with('pesanan.paketLayanan')
            ->where('petugas_id', $petugas->id)
            ->latest()
            ->get();

        $payouts = Payout::where('petugas_id', $petugas->id)
            ->latest()
            ->get();

        $adaMenunggu = $payouts->where('status', 'menunggu')->isNotEmpty();

        return view('petugas.dompet', compact(
            'petugas',
            'minPayout',
            'feePersen',
            'transaksi',
            'payouts',
            'adaMenunggu'
        ));
    }

    // Ajukan pencairan saldo ke admin
    public function ajukanPencairan(WalletService $walletService)
    {
        try {
            $walletService->ajukanPayout(Auth::user());
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('petugas.dompet')
            ->with('success', 'Pengajuan pencairan dikirim ke admin.');
    }

    // Ulasan dari pesanan yang dikerjakan petugas
    public function ulasan()
    {
        $ulasan = Ulasan::with(['pesanan.pelanggan', 'pesanan.paketLayanan'])
            ->whereHas('pesanan', function ($query) {
                $query->where('petugas_id', Auth::id());
            })
            ->latest()
            ->get();

        return view('petugas.ulasan', compact('ulasan'));
    }

    // Halaman profil petugas
    public function profil()
    {
        $user = Auth::user();

        return view('petugas.profil', compact('user'));
    }

    // Simpan perubahan data diri dan foto
    public function updateProfil(Request $request)
    {
        return $this->simpanProfil($request, 'petugas.profil');
    }

    // Ganti kata sandi petugas
    public function updatePassword(Request $request)
    {
        return $this->simpanSandi($request, 'petugas.profil');
    }

    // Alasan sesuai status verifikasi
    private function pesanBelumVerifikasi(): string
    {
        return Auth::user()->status_verifikasi == 'ditolak'
            ? 'Pendaftaranmu ditolak admin. Hubungi admin untuk tahu alasannya.'
            : 'Akunmu lagi dicek admin. Begitu beres, kamu bisa ambil pesanan.';
    }

    // Cek jam tumpang tindih di tanggal sama
    private function jadwalBentrok($pesanan)
    {
        $tanggal = $pesanan->tanggal->format('Y-m-d');
        $mulai = Carbon::parse($tanggal . ' ' . $pesanan->jam_mulai);
        $selesai = $mulai->copy()->addHours($pesanan->durasi_jam);

        $jadwalLain = Pesanan::where('petugas_id', Auth::id())
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['diterima', 'dikerjakan'])
            ->get();

        foreach ($jadwalLain as $item) {
            $mulaiLain = Carbon::parse($tanggal . ' ' . $item->jam_mulai);
            $selesaiLain = $mulaiLain->copy()->addHours($item->durasi_jam);

            if ($mulai < $selesaiLain && $selesai > $mulaiLain) {
                return true;
            }
        }

        return false;
    }
}
