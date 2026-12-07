@extends('layouts.pelanggan')

@section('title', 'Beranda')

@section('content')
<div class="kepala">
    <h1>Halo, {{ Auth::user()->nama }}</h1>
    <p>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</p>
</div>

<div class="dua-kolom">
    <section>
        <h2 class="bagian">Lagi jalan</h2>
        @if($pesananAktif)
            <div class="kartu kartu-fokus">
                <div class="atas">
                    <p class="paket">{{ $pesananAktif->paketLayanan->nama_paket ?? 'Layanan' }} · {{ $pesananAktif->durasi_jam }} jam</p>
                    @include('partials.status', ['pesanan' => $pesananAktif, 'kelasChip' => 's-jalan'])
                </div>
                <p class="jam">{{ $pesananAktif->jam_tampil }}</p>
                <p class="tgl">{{ $pesananAktif->tanggal->translatedFormat('l, d F') }}</p>
                <dl class="info">
                    <dt>Alamat</dt>
                    <dd>{{ $pesananAktif->alamat }}</dd>
                    <dt>Petugas</dt>
                    <dd>{{ $pesananAktif->petugas ? $pesananAktif->petugas->nama : 'Belum ada' }}</dd>
                    <dt>Bayar</dt>
                    <dd>
                        @if(!$pesananAktif->pembayaran)
                            <span class="status s-tunggu">Belum dibayar</span>
                        @elseif($pesananAktif->pembayaran->status === 'lunas')
                            <span class="status s-beres">Lunas</span>
                        @elseif($pesananAktif->pembayaran->status === 'ditolak')
                            <span class="status s-batal">Ditolak</span>
                        @else
                            <span class="status s-tunggu">Menunggu konfirmasi</span>
                        @endif
                    </dd>
                </dl>
                @include('partials.level', ['pesanan' => $pesananAktif])
                <div class="aksi-dua">
                    <a href="{{ route('pelanggan.pesanan.show', $pesananAktif->id) }}" class="btn btn-kedua">Detail</a>
                    @if(!$pesananAktif->pembayaran || $pesananAktif->pembayaran->status === 'ditolak')
                        <a href="{{ route('pelanggan.pesanan.show', $pesananAktif->id) }}#bayar" class="btn btn-utama">{{ $pesananAktif->pembayaran ? 'Bayar ulang' : 'Bayar' }}</a>
                    @endif
                </div>
            </div>
        @else
            <div class="kosong">
                <svg width="48" height="48" viewBox="0 0 26 26" aria-hidden="true"><path d="M6 6.5a7 5 0 0 1 14 0" fill="none" stroke="#2453D8" stroke-width="2"/><path d="M3.5 9h19l-2.2 13.2a2 2 0 0 1-2 1.8H7.7a2 2 0 0 1-2-1.8z" fill="#EAF0FF" stroke="#2453D8" stroke-width="2" stroke-linejoin="round"/></svg>
                <b>Embernya masih kosong</b>
                <span>Belum ada pesanan yang jalan.</span>
                <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-utama">Pesan petugas</a>
            </div>
        @endif
    </section>

    <section>
        <h2 class="bagian">Pesan lagi</h2>
        <div class="daftar">
            @foreach($paketLayanan as $paket)
                <a href="{{ route('pelanggan.pesanan.create', ['paket' => $paket->id]) }}" class="baris">
                    <span>
                        <span class="judul-baris">{{ $paket->nama_paket }}</span>
                        <span class="sub-baris">± {{ $paket->estimasi_durasi_jam }} jam</span>
                    </span>
                    <span class="harga">Rp{{ number_format($paket->harga, 0, ',', '.') }}</span>
                </a>
            @endforeach
        </div>

        @if($promo->isNotEmpty())
            <h2 class="bagian">Kode promo</h2>
            <p class="sub-baris bawah-12">Pakai di halaman pembayaran pesananmu.</p>
            <div class="daftar">
                @foreach($promo as $item)
                    <div class="baris">
                        <span>
                            <span class="judul-baris">{{ $item->kode }} · hemat {{ $item->persen }}%</span>
                            <span class="sub-baris">{{ $item->paket->nama_paket ?? 'Semua paket' }}, sampai {{ $item->tanggal_berakhir->translatedFormat('d F Y') }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection

