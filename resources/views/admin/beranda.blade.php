@extends('layouts.admin')

@section('title', 'Beranda admin')

@section('content')
    <div class="kepala">
        <h1>Halo, {{ Auth::user()->nama }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>

    <h2 class="bagian bagian-awal">Perlu dicek</h2>

    @if($pembayaranMenungguCount > 0 || $petugasMenungguCount > 0 || $payoutMenungguCount > 0)
        <div class="daftar">
            @if($pembayaranMenungguCount > 0)
                <a href="{{ route('admin.pembayaran.index') }}" class="baris">
                    <span>
                        <span class="judul-baris"><span class="angka">{{ $pembayaranMenungguCount }}</span> pembayaran menunggu konfirmasi</span>
                        @if($pembayaranMenungguTerbaru)
                            <span class="sub-baris">Pesanan #{{ $pembayaranMenungguTerbaru->pesanan_id }}, {{ $pembayaranMenungguTerbaru->metode }}, {{ $pembayaranMenungguTerbaru->pesanan->pelanggan->nama ?? '-' }}</span>
                        @endif
                    </span>
                    <span class="status s-tunggu">Cek</span>
                </a>
            @endif

            @if($petugasMenungguCount > 0)
                <a href="{{ route('admin.petugas.index') }}" class="baris">
                    <span>
                        <span class="judul-baris"><span class="angka">{{ $petugasMenungguCount }}</span> petugas menunggu verifikasi</span>
                        @if($petugasMenungguTerbaru)
                            <span class="sub-baris">{{ $petugasMenungguTerbaru->nama }}, daftar {{ $petugasMenungguTerbaru->created_at->translatedFormat('d F') }}</span>
                        @endif
                    </span>
                    <span class="status s-tunggu">Cek</span>
                </a>
            @endif

            @if($payoutMenungguCount > 0)
                <a href="{{ route('admin.pencairan.index') }}" class="baris">
                    <span>
                        <span class="judul-baris"><span class="angka">{{ $payoutMenungguCount }}</span> pencairan menunggu</span>
                        @if($payoutMenungguTerbaru)
                            <span class="sub-baris">{{ $payoutMenungguTerbaru->petugas->nama ?? '-' }}, Rp{{ number_format($payoutMenungguTerbaru->jumlah, 0, ',', '.') }}</span>
                        @endif
                    </span>
                    <span class="status s-tunggu">Cek</span>
                </a>
            @endif
        </div>
    @else
        <div class="kosong kosong-ringkas">
            <b>Semua sudah dicek</b>
            <span>Tidak ada pembayaran, petugas, atau pencairan yang menunggu.</span>
        </div>
    @endif

    <div class="kepala-baris judul-bagian">
        <h2 class="bagian">Pesanan terbaru</h2>
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn-teks">Semua pesanan</a>
    </div>

    @if($pesananTerbaru->isEmpty())
        <div class="kosong kosong-ringkas">
            <b>Belum ada pesanan</b>
            <span>Pesanan terbaru akan muncul di sini.</span>
        </div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>#</th><th>Paket</th><th>Pelanggan</th><th>Petugas</th><th>Jadwal</th><th class="kanan">Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach($pesananTerbaru as $p)
                        <tr>
                            <td data-label="#" class="angka">{{ $p->id }}</td>
                            <td data-label="Paket">{{ $p->paketLayanan->nama_paket ?? '-' }}</td>
                            <td data-label="Pelanggan">{{ $p->pelanggan->nama ?? '-' }}</td>
                            <td data-label="Petugas" class="{{ $p->petugas ? '' : 'redup' }}">{{ $p->petugas->nama ?? '-' }}</td>
                            <td data-label="Jadwal" class="angka">
                                {{ $p->tanggal->translatedFormat('d M') }} · {{ $p->jam_tampil }}
                            </td>
                            <td data-label="Total" class="kanan harga">Rp{{ number_format($p->total_harga, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @include('partials.status', ['pesanan' => $p])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="ringkas">
        <span><b>{{ $totalPesanan }}</b> pesanan</span>
        <span><b>{{ $totalPaket }}</b> paket</span>
        <span><b>{{ $totalPetugasAktif }}</b> petugas aktif</span>
        <span><b>{{ $totalPelanggan }}</b> pelanggan</span>
    </div>
@endsection
