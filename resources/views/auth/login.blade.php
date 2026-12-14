<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - JejakLulusan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fira+Code:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="v-login-page">
    <header class="v-login-topbar">
        <a href="{{ route('home') }}" style="display:flex;align-items:center;gap:12px;min-width:0;">
            <img src="{{ asset('assets/logo.svg') }}" alt="JejakLulusan" class="v-logo-mark">
            <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                <span style="font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;color:var(--v-text);white-space:nowrap;">JejakLulusan</span>
                <span class="v-login-brand-sub" style="font-size:14px;color:var(--v-text-sec);white-space:nowrap;">• Tracer Study Alumni</span>
            </div>
        </a>
        <button type="button" class="v-theme-btn" data-toggle-theme><span data-theme-label aria-label="Tema terang">☀</span></button>
    </header>

    <form action="{{ route('login.submit') }}" method="POST" class="v-login-card">
        @csrf
        <div class="v-card-strip"><span>Masuk ke JejakLulusan</span></div>

        <div class="v-card-body" style="display:flex;flex-direction:column;gap:18px;">
            <div>
                <h1 class="v-h2">Masuk ke akun Anda</h1>
                <p class="v-sub" style="margin-top:6px;">Alumni masuk dengan NIM. Dosen memakai NIP yang diberikan staf prodi.</p>
            </div>

            @if (session('login_error') || $errors->any())
                <div class="v-alert v-alert-err" style="padding:12px 14px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.5px;color:var(--status-crit-text);">LOGIN GAGAL</div>
                        <div style="font-size:12px;color:var(--v-text);margin-top:2px;">{{ session('login_error') ?: $errors->first() }}</div>
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div class="v-subbox" style="background:var(--status-acc-bg);border-color:var(--v-sage);font-size:12px;color:var(--status-acc-text);font-weight:500;">✓ {{ session('success') }}</div>
            @endif

            @if (isset($sesiAktif) && $sesiAktif->isNotEmpty())
                <div class="v-subbox" style="padding:10px 12px;display:flex;flex-direction:column;gap:8px;">
                    <div style="font-size:12px;color:var(--v-text-sec);">Portal aktif di browser ini (bisa langsung dibuka atau masuk akun lain):</div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        @foreach ($sesiAktif as $s)
                            <a href="{{ $s->url }}" class="v-btn v-btn-secondary v-btn-sm">{{ $s->label }}: {{ $s->nama }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="v-field">
                <label class="v-label" for="nomor_induk">NIM / NIP</label>
                <input id="nomor_induk" name="nomor_induk" type="text" class="v-input font-mono" placeholder="Masukkan NIM atau NIP" value="{{ old('nomor_induk') }}" required autofocus>
            </div>

            <div class="v-field">
                <label class="v-label" for="passwordField">Password</label>
                <div style="position:relative;display:flex;align-items:center;">
                    <input id="passwordField" name="password" type="password" class="v-input" style="padding-right:92px;" placeholder="Masukkan kata sandi" required>
                    <button type="button" data-toggle-password="passwordField" style="position:absolute;right:14px;background:none;border:none;font-size:12px;font-weight:500;color:var(--v-text-sec);cursor:pointer;">Tampilkan</button>
                </div>
            </div>

            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--v-text-sec);"><input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini</label>

            <button type="submit" class="v-btn v-btn-primary" style="width:100%;">Masuk</button>

            <div class="v-subbox" style="text-align:center;font-size:12px;color:var(--v-text-sec);line-height:1.6;">
                Alumni dan belum punya akun? <a href="{{ route('register') }}" style="color:var(--v-navy);font-weight:600;">Daftar sekarang</a><br>
                Lupa password? Hubungi staf prodi.
            </div>

            @if ($demoLogin)
                <div>
                    <div style="font-size:11px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);margin-bottom:8px;text-align:center;">AKSES PENGUNJUNG</div>
                    <a href="{{ route('login.demo', 'tamu') }}" class="v-btn v-btn-ghost v-btn-sm" style="width:100%;">Mode Tamu</a>
                </div>
            @endif
        </div>
    </form>

    <div class="v-login-footer" tabindex="0">© 2026 JejakLulusan • Pendidikan Ilmu Komputer, Universitas Pendidikan Indonesia</div>
</div>
</body>
</html>