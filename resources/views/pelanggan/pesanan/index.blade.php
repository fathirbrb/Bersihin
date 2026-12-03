@extends('layouts.pelanggan')

@section('title', 'Pesananku')

@section('content')
<div class="kepala kepala-baris">
    <div>
        <h1>Pesananku</h1>
        @if($pesanan->isNotEmpty())
            <p>{{ $pesanan->count() }} pesanan</p>
        @endif
    </div>
    @if($pesanan->isNotEmpty())
        <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-kedua btn-kecil">Pesan baru</a>
    @endif
</div>

@if($pesanan->isEmpty())
    <div class="kosong">
        <svg width="48" height="48" viewBox="0 0 26 26" aria-hidden="true"><path d="M6 6.5a7 5 0 0 1 14 0" fill="none" stroke="#2453D8" stroke-width="2"/><path d="M3.5 9h19l-2.2 13.2a2 2 0 0 1-2 1.8H7.7a2 2 0 0 1-2-1.8z" fill="#EAF0FF" stroke="#2453D8" stroke-width="2" stroke-linejoin="round"/></svg>
        <b>Belum pernah pesan</b>
        <span>Pesananmu muncul di sini.</span>
        <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-utama">Pesan petugas</a>
    </div>
@else
    @if($pesananJalan->isNotEmpty())
        <h2 class="bagian bagian-awal">Lagi jalan</h2>
        <div class="daftar">
            @foreach($pesananJalan as $item)
                <a href="{{ route('pelanggan.pesanan.show', $item->id) }}" class="baris">
                    <span>
                        <span class="judul-baris">{{ $item->paketLayanan->nama_paket ?? '-' }}</span>
                        <span class="sub-baris">{{ $item->tanggal->translatedFormat('l, d F') }} · {{ $item->jam_tampil }}</span>
                    </span>
                    @include('partials.status', ['pesanan' => $item])
                </a>
            @endforeach
        </div>
    @endif

    @if($riwayat->isNotEmpty())
        <h2 class="bagian {{ $pesananJalan->isEmpty() ? 'bagian-awal' : '' }}">Riwayat</h2>
        <div class="daftar">
            @foreach($riwayat as $item)
                <a href="{{ route('pelanggan.pesanan.show', $item->id) }}" class="baris">
                    <span>
                        <span class="judul-baris">{{ $item->paketLayanan->nama_paket ?? '-' }}</span>
                        <span class="sub-baris">{{ $item->tanggal->translatedFormat('l, d F') }} · {{ $item->jam_tampil }}</span>
                    </span>
                    @include('partials.status', ['pesanan' => $item])
                </a>
            @endforeach
        </div>
    @endif
@endif
@endsection
