@if($paket->diskonBerlaku())
    <s class="sub-baris">Rp{{ number_format($paket->harga, 0, ',', '.') }}</s>
    Rp{{ number_format($paket->hargaAkhir(), 0, ',', '.') }}
@else
    Rp{{ number_format($paket->harga, 0, ',', '.') }}
@endif
