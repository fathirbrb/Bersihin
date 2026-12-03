@extends('layouts.petugas')

@section('title', 'Detail pesanan')

@section('content')
    @php
        $milikSaya = $pesanan->petugas_id == Auth::id();
    @endphp

    <div class="kepala kepala-baris">
        <div>
            <h1>{{ $pesanan->paketLayanan->nama_paket ?? 'Pesanan' }}</h1>
            <p class="angka">{{ $pesanan->tanggal->translatedFormat('l, d F') }} · {{ $pesanan->jam_tampil }} sampai {{ $pesanan->jam_selesai }}</p>
        </div>
        <a href="{{ $milikSaya ? route('petugas.pesanan-saya') : route('petugas.pesanan-masuk') }}" class="btn btn-teks">Kembali</a>
    </div>

    <div class="kartu kartu-fokus">
        @if($pesanan->status == 'dibatalkan')
            @include('partials.status')
        @else
            @include('partials.level', ['teksLangkah' => $pesanan->status == 'selesai' ? 'Beres' : null])
        @endif

        <dl class="info">
            <dt>Alamat</dt><dd>{{ $pesanan->alamat }}</dd>
            <dt>Catatan</dt><dd>{{ $pesanan->catatan ?: '-' }}</dd>
            <dt>Pelanggan</dt>
            <dd>
                {{ $pesanan->pelanggan->nama ?? '-' }}
                {{-- Nomor HP setelah pesanan diambil --}}
                @if($milikSaya)
                    · <a href="tel:{{ $pesanan->pelanggan->no_hp ?? '' }}">{{ $pesanan->pelanggan->no_hp ?? '-' }}</a>
                @endif
            </dd>
            <dt>Bayaran</dt><dd class="angka">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</dd>
        </dl>

        {{-- Satu aksi utama sesuai status --}}
        @if($pesanan->masihTerbuka())
            <button type="button" class="btn btn-utama btn-penuh" data-buka="dialog-ambil-{{ $pesanan->id }}">Ambil pesanan ini</button>
            @include('petugas.partials.dialog-ambil')
        @elseif($pesanan->status == 'diterima' && $milikSaya && $pesanan->jadwalTiba())
            <form action="{{ route('petugas.pesanan.kerjakan', $pesanan->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-utama btn-penuh">Aku sudah sampai</button>
            </form>
            <p class="sub-baris atas-8 tengah">Tekan begitu kamu tiba di lokasi.</p>
        @elseif($pesanan->status == 'diterima' && $milikSaya)
            <p class="sub-baris tengah">Tombol mulai muncul {{ $pesanan->tanggal->translatedFormat('l, d F') }}.</p>
        @elseif($pesanan->status == 'dikerjakan' && $milikSaya)
            <button type="button" class="btn btn-utama btn-penuh" data-buka="dialog-beres">Tandai beres</button>
            <dialog id="dialog-beres" aria-labelledby="judul-beres">
                <h2 id="judul-beres">Pesanan ini sudah beres?</h2>
                <p>{{ $pesanan->paketLayanan->nama_paket ?? 'Pesanan' }} untuk {{ $pesanan->pelanggan->nama ?? '-' }}.</p>
                <form action="{{ route('petugas.pesanan.selesai', $pesanan->id) }}" method="POST" class="aksi">
                    @csrf
                    <button type="button" class="btn btn-teks" data-tutup>Tidak jadi</button>
                    <button type="submit" class="btn btn-utama btn-kecil">Ya, sudah beres</button>
                </form>
            </dialog>
        @endif
    </div>

    <h2 class="bagian">Pembayaran</h2>
    <div class="daftar">
        <div class="baris">
            @if($pesanan->pembayaran)
                @php
                    $bayar = [
                        'menunggu' => ['s-tunggu', 'Menunggu konfirmasi'],
                        'lunas' => ['s-beres', 'Lunas'],
                        'ditolak' => ['s-batal', 'Ditolak'],
                    ][$pesanan->pembayaran->status] ?? ['s-jalan', $pesanan->pembayaran->status];
                @endphp
                <span>
                    <span class="judul-baris">{{ ucfirst($pesanan->pembayaran->metode) }}</span>
                    <span class="sub-baris">{{ $pesanan->pembayaran->metode == 'tunai' ? 'Dibayar langsung ke petugas' : 'Bukti transfer dicek admin' }}</span>
                </span>
                <span class="status {{ $bayar[0] }}">{{ $bayar[1] }}</span>
            @else
                <span>
                    <span class="judul-baris">Belum dibayar</span>
                    <span class="sub-baris">Pelanggan belum memilih cara bayar.</span>
                </span>
            @endif
        </div>
    </div>

    {{-- Ulasan setelah pesanan beres --}}
    @if($pesanan->status == 'selesai')
        <h2 class="bagian">Ulasan pelanggan</h2>
        <div class="daftar">
            <div class="baris baris-blok">
                @if($pesanan->ulasan)
                    <p><span class="bintang" aria-hidden="true">{{ str_repeat('★', $pesanan->ulasan->rating) }}{{ str_repeat('☆', 5 - $pesanan->ulasan->rating) }}</span> <b>{{ $pesanan->ulasan->rating }}/5</b></p>
                    <p class="atas-4">{{ $pesanan->ulasan->komentar ?: 'Tanpa komentar.' }}</p>
                @else
                    <p class="sub-baris">Pelanggan belum memberi ulasan.</p>
                @endif
            </div>
        </div>
    @endif
@endsection
