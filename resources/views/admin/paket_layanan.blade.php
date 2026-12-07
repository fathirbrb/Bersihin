@extends('layouts.admin')

@section('title', 'Paket')
@section('galat-di-isian', 'ya')

@section('content')
    <div class="kepala">
        <h1>Paket layanan<span class="sr"> - Kelola Paket Layanan</span></h1>
        <p>Harga yang dilihat pelanggan saat pesan.</p>
    </div>

    @if($paketLayanan->isEmpty())
        <div class="kosong">
            <b>Belum ada paket</b>
            <span>Paket layanan akan muncul di sini.</span>
        </div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>Paket</th><th>Durasi</th><th class="kanan">Harga</th><th class="kanan">Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($paketLayanan as $paket)
                        <tr>
                            <td data-label="Paket">
                                <span class="judul-baris">{{ $paket->nama_paket }}</span>
                                <span class="sub-baris">{{ $paket->deskripsi }}</span>
                            </td>
                            <td data-label="Durasi" class="angka">± {{ $paket->estimasi_durasi_jam }} jam</td>
                            <td data-label="Harga" class="kanan harga">Rp{{ number_format($paket->harga, 0, ',', '.') }}</td>
                            <td data-label="">
                                <div class="aksi">
                                    <button type="button" class="btn btn-kedua btn-kecil" data-buka="dialog-paket"
                                        data-paket="{{ json_encode([
                                            'id' => $paket->id,
                                            'nama_paket' => $paket->nama_paket,
                                            'deskripsi' => $paket->deskripsi,
                                            'harga' => (int) $paket->harga,
                                            'estimasi_durasi_jam' => (int) $paket->estimasi_durasi_jam,
                                            'update_url' => route('admin.paket.update', $paket->id)
                                        ]) }}">Ubah</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif


    <div class="kepala-baris judul-bagian">
        <h2 class="bagian">Kode promo</h2>
        <button type="button" class="btn btn-kedua btn-kecil" data-buka="dialog-diskon">Buat kode promo</button>
    </div>

    @if($diskon->isEmpty())
        <div class="kosong kosong-ringkas">
            <b>Belum ada kode promo</b>
            <span>Kode yang kamu buat tampil di sini dan di beranda pelanggan selama masih berlaku.</span>
        </div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>Kode</th><th>Berlaku untuk</th><th>Masa berlaku</th><th class="kanan">Dipakai</th><th>Status</th><th class="kanan">Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($diskon as $item)
                        @php $status = $item->status(); @endphp
                        <tr>
                            <td data-label="Kode">
                                <span class="judul-baris">{{ $item->kode }} · {{ $item->persen }}%</span>
                                <span class="sub-baris">{{ $item->nama }}</span>
                            </td>
                            <td data-label="Berlaku untuk">{{ $item->paket->nama_paket ?? 'Semua paket' }}</td>
                            <td data-label="Masa berlaku" class="angka">{{ $item->tanggal_mulai->translatedFormat('d M') }} sampai {{ $item->tanggal_berakhir->translatedFormat('d M Y') }}</td>
                            <td data-label="Dipakai" class="kanan angka">{{ $item->pesanan_count }}×</td>
                            <td data-label="Status">
                                <span class="status {{ $status === 'Berlaku' ? 's-beres' : ($status === 'Belum mulai' ? 's-tunggu' : 's-netral') }}">{{ $status }}</span>
                            </td>
                            <td data-label="">
                                <form action="{{ route('admin.diskon.destroy', $item->id) }}" method="POST" class="aksi">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-teks btn-kecil bahaya" aria-label="Hapus kode {{ $item->kode }}">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Paket yang gagal disimpan --}}
    @php $gagal = $errors->any() && old('_form') !== 'diskon' ? $paketLayanan->firstWhere('id', (int) old('_paket_id')) : null; @endphp

    <dialog id="dialog-paket" aria-labelledby="judul-paket" @if($gagal) data-langsung-buka @endif>
        <h2 id="judul-paket">Ubah paket</h2>
        <p>Harga baru berlaku untuk pesanan baru.</p>
        <form action="{{ $gagal ? route('admin.paket.update', $gagal->id) : '' }}" method="POST" id="form-paket">
            @csrf
            @method('PUT')
            <input type="hidden" name="_paket_id" value="{{ $gagal?->id }}">
            <div class="isian @error('nama_paket') isian-salah @enderror">
                <label for="nama_paket">Nama paket</label>
                <input type="text" id="nama_paket" name="nama_paket" value="{{ old('nama_paket') }}" required>
                @error('nama_paket') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="isian @error('deskripsi') isian-salah @enderror">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="isian-dua">
                <div class="isian @error('harga') isian-salah @enderror">
                    <label for="harga">Harga (Rp)</label>
                    <input type="number" id="harga" name="harga" value="{{ old('harga') }}" min="0" step="1000" inputmode="numeric" required>
                    @error('harga') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="isian @error('estimasi_durasi_jam') isian-salah @enderror">
                    <label for="estimasi_durasi_jam">Durasi (jam)</label>
                    <input type="number" id="estimasi_durasi_jam" name="estimasi_durasi_jam" value="{{ old('estimasi_durasi_jam') }}" min="1" inputmode="numeric" required>
                    @error('estimasi_durasi_jam') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="aksi">
                <button type="button" class="btn btn-teks" data-tutup>Batal</button>
                <button type="submit" class="btn btn-utama btn-kecil">Simpan</button>
            </div>
        </form>
    </dialog>
    <dialog id="dialog-diskon" aria-labelledby="judul-diskon" @if(old('_form') === 'diskon') data-langsung-buka @endif>
        <h2 id="judul-diskon">Buat kode promo</h2>
        <p>Pelanggan memasukkan kode ini saat bayar. Lewat tanggal berakhir, kode ditolak.</p>
        <form action="{{ route('admin.diskon.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="diskon">
            <div class="isian-dua">
                <div class="isian @error('kode') isian-salah @enderror">
                    <label for="kode">Kode</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode') }}" maxlength="30" autocapitalize="characters" placeholder="Contoh: BERSIH40" required>
                    @error('kode') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="isian @error('persen') isian-salah @enderror">
                    <label for="persen">Potongan (%)</label>
                    <input type="number" id="persen" name="persen" value="{{ old('persen') }}" min="1" max="100" inputmode="numeric" required>
                    @error('persen') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="isian @error('nama') isian-salah @enderror">
                <label for="nama">Nama promo</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="Contoh: Promo akhir tahun" required>
                @error('nama') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="isian @error('paket_layanan_id') isian-salah @enderror">
                <label for="paket_layanan_id">Berlaku untuk</label>
                <select id="paket_layanan_id" name="paket_layanan_id">
                    <option value="">Semua paket</option>
                    @foreach($paketLayanan as $item)
                        <option value="{{ $item->id }}" @selected(old('paket_layanan_id') == $item->id)>{{ $item->nama_paket }}</option>
                    @endforeach
                </select>
                @error('paket_layanan_id') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="isian-dua">
                <div class="isian @error('tanggal_mulai') isian-salah @enderror">
                    <label for="tanggal_mulai">Mulai</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}" required>
                    @error('tanggal_mulai') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="isian @error('tanggal_berakhir') isian-salah @enderror">
                    <label for="tanggal_berakhir">Kedaluwarsa setelah</label>
                    <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir') }}" required>
                    @error('tanggal_berakhir') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="isian">
                <input type="hidden" name="aktif" value="0">
                <label><input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') === '1')> Langsung aktif</label>
            </div>
            <div class="aksi">
                <button type="button" class="btn btn-teks" data-tutup>Batal</button>
                <button type="submit" class="btn btn-utama btn-kecil">Simpan kode</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    // Isi form sesuai paket yang diklik
    const formPaket = document.getElementById('form-paket');
    document.querySelectorAll('[data-paket]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.dataset.paket);
            formPaket.action = p.update_url;
            formPaket.elements['_paket_id'].value = p.id;
            ['nama_paket', 'deskripsi', 'harga', 'estimasi_durasi_jam'].forEach((nama) => {
                formPaket.elements[nama].value = p[nama];
            });
            formPaket.querySelectorAll('.galat').forEach((el) => el.remove());
            formPaket.querySelectorAll('.isian-salah').forEach((el) => el.classList.remove('isian-salah'));
        });
    });

    document.querySelector('dialog[data-langsung-buka]')?.showModal();
</script>
@endpush
