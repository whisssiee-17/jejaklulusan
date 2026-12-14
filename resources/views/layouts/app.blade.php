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
@php
    $authUser = auth()->user();
    $role = $authUser->role;
    $isGuest = $authUser->isTamu();
    $isKaprodi = $authUser->isKaprodi();
    $portalGuard = match ($role) {
        'admin' => 'admin',
        'dosen' => $isKaprodi ? 'kaprodi' : 'dosen',
        default => 'alumni',
    };
    $icons = [
        'grid' => '<svg viewBox="0 0 14 14" fill="currentColor"><path d="M0 0H6V6H0V0ZM8 0H14V6H8V0ZM0 8H6V14H0V8ZM8 8H14V14H8V8Z"/></svg>',
        'cal' => '<svg viewBox="0 0 14 14" fill="currentColor"><path d="M2 0H12C13.1 0 14 0.9 14 2V12C14 13.1 13.1 14 12 14H2C0.9 14 0 13.1 0 12V2C0 0.9 0.9 0 2 0ZM2 4V12H12V4H2Z"/></svg>',
        'chart' => '<svg viewBox="0 0 17 10" fill="currentColor"><path d="M0 10L5 5L9 9L15 2V6H17V0H11V2H13.5L9 7L5 3L0 8V10Z"/></svg>',
        'doc' => '<svg viewBox="0 0 14 15" fill="currentColor"><path d="M2 0H10L14 4V14C14 14.55 13.55 15 13 15H2C1.45 15 1 14.55 1 14V1C1 0.45 1.45 0 2 0ZM9 1.5V5H12.5L9 1.5Z"/></svg>',
        'user' => '<svg viewBox="0 0 14 14" fill="currentColor"><path d="M7 7C9.21 7 11 5.21 11 3.5C11 1.79 9.21 0 7 0C4.79 0 3 1.79 3 3.5C3 5.21 4.79 7 7 7ZM7 9C3.67 9 0 10.67 0 13V14H14V13C14 10.67 10.33 9 7 9Z"/></svg>',
    ];

    $portal = [
        'admin' => ['chip' => 'PORTAL STAFF PRODI', 'class' => 'v-chip-info'],
        'alumni' => ['chip' => 'PORTAL ALUMNI', 'class' => 'v-chip-acc'],
        'dosen' => [
            'chip' => $isKaprodi ? 'PORTAL KAPRODI' : 'PORTAL DOSEN',
            'class' => $isKaprodi ? 'v-chip-info' : 'v-chip-neutral',
        ],
    ][$role];

    $menuDosen = [
        [
            'label' => 'Overview Lulusan',
            'url' => $isKaprodi ? route('kaprodi.overview') : route('dosen.overview'),
            'icon' => 'chart',
            'on' => $isKaprodi ? request()->routeIs('kaprodi.overview') : request()->routeIs('dosen.overview'),
        ],
        [
            'label' => 'Laporan Alumni',
            'url' => $isKaprodi ? route('kaprodi.laporan') : route('dosen.laporan'),
            'icon' => 'doc',
            'on' => $isKaprodi ? request()->routeIs('kaprodi.laporan*') : request()->routeIs('dosen.laporan*'),
        ],
    ];

    $menuAlumni = [
        ['label' => 'Beranda', 'url' => route('alumni.beranda'), 'icon' => 'grid', 'on' => request()->routeIs('alumni.beranda')],
    ];
    if (!$isGuest) {
        $menuAlumni[] = ['label' => 'Kuesioner Tracer Study', 'url' => route('alumni.kuesioner'), 'icon' => 'doc', 'on' => request()->routeIs('alumni.kuesioner*')];
        $menuAlumni[] = ['label' => 'Riwayat Pekerjaan', 'url' => route('alumni.pekerjaan'), 'icon' => 'chart', 'on' => request()->routeIs('alumni.pekerjaan*')];
    }
    $menuAlumni[] = ['label' => 'Lowongan Kerja', 'url' => route('lowongan', ['portal' => 'alumni']), 'icon' => 'cal', 'on' => request()->routeIs('lowongan')];

    $nav = match ($role) {
        'admin' => array_merge(
            [['label' => 'Ringkasan', 'url' => route('admin.dashboard'), 'icon' => 'grid', 'on' => request()->routeIs('admin.dashboard')],
             ['heading' => 'DATA MASTER']],
            collect(\App\Support\MasterEntities::all())->map(fn ($e, $slug) => [
                'label' => $e['label'], 'url' => route('admin.data', $slug), 'icon' => 'doc',
                'on' => request()->routeIs('admin.data*') && request()->route('entity') === $slug,
            ])->values()->all(),
            [['heading' => 'LAYANAN'],
             ['label' => 'Kirim Pengingat', 'url' => route('admin.pengingat'), 'icon' => 'cal', 'on' => request()->routeIs('admin.pengingat*')]]
        ),
        'alumni' => $menuAlumni,
        'dosen' => $menuDosen,
    };

    $foto = $authUser->foto_profil ? asset('storage/' . $authUser->foto_profil) : null;
    $adaNotif = ($topNotifications ?? collect())->isNotEmpty();
@endphp

<div id="sidebarBackdrop" class="v-sidebar-backdrop"></div>

