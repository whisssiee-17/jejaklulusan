<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Alumni - JejakLulusan</title>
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
        <button type="button" class="v-theme-btn" data-toggle-theme><span data-theme-label aria-label="Ganti tema">☀</span></button>
    </header>

    <form action="{{ route('register.submit') }}" method="POST" class="v-login-card" style="max-width:520px;">
        @csrf
        <div class="v-card-strip"><span>Pendaftaran Alumni</span></div>

        <div class="v-card-body" style="display:flex;flex-direction:column;gap:16px;">
            <div>
                <h1 class="v-h2">Buat akun alumni</h1>
                <p class="v-sub" style="margin-top:6px;">
                    @if ($hanyaTerdata)
                        Hanya NIM yang sudah didata prodi yang bisa mendaftar.
                    @else
                        Jika NIM Anda sudah didata prodi, akun akan dihubungkan ke data tersebut. Jika belum, data Anda dibuat baru.
                    @endif
                </p>
            </div>

            @if ($errors->any())
                <div class="v-alert v-alert-err" style="padding:12px 14px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.5px;color:var(--status-crit-text);">PERIKSA ISIAN ANDA</div>
                        <ul style="margin:4px 0 0 16px;padding:0;font-size:12px;color:var(--v-text);">
                            @foreach ($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="nim">NIM</label>
                    <input id="nim" name="nim" type="text" class="v-input font-mono" value="{{ old('nim') }}" required autofocus>
                </div>
                <div class="v-field">
                    <label class="v-label" for="tahun_lulus">Tahun lulus</label>
                    <input id="tahun_lulus" name="tahun_lulus" type="number" min="1990" max="2100" class="v-input font-mono" value="{{ old('tahun_lulus') }}" required>
                </div>
            </div>
            <div class="v-field">
                <label class="v-label" for="nama_lengkap">Nama lengkap</label>
                <input id="nama_lengkap" name="nama_lengkap" type="text" class="v-input" value="{{ old('nama_lengkap') }}" required>
            </div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="email">Email</label>
                    <input id="email" name="email" type="email" class="v-input" value="{{ old('email') }}" required>
                </div>
                <div class="v-field">
                    <label class="v-label" for="no_whatsapp">No. WhatsApp <span style="font-weight:400;color:var(--v-text-sec);">(opsional)</span></label>
                    <input id="no_whatsapp" name="no_whatsapp" type="text" class="v-input" value="{{ old('no_whatsapp') }}">
                </div>
            </div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="passwordField">Password</label>
                    <input id="passwordField" name="password" type="password" class="v-input" minlength="8" placeholder="Minimal 8 karakter" required>
                </div>
                <div class="v-field">
                    <label class="v-label" for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="v-input" required>
                </div>
            </div>

            <button type="submit" class="v-btn v-btn-primary" style="width:100%;">Daftar</button>

            <div class="v-subbox" style="text-align:center;font-size:12px;color:var(--v-text-sec);line-height:1.6;">
                Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--v-navy);font-weight:600;">Masuk</a>
            </div>
        </div>
    </form>

    <div class="v-login-footer" tabindex="0">© 2026 JejakLulusan • Pendidikan Ilmu Komputer, Universitas Pendidikan Indonesia</div>
</div>
</body>
</html>
