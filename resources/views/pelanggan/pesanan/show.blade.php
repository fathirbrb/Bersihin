@extends('layouts.pelanggan')

@section('title', 'Detail Pesanan')

@section('content')
<a href="{{ route('pelanggan.pesanan.index') }}" class="kembali">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
    Pesananku
</a>

@php
    $bank = config('bersihin.bank');
    $rekeningSiap = filled($bank['nama']) && filled($bank['nomor']) && filled($bank['atas_nama']);
@endphp

<div class="kepala">
    <h1>{{ $pesanan->paketLayanan->nama_paket ?? 'Pesanan' }}</h1>
    <p class="angka">{{ $pesanan->tanggal->translatedFormat('l, d F') }} · {{ $pesanan->jam_tampil }} sampai {{ $pesanan->jam_selesai }}</p>
</div>

<div class="dua-kolom">
    <section>
        <h2 class="bagian">Pesanan</h2>
        <div class="kartu {{ $pesanan->status !== 'dibatalkan' ? 'kartu-fokus' : '' }}">
            @if($pesanan->status === 'dibatalkan')
                @include('partials.status')
            @else
                @include('partials.level')
            @endif

            <dl class="info">
                <dt>Alamat</dt>
                <dd>{{ $pesanan->alamat }}</dd>
                <dt>Catatan</dt>
                <dd>{{ $pesanan->catatan ?: '-' }}</dd>
                <dt>Petugas</dt>
                @if($pesanan->petugas)
                    <dd>{{ $pesanan->petugas->nama }} @if($pesanan->petugas->no_hp) · <a href="tel:{{ $pesanan->petugas->no_hp }}">{{ $pesanan->petugas->no_hp }}</a>@endif</dd>
                @else
                    <dd>Belum ada</dd>
                @endif
                @if($pesanan->potongan > 0)
                    <dt>Harga paket</dt>
                    <dd class="angka">Rp{{ number_format($pesanan->harga_awal, 0, ',', '.') }}</dd>
                    <dt>Promo{{ $pesanan->diskon ? ' ' . $pesanan->diskon->kode : '' }}</dt>
                    <dd class="angka">-Rp{{ number_format($pesanan->potongan, 0, ',', '.') }}</dd>
                @endif
                <dt>Harga</dt>
                <dd class="angka">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</dd>
            </dl>
        </div>

        @if($pesanan->status === 'menunggu')
            @if($pesanan->jadwalLewat())
                <div class="pesan pesan-tunggu atas-12" role="status">Jadwalnya sudah lewat. Batalkan lalu pesan lagi.</div>
            @endif
            <button type="button" class="btn btn-teks bahaya atas-8 rata-kiri" data-buka="dialog-batal">Batalkan pesanan</button>
        @elseif($pesanan->status === 'dibatalkan')
            <a href="{{ route('pelanggan.pesanan.create', ['paket' => $pesanan->paket_layanan_id]) }}" class="btn btn-kedua atas-16">Pesan lagi</a>
        @endif
    </section>

    @if($pesanan->status !== 'dibatalkan')
        <section>
            <h2 class="bagian" id="bayar">Pembayaran</h2>

            @if($pesanan->pembayaran)
                <div class="daftar">
                    <div class="baris">
                        <span>
                            <span class="judul-baris kapital">{{ $pesanan->pembayaran->metode }}</span>
                            <span class="sub-baris">
                                Status: {{ ucfirst($pesanan->pembayaran->status) }}
                                @if($pesanan->pembayaran->bukti_bayar)
                                    · <a href="{{ route('bukti-bayar', $pesanan->pembayaran->id) }}" target="_blank">Bukti Pembayaran</a>
                                @endif
                            </span>
                        </span>
                        @if($pesanan->pembayaran->status === 'lunas')
                            <span class="status s-beres">Lunas</span>
                        @elseif($pesanan->pembayaran->status === 'ditolak')
                            <span class="status s-batal">Ditolak</span>
                        @else
                            <span class="status s-tunggu">Menunggu</span>
                        @endif
                    </div>
                </div>
            @endif

            @if(! $pesanan->pembayaran || $pesanan->pembayaran->status === 'ditolak')
                <div class="kartu {{ $pesanan->pembayaran ? 'atas-12' : '' }}">
                    @if($pesanan->diskon)
                        <form action="{{ route('pelanggan.promo.lepas', $pesanan->id) }}" method="POST" class="baris baris-tipis bawah-12">
                            @csrf
                            @method('DELETE')
                            <span>
                                <span class="judul-baris">Kode {{ $pesanan->diskon->kode }} dipakai</span>
                                <span class="sub-baris">Hemat Rp{{ number_format($pesanan->potongan, 0, ',', '.') }}, berlaku sampai {{ $pesanan->diskon->tanggal_berakhir->translatedFormat('d F Y') }}</span>
                            </span>
                            <button type="submit" class="btn btn-teks btn-kecil">Lepas</button>
                        </form>
                    @endif

                    @foreach($promoTersedia as $promo)
                        <form action="{{ route('pelanggan.promo.pakai', $pesanan->id) }}" method="POST" class="baris baris-tipis bawah-12">
                            @csrf
                            <input type="hidden" name="kode" value="{{ $promo->kode }}">
                            <span>
                                <span class="judul-baris">{{ $promo->kode }} · hemat {{ $promo->persen }}%</span>
                                <span class="sub-baris">{{ $promo->nama }}, sampai {{ $promo->tanggal_berakhir->translatedFormat('d F Y') }}</span>
                            </span>
                            <button type="submit" class="btn btn-kedua btn-kecil">{{ $pesanan->diskon ? 'Ganti' : 'Pakai' }}</button>
                        </form>
                    @endforeach

                    <form action="{{ route('pelanggan.promo.pakai', $pesanan->id) }}" method="POST" class="isian bawah-12 @error('kode', 'promo') isian-salah @enderror">
                        @csrf
                        <label for="kode-promo">Punya kode promo lain?</label>
                        <div class="sejajar-isian">
                            <input type="text" id="kode-promo" name="kode" value="{{ old('kode') }}" maxlength="30" autocapitalize="characters" placeholder="Masukkan kode" required>
                            <button type="submit" class="btn btn-kedua btn-kecil">Pakai</button>
                        </div>
                        @error('kode', 'promo') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </form>

                    <form action="{{ route('pelanggan.pembayaran.store', $pesanan->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @if($pesanan->pembayaran)
                            <p class="sub-baris bawah-12">Pembayaran sebelumnya ditolak. Kirim ulang dengan bukti yang benar.</p>
                        @endif
                        <p class="sub-baris bawah-12">Total yang harus dibayar: <b class="tegas">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</b></p>
                        <fieldset class="pilihan isian">
                            <legend class="sr">Cara bayar</legend>
                            <div class="segmen">
                                <label class="opsi">
                                    <input type="radio" name="metode" value="transfer" checked> Transfer
                                </label>
                                <label class="opsi">
                                    <input type="radio" name="metode" value="tunai"> Tunai
                                </label>
                            </div>
                        </fieldset>

                        <div class="isian" id="isian-bukti">
                            @if($rekeningSiap)
                                <p class="sub-baris">Rekening: <b class="tegas">{{ $bank['nama'] }} {{ $bank['nomor'] }} a.n. {{ $bank['atas_nama'] }}</b></p>
                            @else
                                <p class="sub-baris">Rekening belum diatur, hubungi admin.</p>
                            @endif
                            <p class="judul-isian">Upload Bukti Pembayaran</p>
                            <div class="berkas">
                                <label class="btn btn-kedua btn-kecil pilih-berkas">
                                    Pilih foto
                                    <input type="file" id="bukti_bayar" name="bukti_bayar" accept="image/jpeg,image/png" aria-describedby="nama-bukti">
                                </label>
                                <span class="sub-baris" id="nama-bukti">JPG atau PNG, maks. 2 MB</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-utama btn-penuh">Kirim Pembayaran</button>
                    </form>
                </div>
            @endif

            @if($pesanan->status === 'selesai')
                <h2 class="bagian">Ulasan</h2>
                @if($pesanan->ulasan)
                    <div class="kartu">
                        <div class="atas">
                            <span class="status s-beres">Rating {{ $pesanan->ulasan->rating }}/5</span>
                        </div>
                        @if($pesanan->ulasan->komentar)
                            <p class="atas-12">{{ $pesanan->ulasan->komentar }}</p>
                        @endif
                    </div>
                @else
                    <div class="daftar">
                        <div class="baris">
                            <span class="judul-baris">Belum diulas</span>
                            <a href="{{ route('pelanggan.ulasan.create', $pesanan->id) }}" class="btn btn-kedua btn-kecil">Kasih ulasan</a>
                        </div>
                    </div>
                @endif
            @endif
        </section>
    @endif
