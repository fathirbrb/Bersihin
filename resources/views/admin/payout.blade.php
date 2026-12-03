@extends('layouts.admin')

@section('title', 'Payout')

@section('content')
    <div class="kepala">
        <h1>Payout petugas</h1>
        <p>{{ $payoutMenungguCount }} pengajuan menunggu diproses (minimum Rp{{ number_format($minPayout, 0, ',', '.') }})</p>
    </div>

    @if($payouts->isEmpty())
        <div class="kosong">
            <b>Belum ada pengajuan payout</b>
            <span>Pengajuan pencairan dari petugas muncul di sini.</span>
        </div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Petugas</th>
                        <th class="kanan">Saldo saat ini</th>
                        <th class="kanan">Jumlah payout</th>
                        <th>Diajukan</th>
                        <th>Status</th>
                        <th class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payouts as $item)
                        <tr @if($item->status === 'menunggu') class="sorot" @endif>
                            <td data-label="Petugas">
                                <span class="judul-baris">{{ $item->petugas->nama ?? '-' }}</span>
                                <span class="sub-baris">{{ $item->petugas->no_hp ?? '-' }}</span>
                            </td>
                            <td data-label="Saldo saat ini" class="kanan harga">Rp{{ number_format($item->petugas->saldo_wallet ?? 0, 0, ',', '.') }}</td>
                            <td data-label="Jumlah payout" class="kanan harga">Rp{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                            <td data-label="Diajukan" class="angka">{{ $item->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="Status">
                                @if($item->status === 'menunggu')
                                    <span class="status s-tunggu">Menunggu</span>
                                @elseif($item->status === 'selesai')
                                    <span class="status s-beres">Selesai</span>
                                @else
                                    <span class="status s-batal">Ditolak</span>
                                @endif
                            </td>
                            <td data-label="">
                                @if($item->status === 'menunggu')
                                    <form action="{{ route('admin.payout.proses', $item->id) }}" method="POST" class="aksi">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" name="status" value="ditolak" class="btn btn-teks bahaya">Tolak</button>
                                        <button type="submit" name="status" value="selesai" class="btn btn-utama btn-kecil">Cairkan</button>
                                    </form>
                                @else
                                    <span class="sub-baris">{{ $item->diproses_pada ? $item->diproses_pada->translatedFormat('d M Y') : '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
