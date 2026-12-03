{{-- Label status berbatang ember --}}
<span class="status {{ $kelasChip ?? $pesanan->kelas_status }}">
    @if($pesanan->langkah > 0)
        <span class="m" aria-hidden="true">@for($i = 1; $i <= 4; $i++)<i class="{{ $i <= $pesanan->langkah ? 'on' : '' }}"></i>@endfor</span>
    @endif
    {{ $pesanan->label_status }}
</span>
