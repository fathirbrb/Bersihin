{{-- Konfirmasi sebelum ambil pesanan --}}
<dialog id="dialog-ambil-{{ $pesanan->id }}" aria-labelledby="judul-ambil-{{ $pesanan->id }}">
    <h2 id="judul-ambil-{{ $pesanan->id }}">Ambil pesanan ini?</h2>
    <p>{{ $pesanan->paketLayanan->nama_paket ?? 'Pesanan' }}, {{ $pesanan->tanggal->translatedFormat('l, d F') }} jam {{ $pesanan->jam_tampil }}.</p>
    <form action="{{ route('petugas.pesanan.terima', $pesanan->id) }}" method="POST" class="aksi">
        @csrf
        <button type="button" class="btn btn-teks" data-tutup>Tidak jadi</button>
        <button type="submit" class="btn btn-utama btn-kecil">Ya, ambil</button>
    </form>
</dialog>
