@extends('layouts.petugas')

@section('title', 'Wallet')

@section('content')
    <div class="kepala kepala-baris">
        <div>
            <h1>Wallet</h1>
            <p>Potongan sistem {{ $feePersen }}% per layanan selesai. Pencairan diproses admin.</p>
        </div>
        <a href="{{ route('petugas.dashboard') }}" class="btn btn-teks">Kembali</a>
    </div>

    <div class="kartu kartu-fokus">
        <div class="atas">
            <p class="paket">Saldo tersimpan</p>
            @if($adaMenunggu)
                <span class="status s-tunggu">Payout menunggu</span>
            @elseif($petugas->saldo_wallet >= $minPayout)
                <span class="status s-beres">Siap payout</span>
            @else
                <span class="status s-netral">Belum cukup</span>
            @endif
        </div>
        <p class="jam angka">{{ $petugas->saldoTampil() }}</p>
        <p class="sub-baris">Minimum payout Rp{{ number_format($minPayout, 0, ',', '.') }}</p>

        @if(!$adaMenunggu)
            <div class="aksi">
                @if($petugas->saldo_wallet >= $minPayout)
                    <form action="{{ route('petugas.wallet.payout') }}" method="POST" class="btn-penuh">
                        @csrf
                        <button type="submit" class="btn btn-utama btn-penuh">Ajukan payout ke admin</button>
                    </form>
                @else
                    <button type="button" class="btn btn-kedua btn-penuh" disabled>
                        Kurang Rp{{ number_format($minPayout - $petugas->saldo_wallet, 0, ',', '.') }} lagi untuk payout
                    </button>
                @endif
            </div>
        @endif
    </div>

    <h2 class="bagian">Riwayat payout</h2>
    @if($payouts->isEmpty())
        <div class="kosong">
            <b>Belum ada pengajuan payout</b>
            <span>Pengajuan pencairan muncul di sini.</span>
        </div>
    @else
        <div class="daftar">
            @foreach($payouts as $p)
                <div class="baris">
                    <span>
                        <span class="judul-baris angka">Rp{{ number_format($p->jumlah, 0, ',', '.') }}</span>
                        <span class="sub-baris">
                            {{ $p->created_at->translatedFormat('d M Y, H.i') }}
                            @if($p->catatan_admin) · {{ $p->catatan_admin }} @endif
                        </span>
                    </span>
                    @if($p->status === 'selesai')
                        <span class="status s-beres">Selesai</span>
                    @elseif($p->status === 'ditolak')
                        <span class="status s-batal">Ditolak</span>
                    @else
                        <span class="status s-tunggu">Menunggu</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="bagian">Riwayat transaksi</h2>
    @if($transaksi->isEmpty())
        <div class="kosong">
            <b>Belum ada transaksi</b>
            <span>Pendapatan dari pesanan selesai dan lunas masuk ke sini.</span>
        </div>
    @else
        <div class="daftar">
            @foreach($transaksi as $t)
                <div class="baris">
                    <span>
                        <span class="judul-baris">{{ $t->keterangan ?: ucfirst($t->tipe) }}</span>
                        <span class="sub-baris">
                            {{ $t->created_at->translatedFormat('d M Y, H.i') }}
                            @if($t->tipe === 'masuk')
                                · Kotor Rp{{ number_format($t->jumlah_kotor, 0, ',', '.') }} · Fee Rp{{ number_format($t->fee_sistem, 0, ',', '.') }}
                            @elseif($t->tipe === 'potongan')
                                · Tunai Rp{{ number_format($t->jumlah_kotor, 0, ',', '.') }} sudah kamu terima
                            @endif
                        </span>
                    </span>
                    <span class="harga">
                        {{ $t->tipe === 'masuk' ? '+' : '-' }}Rp{{ number_format($t->jumlah_bersih, 0, ',', '.') }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
