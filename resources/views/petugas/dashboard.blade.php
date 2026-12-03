@extends('layouts.petugas')

@section('title', 'Beranda')

@section('content')
    <div class="kepala">
        <h1>Halo, {{ Str::before($petugas->nama, ' ') ?: $petugas->nama }}</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }}</p>
    </div>

    {{-- Info status verifikasi akun --}}
    @if($petugas->status_verifikasi == 'menunggu')
        <div class="pesan pesan-tunggu" role="status">
            <b>Akunmu lagi dicek admin.</b>
            <span>Setelah diverifikasi, kamu bisa ambil pesanan.</span>
        </div>
    @elseif($petugas->status_verifikasi == 'ditolak')
        <div class="pesan pesan-salah" role="alert">
            <b>Pendaftaranmu ditolak admin.</b>
            <span>Hubungi admin untuk tahu alasannya.</span>
        </div>
    @endif

    {{-- Saldo dompet di atas --}}
    <div class="daftar">
        <a href="{{ route('petugas.dompet') }}" class="baris">
            <span>
                <span class="sub-baris">Saldo dompet</span>
                <span class="judul-baris harga">{{ $petugas->saldoTampil() }}</span>
            </span>
            <span class="sub-baris">
                @if($adaPencairan)
                    Pencairan diproses
                @elseif($petugas->saldo_wallet >= $minPayout)
                    Siap dicairkan
                @else
                    Kurang Rp{{ number_format($minPayout - $petugas->saldo_wallet, 0, ',', '.') }} lagi
                @endif
            </span>
        </a>
    </div>

    <h2 class="bagian">Kerjaan berikutnya</h2>

    @if($pesananBerikutnya)
        @php $p = $pesananBerikutnya; @endphp
        <div class="kartu kartu-fokus">
            <div class="atas">
                <p class="paket">{{ $p->paketLayanan->nama_paket ?? '-' }} · {{ $p->durasi_jam }} jam</p>
                @include('partials.status', ['pesanan' => $p])
            </div>
            <p class="jam">{{ $p->jam_tampil }}</p>
            <p class="tgl">{{ $p->tanggal->translatedFormat('l, d F') }}</p>
            <dl class="info">
                <dt>Alamat</dt><dd>{{ $p->alamat }}</dd>
                <dt>Pelanggan</dt><dd>{{ $p->pelanggan->nama ?? '-' }}</dd>
            </dl>
            @include('partials.level', ['pesanan' => $p])
            <a href="{{ route('petugas.pesanan.show', $p->id) }}" class="btn btn-utama btn-penuh atas-16">Buka pesanan</a>
        </div>
    @else
        <div class="kosong">
            @include('petugas.partials.logo', ['ukuran' => 48])
            <b>Embernya masih kosong</b>
            @if($petugas->status_verifikasi == 'terverifikasi')
                <span>Belum ada kerjaan buat kamu.</span>
                <a href="{{ route('petugas.pesanan-masuk') }}" class="btn btn-utama">Lihat pesanan masuk</a>
            @else
                <span>Pesanan bisa diambil setelah akunmu diverifikasi admin.</span>
            @endif
        </div>
    @endif

    {{-- Ringkasan singkat dalam satu baris --}}
    <div class="ringkas">
        <span><b>{{ $jumlahPesananMasuk }}</b> pesanan menunggu diambil</span>
        <span><b>{{ $jumlahDikerjakan }}</b> sedang jalan</span>
        <span><b>{{ $jumlahSelesai }}</b> sudah beres</span>
        <span>Rating <b>{{ $rataRating ? number_format($rataRating, 1, ',', '.') : '-' }}</b></span>
    </div>

@endsection
