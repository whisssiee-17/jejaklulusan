@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', 'Lowongan Kerja - JejakLulusan')
@section('breadcrumb', 'Lowongan Kerja')

@section('content')
@php
    $isGuest = auth()->user()?->isTamu() ?? false;
@endphp

<div class="v-page-header">
    <div>
        <h1 class="v-h2">Lowongan kerja untuk alumni</h1>
        <p class="v-sub" style="margin-top:4px;">{{ $isGuest ? 'Hanya lowongan yang masih dibuka yang ditampilkan (Mode Tamu).' : 'Hanya lowongan yang masih dibuka yang ditampilkan.' }}</p>
    </div>
</div>

<form method="GET" class="v-toolbar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $cari }}" class="v-input" placeholder="Cari judul atau perusahaan" style="min-width:260px;">
        <button class="v-btn v-btn-secondary v-btn-sm" style="height:42px;">Cari</button>
    </div>
</form>

<div class="v-card">
    @forelse ($rows as $l)
        <div class="v-item-row">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div style="font-weight:600;font-size:15px;">{{ $l->judul }}</div>
                <span class="v-chip v-chip-warn">Sampai {{ $l->batas_pendaftaran->translatedFormat('j M Y') }}</span>
            </div>
            <div class="v-sub" style="font-size:13px;">{{ $l->perusahaan }}</div>
            @if ($l->deskripsi)<p style="font-size:13px;max-width:70ch;">{{ $l->deskripsi }}</p>@endif
            @if ($l->tautan)<a href="{{ $l->tautan }}" target="_blank" rel="noopener" class="v-btn v-btn-secondary v-btn-sm" style="align-self:flex-start;margin-top:4px;">Buka halaman pendaftaran</a>@endif
        </div>
    @empty
        <p class="v-empty">{{ $cari ? 'Tidak ada lowongan yang cocok dengan pencarian.' : 'Belum ada lowongan yang dibuka.' }}</p>
    @endforelse
</div>
@endsection