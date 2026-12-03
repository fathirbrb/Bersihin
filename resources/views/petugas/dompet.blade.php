@extends('layouts.petugas')

@section('title', 'Dompet')

@section('content')
    <div class="kepala">
        <h1>Dompet</h1>
        <p>Potongan sistem {{ $feePersen }}% tiap pesanan selesai</p>
    </div>

    @php $bisaCair = !$adaMenunggu && $petugas->saldo_wallet >= $minPayout; @endphp
    <div class="kartu kartu-fokus">
        <div class="atas">
            <p class="paket">Saldo</p>
            @if($adaMenunggu)
                <span class="status s-tunggu">Pencairan diproses</span>
            @endif
        </div>
        <p class="jam">{{ $petugas->saldoTampil() }}</p>
        <p class="tgl">Minimal cair Rp{{ number_format($minPayout, 0, ',', '.') }}</p>

        @if($bisaCair)
            <form action="{{ route('petugas.dompet.cairkan') }}" method="POST" class="atas-16">
                @csrf
                <button type="submit" class="btn btn-utama btn-penuh">Ajukan pencairan</button>
            </form>
        @elseif(!$adaMenunggu)
            <button type="button" class="btn btn-kedua btn-penuh atas-16" disabled>
                Kurang Rp{{ number_format($minPayout - $petugas->saldo_wallet, 0, ',', '.') }} lagi
            </button>
        @endif
    </div>

    <h2 class="bagian">Riwayat saldo</h2>
    @if($transaksi->isEmpty())
        <div class="kosong kosong-ringkas">
            <b>Belum ada saldo masuk</b>
            <span>Muncul setelah pesanan selesai dan lunas.</span>
        </div>
    @else
        <div class="daftar">
            @foreach($transaksi as $t)
                <div class="baris">
                    <span>
                        @if($t->tipe === 'payout')
                            <span class="judul-baris">Pencairan</span>
                            <span class="sub-baris">{{ $t->created_at->translatedFormat('d M Y') }}</span>
                        @else
                            <span class="judul-baris">#{{ $t->pesanan_id }} {{ $t->pesanan->paketLayanan->nama_paket ?? '-' }}</span>
                            <span class="sub-baris">
                                {{ $t->created_at->translatedFormat('d M Y') }} ·
                                @if($t->tipe === 'potongan')
                                    Tunai Rp{{ number_format($t->jumlah_kotor, 0, ',', '.') }} sudah kamu terima
                                @else
                                    Rp{{ number_format($t->jumlah_kotor, 0, ',', '.') }}, potongan Rp{{ number_format($t->fee_sistem, 0, ',', '.') }}
                                @endif
                            </span>
                        @endif
                    </span>
                    <span class="harga">{{ $t->tipe === 'masuk' ? '+' : '-' }}Rp{{ number_format($t->jumlah_bersih, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if($payouts->isNotEmpty())
        <h2 class="bagian">Pencairan</h2>
        <div class="daftar">
            @foreach($payouts as $p)
                <div class="baris">
                    <span>
                        <span class="judul-baris harga">Rp{{ number_format($p->jumlah, 0, ',', '.') }}</span>
                        <span class="sub-baris">
                            Diajukan {{ $p->created_at->translatedFormat('d M Y') }}
                            @if($p->catatan_admin) · {{ $p->catatan_admin }} @endif
                        </span>
                    </span>
                    @if($p->status === 'selesai')
                        <span class="status s-beres">Cair</span>
                    @elseif($p->status === 'ditolak')
                        <span class="status s-batal">Ditolak</span>
                    @else
                        <span class="status s-tunggu">Menunggu</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection
