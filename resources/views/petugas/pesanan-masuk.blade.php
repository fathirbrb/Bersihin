@extends('layouts.petugas')

@section('title', 'Pesanan masuk')

@section('content')
    <div class="kepala">
        <h1>Pesanan masuk</h1>
        <p>{{ $pesanan->count() }} pesanan menunggu diambil</p>
    </div>

    @if($pesanan->isEmpty())
        <div class="kosong">
            @include('petugas.partials.logo', ['ukuran' => 48])
            <b>Belum ada yang pesan</b>
            <span>Pesanan baru muncul di sini.</span>
        </div>
    @else
        @foreach($pesanan as $item)
            {{-- Pesanan terdekat jadi kartu fokus --}}
            <div class="kartu {{ $loop->first ? 'kartu-fokus' : '' }}">
                <div class="atas">
                    <p class="paket">{{ $item->paketLayanan->nama_paket ?? '-' }} · {{ $item->durasi_jam }} jam</p>
                    <span class="harga">Rp{{ number_format($item->total_harga, 0, ',', '.') }}</span>
                </div>
                <p class="{{ $loop->first ? 'jam' : 'jam-kecil' }}">{{ $item->jam_tampil }}</p>
                <p class="tgl">{{ $item->tanggal->translatedFormat('l, d F') }}</p>
                <dl class="info">
                    <dt>Alamat</dt><dd>{{ $item->alamat }}</dd>
                    @if($item->catatan)
                        <dt>Catatan</dt><dd>{{ $item->catatan }}</dd>
                    @endif
                </dl>
                <div class="{{ $loop->first ? 'aksi-tumpuk' : 'aksi' }}">
                    <button type="button" class="btn {{ $loop->first ? 'btn-utama btn-penuh' : 'btn-kedua btn-kecil' }}" data-buka="dialog-ambil-{{ $item->id }}">{{ $loop->first ? 'Ambil pesanan ini' : 'Ambil' }}</button>
                    <a href="{{ route('petugas.pesanan.show', $item->id) }}" class="btn btn-teks">Lihat detail</a>
                </div>
            </div>
        @endforeach

        {{-- Dialog terpisah agar kartu berjarak --}}
        @foreach($pesanan as $item)
            @include('petugas.partials.dialog-ambil', ['pesanan' => $item])
        @endforeach
    @endif
@endsection
