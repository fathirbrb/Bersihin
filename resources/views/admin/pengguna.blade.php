@extends('layouts.admin')

@section('title', 'Pengguna')

@section('content')
    <div class="kepala">
        <h1>Pengguna</h1>
        <p>{{ $users->count() }} terdaftar, {{ $nonaktifCount }} nonaktif (otomatis setelah 30 hari tidak aktif)</p>
    </div>

    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Terakhir aktif</th>
                    <th>Status akun</th>
                    <th class="kanan">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $item)
                    <tr @if($item->status_akun === 'nonaktif') class="sorot" @endif>
                        <td data-label="Nama"><span class="judul-baris">{{ $item->nama }}</span></td>
                        <td data-label="Email">{{ $item->email }}</td>
                        <td data-label="Peran">{{ ucfirst($item->role) }}</td>
                        <td data-label="Terakhir aktif" class="angka">{{ ($item->terakhir_aktif_pada ?? $item->created_at)?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td data-label="Status akun">
                            @if($item->status_akun === 'aktif')
                                <span class="status s-beres">Aktif</span>
                            @else
                                <span class="status s-batal">Nonaktif</span>
                            @endif
                        </td>
                        <td data-label="">
                            @if($item->id !== Auth::id())
                                <form action="{{ route('admin.pengguna.status', $item->id) }}" method="POST" class="aksi">
                                    @csrf
                                    @method('PUT')
                                    @if($item->status_akun === 'nonaktif')
                                        <button type="submit" name="status_akun" value="aktif" class="btn btn-utama btn-kecil">Aktifkan</button>
                                    @else
                                        <button type="submit" name="status_akun" value="nonaktif" class="btn btn-teks bahaya">Nonaktifkan</button>
                                    @endif
                                </form>
                            @else
                                <span class="sub-baris">Akun sendiri</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