</div>

@if($pesanan->status === 'menunggu')
    <dialog id="dialog-batal" aria-labelledby="judul-batal">
        <h2 id="judul-batal">Batalkan pesanan ini?</h2>
        <p>Pesanan yang dibatalkan tidak bisa dikembalikan.</p>
        <form action="{{ route('pelanggan.pesanan.batalkan', $pesanan->id) }}" method="POST" class="aksi">
            @csrf
            <button type="button" class="btn btn-teks" data-tutup>Tidak jadi</button>
            <button type="submit" class="btn btn-bahaya btn-kecil">Ya, batalkan</button>
        </form>
    </dialog>
@endif

@push('scripts')
<script>
    // Isian bukti hanya untuk transfer
    const isianBukti = document.getElementById('isian-bukti');
    const aturBukti = () => {
        isianBukti.hidden = document.querySelector('input[name=metode]:checked').value === 'tunai';
    };
    document.querySelectorAll('input[name=metode]').forEach((r) => r.addEventListener('change', aturBukti));
    if (isianBukti) aturBukti();

    document.getElementById('bukti_bayar')?.addEventListener('change', (e) => {
        const berkas = e.target.files[0];
        if (berkas) document.getElementById('nama-bukti').textContent = berkas.name;
    });
</script>
@endpush
@endsection
