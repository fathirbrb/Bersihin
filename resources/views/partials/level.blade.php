{{-- Progres pesanan seperti air di ember --}}
<div class="level">
    <div class="tabung" role="progressbar" aria-valuemin="0" aria-valuemax="4" aria-valuenow="{{ $pesanan->langkah }}" aria-label="Progres pesanan"><span style="width: {{ $pesanan->persen }}%"></span></div>
    <div class="label"><b>{{ $teksLangkah ?? $pesanan->label_langkah }}</b><span>{{ $pesanan->langkah > 0 ? 'Langkah ' . $pesanan->langkah . ' dari 4' : '' }}</span></div>
</div>
