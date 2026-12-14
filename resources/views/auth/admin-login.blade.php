<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Akses Staf - JejakLulusan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fira+Code:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="v-login-page">
    <header class="v-login-topbar">
        <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            <img src="{{ asset('assets/logo.svg') }}" alt="JejakLulusan" class="v-logo-mark">
            <span style="font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;color:var(--v-text);white-space:nowrap;">JejakLulusan</span>
        </div>
        <button type="button" class="v-theme-btn" data-toggle-theme><span data-theme-label aria-label="Ganti tema">☀</span></button>
    </header>

    <form action="{{ route('admin.login.submit') }}" method="POST" class="v-login-card" autocomplete="off">
        @csrf
        <div class="v-card-strip"><span>Akses Khusus Staf Prodi</span></div>

        <div class="v-card-body" style="display:flex;flex-direction:column;gap:18px;">
            <div>
                <h1 class="v-h2">Masuk sebagai admin</h1>
                <p class="v-sub" style="margin-top:6px;">Halaman ini khusus staf prodi dan tidak ditautkan dari situs publik.</p>
            </div>

            @if (session('login_error'))
                <div class="v-alert v-alert-err" style="padding:12px 14px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.5px;color:var(--status-crit-text);">AKSES DITOLAK</div>
                        <div style="font-size:12px;color:var(--v-text);margin-top:2px;">{{ session('login_error') }}</div>
                    </div>
                </div>
            @endif
            @if ($errors->any() && !session('login_error'))
                <div class="v-alert v-alert-err" style="padding:12px 14px;"><div style="font-size:12px;">{{ $errors->first() }}</div></div>
            @endif

            <div class="v-field">
                <label class="v-label" for="nomor_induk">Username admin</label>
                <input id="nomor_induk" name="nomor_induk" type="text" class="v-input font-mono" value="{{ old('nomor_induk') }}" required autofocus>
            </div>
            <div class="v-field">
                <label class="v-label" for="passwordField">Password</label>
                <div style="position:relative;display:flex;align-items:center;">
                    <input id="passwordField" name="password" type="password" class="v-input" style="padding-right:92px;" required>
                    <button type="button" data-toggle-password="passwordField" style="position:absolute;right:14px;background:none;border:none;font-size:12px;font-weight:500;color:var(--v-text-sec);cursor:pointer;">Tampilkan</button>
                </div>
            </div>
            @if ($butuhKunci)
                <div class="v-field">
                    <label class="v-label" for="kunci_akses">Kunci akses</label>
                    <input id="kunci_akses" name="kunci_akses" type="password" class="v-input" required>
                </div>
            @endif

            <button type="submit" class="v-btn v-btn-primary" style="width:100%;">Masuk</button>
        </div>
    </form>

    <div class="v-login-footer" tabindex="0">© 2026 JejakLulusan • Pendidikan Ilmu Komputer, Universitas Pendidikan Indonesia</div>
</div>
</body>
</html>