<div class="v-shell">
    <aside id="jejakSidebar" class="v-sidebar">
        <div class="v-sidebar-top">
            <div class="v-brand-row">
                <a href="{{ route('home') }}" class="v-brand-link">
                    <img src="{{ asset('assets/logo.svg') }}" alt="JejakLulusan" class="v-logo-mark">
                    <div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:var(--v-text);">JejakLulusan</div>
                        <div style="font-size:11px;color:var(--v-text-sec);line-height:1.25;">Tracer Study Program Studi</div>
                    </div>
                </a>
                <button type="button" id="mobileCloseBtn" class="v-icon-btn v-mobile-close-btn" aria-label="Tutup menu">✕</button>
            </div>

            <div><span class="v-chip {{ $portal['class'] }}">{{ $portal['chip'] }}</span></div>

            <nav class="v-nav-list">
                @foreach ($nav as $item)
                    @if (isset($item['heading']))
                        <div class="v-nav-divider"></div>
                        <div style="font-size:11px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);padding:4px 12px;">{{ $item['heading'] }}</div>
                    @else
                        <a href="{{ $item['url'] }}" class="v-nav-item {{ $item['on'] ? 'active' : '' }}">
                            {!! $icons[$item['icon']] !!}
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach

                <div class="v-nav-divider"></div>
                @if (!$isGuest)
                    <a href="{{ route('profil.edit', ['portal' => $portalGuard]) }}" class="v-nav-item {{ request()->routeIs('profil.edit') ? 'active' : '' }}">
                        {!! $icons['user'] !!}<span>Edit Profil</span>
                    </a>
                @endif
                <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <input type="hidden" name="portal" value="{{ $portalGuard }}">
                    <button type="submit" class="v-nav-item" style="width:100%;height:36px;font-size:13px;color:var(--status-crit-text);background:none;border:none;cursor:pointer;text-align:left;">
                        <span>Keluar</span>
                    </button>
                </form>
            </nav>
        </div>

        <div class="v-sidebar-user">
            @if ($foto)
                <img src="{{ $foto }}" alt="Foto {{ $authUser->nama_lengkap }}" class="v-avatar v-av-36" style="object-fit:cover;">
            @else
                <div class="v-avatar v-av-36">{{ $authUser->initials() }}</div>
            @endif
            <div style="min-width:0;">
                <div style="font-size:13px;font-weight:600;color:var(--v-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $authUser->nama_lengkap }}</div>
                <div class="font-mono" style="font-size:11px;color:var(--v-text-sec);">{{ $authUser->nomor_induk }}</div>
            </div>
        </div>
    </aside>

    <div class="v-main">
        <header class="v-topbar">
            <div class="v-topbar-left">
                <button type="button" id="mobileMenuBtn" class="v-icon-btn v-mobile-menu-btn" aria-label="Buka menu">
                    <svg width="18" height="14" viewBox="0 0 18 14" fill="none"><path d="M1 1H17M1 7H17M1 13H17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
                <span class="v-breadcrumb">@yield('breadcrumb')</span>
            </div>

            <div class="v-topbar-actions">
                <div style="position:relative;">
                    <button type="button" id="notifBellBtn" class="v-icon-btn" aria-label="Notifikasi">
                        <svg width="14" height="15" viewBox="0 0 14 15" fill="currentColor"><path d="M7 0C4.79 0 3 1.79 3 4V8L1 10V11H13V10L11 8V4C11 1.79 9.21 0 7 0ZM5.5 12C5.5 12.83 6.17 13.5 7 13.5C7.83 13.5 8.5 12.83 8.5 12H5.5Z"/></svg>
                        @if ($adaNotif)<span class="v-bell-dot"></span>@endif
                    </button>
                    <div id="notifDropdown" class="v-notif-dropdown">
                        <div class="v-h4">Notifikasi</div>
                        @forelse ($topNotifications ?? [] as $n)
                            @php $notifUrl = data_get($n, 'url'); @endphp
                            @if ($notifUrl)
                                <a href="{{ $notifUrl }}" style="display:block;background:var(--status-warn-bg);border:1px solid var(--status-warn-border);border-radius:8px;padding:10px 12px;">
                                    <div style="font-size:12px;font-weight:600;color:var(--v-text);">{{ data_get($n, 'judul') }}</div>
                                    <div style="font-size:12px;color:var(--v-text-sec);margin-top:2px;">{{ data_get($n, 'pesan') }}</div>
                                    @if (data_get($n, 'waktu'))<div class="font-mono" style="font-size:11px;color:var(--v-text-sec);margin-top:4px;">{{ data_get($n, 'waktu') }}</div>@endif
                                </a>
                            @else
                                <div style="background:var(--status-warn-bg);border:1px solid var(--status-warn-border);border-radius:8px;padding:10px 12px;">
                                    <div style="font-size:12px;font-weight:600;color:var(--v-text);">{{ data_get($n, 'judul') }}</div>
                                    <div style="font-size:12px;color:var(--v-text-sec);margin-top:2px;">{{ data_get($n, 'pesan') }}</div>
                                    @if (data_get($n, 'waktu'))<div class="font-mono" style="font-size:11px;color:var(--v-text-sec);margin-top:4px;">{{ data_get($n, 'waktu') }}</div>@endif
                                </div>
                            @endif
                        @empty
                            <div class="v-subbox" style="font-size:12px;color:var(--v-text-sec);">Tidak ada notifikasi baru.</div>
                        @endforelse
                    </div>
                </div>

                <button type="button" class="v-theme-btn" data-toggle-theme><span data-theme-label aria-label="Tema terang">☀</span></button>
            </div>
        </header>

        <main class="v-content">
            @if (session('success'))
                <div class="v-subbox" style="border-color:var(--v-sage);background:var(--status-acc-bg);color:var(--status-acc-text);font-weight:500;">✓ {{ session('success') }}</div>
            @endif
            @if (session('error') || $errors->any())
                <div class="v-alert v-alert-err" style="padding:12px 16px;">
                    <div style="font-size:13px;font-weight:500;color:var(--status-crit-text);">{{ session('error') ?: $errors->first() }}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div id="jejakToast" class="v-toast"></div>
</body>
</html>