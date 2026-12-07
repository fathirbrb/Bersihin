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
                                    <button class="btn btn-kedua btn-kecil" data-buka="dialog-diskon">
                                        Promo
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Paket yang gagal disimpan --}}
    @php $gagal = $errors->any() ? $paketLayanan->firstWhere('id', (int) old('_paket_id')) : null; @endphp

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
    <dialog id="dialog-diskon" aria-labelledby="judul-diskon" @if($errors->any()) data-langsung-buka @endif>
        <h2 id="judul-diskon">Buat diskon</h2>
        <p>Diskon tesssssss.</p>
        <form action="{{ route('admin.diskon.store') }}" method="POST">
            @csrf
            <div class="isian @error('nama') isian-salah @enderror">
                <label for="nama">Nama diskon</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required>
                @error('nama') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="isian-dua">
                <div class="isian @error('persen') isian-salah @enderror">
                    <label for="persen">Persen (%)</label>
                    <input type="number" id="persen" name="persen" value="{{ old('persen') }}" min="0" max="100" inputmode="numeric" required>
                    @error('persen') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="isian @error('paket_layanan_id') isian-salah @enderror">
                    <label for="paket_layanan_id">Paket</label>
                    <select id="paket_layanan_id" name="paket_layanan_id">
                        <option value="">Semua paket</option>
                        @foreach(\App\Models\PaketLayanan::orderBy('nama_paket')->get() as $item)
                        <option value="{{ $item->id }}" @selected(old('paket_layanan_id') == $item->id)>{{ $item->nama_paket }}</option>
                        @endforeach
                    </select>
                    @error('paket_layanan_id') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="isian-dua">
                <div class="isian @error('tanggal_mulai') isian-salah @enderror">
                    <label for="tanggal_mulai">Tanggal mulai</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required>
                    @error('tanggal_mulai') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="isian @error('tanggal_berakhir') isian-salah @enderror">
                    <label for="tanggal_berakhir">Tanggal berakhir</label>
                    <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" value="{{ old('tanggal_berakhir') }}" required>
                    @error('tanggal_berakhir') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="isian">
                <label><input type="checkbox" name="aktif" value="1" @checked(old('aktif', true))> Aktif</label>
            </div>
            <div class="aksi">
                <button type="button" class="btn btn-teks" data-tutup>Batal</button>
                <button type="submit" class="btn btn-utama btn-kecil">Simpan</button>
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
