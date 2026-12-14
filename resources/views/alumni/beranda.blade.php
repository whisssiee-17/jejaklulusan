@extends('layouts.app')

@section('title', 'Beranda Alumni - JejakLulusan')
@section('breadcrumb', 'Alumni / Beranda')

@section('content')
@php
    $isGuest = auth()->user()?->isTamu() ?? false;
@endphp

@if (!$alumni)
    <div class="v-card">
        <h1 class="v-h3">Akun belum terhubung ke data alumni</h1>
        <p class="v-sub" style="margin-top:8px;">Staf program studi perlu mengaitkan akun Anda dengan data alumni. Hubungi staf prodi, lalu coba masuk lagi.</p>
    </div>
@else
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Halo, {{ $alumni->nama_alumni }}</h1>
        <p class="v-sub" style="margin-top:4px;">Lulusan {{ $alumni->tahun_lulus }} • <span class="font-mono">{{ $alumni->nim }}</span> • {{ $alumni->status_label }}</p>
    </div>
</div>

<div class="{{ $isGuest ? '' : 'v-grid-2' }}">
    @if (!$isGuest)
    <div class="v-card" style="display:flex;flex-direction:column;gap:12px;">
        <div class="v-h4">Kuesioner tracer study</div>
        @if ($periode)
            <div class="v-sub" style="font-size:13px;">{{ $periode->nama_periode }} • dibuka sampai {{ $periode->tanggal_selesai->translatedFormat('j F Y') }}</div>
            <div class="v-bar-row" style="grid-template-columns:1fr 70px;">
                <div class="v-bar"><span class="v-bar-fill" style="width:{{ $totalTanya ? round($terjawab / $totalTanya * 100) : 0 }}%;"></span></div>
                <span class="v-num">{{ $terjawab }}/{{ $totalTanya }}</span>
            </div>
            <a href="{{ route('alumni.kuesioner') }}" class="v-btn v-btn-primary" style="align-self:flex-start;">{{ $totalTanya > 0 && $terjawab >= $totalTanya ? 'Lihat atau ubah jawaban' : 'Isi kuesioner' }}</a>
        @else
            <p class="v-sub" style="font-size:13px;">Belum ada survei yang dibuka. Kami akan mengabari lewat notifikasi saat periode berikutnya dimulai.</p>
        @endif
    </div>
    @endif

    @if (!$isGuest)
<div class="v-card" style="display:flex;flex-direction:column;gap:12px;">
    <div class="v-h4">Riwayat pekerjaan</div>
    @forelse ($pekerjaan->take(2) as $p)
        <div>
            <div style="font-weight:600;">{{ $p->jabatan }}</div>
            <div class="v-sub" style="font-size:13px;">{{ $p->perusahaan }}{{ $p->tanggal_mulai ? ' • sejak ' . $p->tanggal_mulai->translatedFormat('M Y') : '' }}</div>
        </div>
    @empty
        <p class="v-sub" style="font-size:13px;">Belum ada pekerjaan tercatat. Data ini membantu prodi menilai kecocokan kurikulum.</p>
    @endforelse
    <a href="{{ route('alumni.pekerjaan') }}" class="v-btn v-btn-secondary" style="align-self:flex-start;">Kelola pekerjaan</a>
</div>
@endif
</div>

@if ($pengingat->isNotEmpty())
<div class="v-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:8px;">
        <div class="v-h4">Pengingat terbaru</div>
        @if (!$isGuest && $periode)
            <a href="{{ route('alumni.kuesioner') }}" class="v-btn v-btn-primary v-btn-sm">Isi kuesioner sekarang</a>
        @endif
    </div>
    @foreach ($pengingat as $p)
        <div class="v-item-row">
            @if ($p->periode)
                <div><span class="v-chip v-chip-warn">{{ $p->periode->nama_periode }}</span></div>
            @endif
            <div style="font-size:13px;">{{ $p->pesan }}</div>
            <div class="font-mono" style="font-size:11px;color:var(--v-text-sec);">{{ $p->created_at->diffForHumans() }}</div>
        </div>
    @endforeach
</div>
@endif

<div class="v-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:6px;">
        <div class="v-h4">Lowongan terbaru</div>
        <a href="{{ route('lowongan', ['portal' => 'alumni']) }}" class="v-btn v-btn-ghost v-btn-sm">Semua lowongan</a>
    </div>
    @forelse ($lowongan as $l)
        <div class="v-item-row">
            <div style="font-weight:600;">{{ $l->judul }}</div>
            <div class="v-sub" style="font-size:13px;">{{ $l->perusahaan }} • sampai {{ $l->batas_pendaftaran->translatedFormat('j M Y') }}</div>
        </div>
    @empty
        <p class="v-empty">Belum ada lowongan yang dibuka.</p>
    @endforelse
</div>
@endif
@endsection