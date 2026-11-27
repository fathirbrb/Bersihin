<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Petugas') · Bersihin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bersihin.css') }}">
    @stack('styles')
</head>
<body class="app">
    <header class="bar">
        <div class="bar-isi">
            <a href="{{ route('petugas.dashboard') }}" class="logo">
                @include('petugas.partials.logo', ['ukuran' => 24])
                bersihin
            </a>
            <span class="mode">Petugas</span>
            @php
                $tab = [
                    ['petugas.dashboard', ['petugas.dashboard'], 'Beranda', '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4v-5h-6v5H5a1 1 0 0 1-1-1z"/>'],
                    ['petugas.pesanan-masuk', ['petugas.pesanan-masuk'], 'Pesanan', '<path d="M3 13h5l1.5 3h5l1.5-3h5"/><path d="M5.5 5h13L21 13v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5z"/>'],
                    ['petugas.pesanan-saya', ['petugas.pesanan-saya', 'petugas.pesanan.show'], 'Kerjaanku', '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>'],
                    ['petugas.ulasan', ['petugas.ulasan'], 'Ulasan', '<path d="m12 4 2.4 4.9 5.4.8-3.9 3.8.9 5.4L12 16.4l-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/>'],
                ];
            @endphp
            <nav aria-label="Menu petugas">
                <ul class="tab">
                    @foreach($tab as [$route, $aktif, $label, $ikon])
                        <li>
                            <a href="{{ route($route) }}" @if(request()->routeIs(...$aktif)) class="aktif" aria-current="page" @endif>
                                <span class="ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg></span>{{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <a href="{{ route('petugas.profil') }}" class="avatar" aria-label="Profil {{ Auth::user()->nama }}" @if(request()->routeIs('petugas.profil')) aria-current="page" @endif>
                @if(Auth::user()->foto)
                    <img src="{{ asset('storage/' . Auth::user()->foto) }}" alt="{{ Auth::user()->nama }}">
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.5"/><path d="M5 19.5a7 7 0 0 1 14 0"/></svg>
                @endif
            </a>
        </div>
    </header>

    <main>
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
