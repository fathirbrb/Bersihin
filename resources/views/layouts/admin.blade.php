<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') · Bersihin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bersihin.css') }}">
    @stack('styles')
</head>
<body class="admin">
    <header class="bar">
        <div class="bar-isi">
            <a href="{{ route('admin.beranda') }}" class="logo">
                <svg width="24" height="24" viewBox="0 0 26 26" aria-hidden="true"><path d="M6 6.5a7 5 0 0 1 14 0" fill="none" stroke="#2453D8" stroke-width="2"/><path d="M3.5 9h19l-2.2 13.2a2 2 0 0 1-2 1.8H7.7a2 2 0 0 1-2-1.8z" fill="#EAF0FF" stroke="#2453D8" stroke-width="2" stroke-linejoin="round"/><path d="M5.2 15.5h15.6l-1.1 6.6a1 1 0 0 1-1 .9H7.3a1 1 0 0 1-1-.9z" fill="#2453D8"/></svg>
                bersihin
            </a>
            <span class="mode">Admin</span>
            <nav aria-label="Menu admin">
                <ul class="menu">
                    <li><a href="{{ route('admin.beranda') }}" class="{{ request()->routeIs('admin.beranda') ? 'aktif' : '' }}" @if(request()->routeIs('admin.beranda')) aria-current="page" @endif>Beranda</a></li>
                    <li><a href="{{ route('admin.petugas.index') }}" class="{{ request()->routeIs('admin.petugas.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.petugas.*')) aria-current="page" @endif>Petugas</a></li>
                    <li><a href="{{ route('admin.paket.index') }}" class="{{ request()->routeIs('admin.paket.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.paket.*')) aria-current="page" @endif>Paket</a></li>
                    <li><a href="{{ route('admin.pesanan.index') }}" class="{{ request()->routeIs('admin.pesanan.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.pesanan.*')) aria-current="page" @endif>Pesanan</a></li>
                    <li><a href="{{ route('admin.pembayaran.index') }}" class="{{ request()->routeIs('admin.pembayaran.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.pembayaran.*')) aria-current="page" @endif>Pembayaran</a></li>
                    <li><a href="{{ route('admin.payout.index') }}" class="{{ request()->routeIs('admin.payout.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.payout.*')) aria-current="page" @endif>Payout</a></li>
                    <li><a href="{{ route('admin.pengguna.index') }}" class="{{ request()->routeIs('admin.pengguna.*') ? 'aktif' : '' }}" @if(request()->routeIs('admin.pengguna.*')) aria-current="page" @endif>Pengguna</a></li>
                </ul>
            </nav>
            <a href="{{ route('admin.profil') }}" class="avatar" @if(request()->routeIs('admin.profil*')) aria-current="page" @endif aria-label="Profil {{ Auth::user()->nama ?? 'Admin' }}">
                @if(Auth::user()?->foto)
                    <img src="{{ asset('storage/' . Auth::user()->foto) }}" alt="Foto {{ Auth::user()->nama }}">
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.5"/><path d="M5 19.5a7 7 0 0 1 14 0"/></svg>
                @endif
            </a>
        </div>
    </header>

    <main class="lebar">
        @if(session('success'))
            <div class="pesan pesan-ok" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="pesan pesan-salah" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any() && !View::hasSection('tanpa_galat_atas'))
            <div class="pesan pesan-salah" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
