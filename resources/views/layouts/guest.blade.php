<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'JejakLulusan - Tracer Study')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fira+Code:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="v-guest-top">
    <div class="v-guest-top-in">
        <a href="{{ route('home') }}" class="v-brand-link">
            <img src="{{ asset('assets/logo.svg') }}" alt="JejakLulusan" class="v-logo-mark">
            <span style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;">JejakLulusan</span>
        </a>
        <nav class="v-guest-nav">
            <a href="{{ route('home') }}" class="v-btn v-btn-ghost v-btn-sm">Beranda</a>
            <a href="{{ route('lowongan') }}" class="v-btn v-btn-ghost v-btn-sm">Lowongan</a>
            <button type="button" class="v-theme-btn" data-toggle-theme><span data-theme-label aria-label="Tema terang">☀</span></button>
            @auth
                <a href="{{ route('login') }}" class="v-btn v-btn-primary v-btn-sm">Portal saya</a>
            @else
                <a href="{{ route('register') }}" class="v-btn v-btn-ghost v-btn-sm">Daftar</a>
                <a href="{{ route('login') }}" class="v-btn v-btn-primary v-btn-sm">Masuk</a>
            @endauth
        </nav>
    </div>
</header>

<main class="v-guest-main">
    @yield('content')
</main>

<footer class="v-footer">© 2026 JejakLulusan • Tracer Study Program Studi Pendidikan Ilmu Komputer, Universitas Pendidikan Indonesia</footer>
<div id="jejakToast" class="v-toast"></div>
</body>
</html>
