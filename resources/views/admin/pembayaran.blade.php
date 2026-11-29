@extends('layouts.admin')

@section('title', 'Pembayaran')

@section('content')
    <div class="kepala">
        <h1>Pembayaran<span class="sr"> - Konfirmasi Pembayaran</span></h1>
        @if($pembayaranMenungguCount > 0)
            <p>{{ $pembayaranMenungguCount }} menunggu konfirmasi</p>
        @else
            <p>Semua sudah dikonfirmasi</p>
        @endif
    </div>

    @if($pembayaran->isEmpty())
        <div class="kosong">
            <b>Belum ada pembayaran</b>
            <span>Pembayaran pelanggan muncul di sini.</span>
        </div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th>Bukti</th><th class="kanan">Jumlah</th><th>Status</th><th class="kanan">Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($pembayaran as $item)
                        <tr @if($item->status === 'menunggu') class="sorot" @endif>
                            <td data-label="Pesanan">
                                <span class="judul-baris">#{{ $item->pesanan_id }} {{ $item->pesanan->paketLayanan->nama_paket ?? '-' }}</span>
                                <span class="sub-baris">
                                    {{ $item->pesanan->tanggal->translatedFormat('d M') }} · {{ $item->pesanan->jam_tampil }}
                                </span>
                            </td>
                            <td data-label="Pelanggan">{{ $item->pesanan->pelanggan->nama ?? '-' }}</td>
                            <td data-label="Metode" class="kapital">{{ $item->metode }}</td>
                            <td data-label="Bukti">
                                @if($item->bukti_bayar)
                                    <button type="button" class="btn btn-teks rata-kiri" data-buka="dialog-bukti"
                                        data-bukti="{{ route('bukti-bayar', $item->id) }}"
                                        data-pesanan="#{{ $item->pesanan_id }}"
                                        data-pelanggan="{{ $item->pesanan->pelanggan->nama ?? '-' }}"
                                        data-total="Rp{{ number_format($item->pesanan->total_harga ?? 0, 0, ',', '.') }}">Lihat bukti</button>
                                @else
                                    <span class="redup">{{ $item->metode === 'tunai' ? 'Dibayar di lokasi' : '-' }}</span>
                                @endif
                            </td>
                            <td data-label="Jumlah" class="kanan harga">Rp{{ number_format($item->pesanan->total_harga ?? 0, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @if($item->status === 'menunggu')
                                    <span class="status s-tunggu">Menunggu</span>
                                @elseif($item->status === 'lunas')
                                    <span class="status s-beres">Lunas</span>
                                @else
                                    <span class="status s-batal">Ditolak</span>
                                @endif
                            </td>
                            <td data-label="">
                                @if($item->status === 'menunggu')
                                    <form action="{{ route('admin.pembayaran.status', $item->id) }}" method="POST" class="aksi">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" name="status" value="ditolak" class="btn btn-teks bahaya">Tolak</button>
                                        <button type="submit" name="status" value="lunas" class="btn btn-utama btn-kecil">Lunas</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <dialog id="dialog-bukti" aria-labelledby="judul-bukti">
        <h2 id="judul-bukti">Bukti transfer <span id="bukti-pesanan"></span></h2>
        <p><span id="bukti-pelanggan"></span> · <span id="bukti-total"></span></p>
        <div class="bukti-wadah">
            <img id="bukti-img" src="" alt="Bukti transfer" hidden>
            <span id="bukti-kosong" hidden>[Foto bukti transfer tidak tersedia]</span>
        </div>
        <div class="aksi"><button type="button" class="btn btn-kedua btn-kecil" data-tutup>Tutup</button></div>
    </dialog>
@endsection

@push('scripts')
<script>
    // Isi dialog sesuai baris yang diklik
    document.querySelectorAll('[data-bukti]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const img = document.getElementById('bukti-img');
            document.getElementById('bukti-pesanan').textContent = btn.dataset.pesanan;
            document.getElementById('bukti-pelanggan').textContent = btn.dataset.pelanggan;
            document.getElementById('bukti-total').textContent = btn.dataset.total;
            img.src = btn.dataset.bukti;
            img.hidden = false;
            document.getElementById('bukti-kosong').hidden = true;
        });
    });

    // Teks pengganti bila foto hilang
    document.getElementById('bukti-img').addEventListener('error', (e) => {
        if (!e.target.getAttribute('src')) return;
        e.target.hidden = true;
        document.getElementById('bukti-kosong').hidden = false;
    });
</script>
@endpush
