@if(session('success'))
    <div class="pesan pesan-ok" role="status">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="pesan pesan-salah" role="alert">{{ session('error') }}</div>
@endif
{{-- Dilewati bila galat tampil di isian --}}
@if($errors->any() && ! View::hasSection('galat-di-isian'))
    <div class="pesan pesan-salah" role="alert">{{ $errors->first() }}</div>
@endif
