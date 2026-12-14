@extends('layouts.app')

@section('title', 'Ringkasan Admin - JejakLulusan')
@section('breadcrumb', 'Admin (Staf Prodi) / Ringkasan')

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Halo, {{ auth()->user()->nama_lengkap }}</h1>
        <p class="v-sub" style="margin-top:4px;">Pantau partisipasi tracer study dan kelola data program studi.</p>
    </div>
    <a href="{{ route('admin.pengingat') }}" class="v-btn v-btn-primary">Kirim pengingat</a>
</div>

<div class="v-grid-4">
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">TOTAL ALUMNI</div>
        <div class="v-h1">{{ $partisipasi['total'] }}</div>
        <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">terdata di database</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">PARTISIPASI PERIODE AKTIF</div>
        <div class="v-h1" style="color:var(--v-sage);">{{ $periode ? $partisipasi['persen'].'%' : '-' }}</div>
        <div style="font-size:12px;color:var(--v-text-sec);">{{ $periode?->nama_periode ?? 'Belum ada periode aktif' }}</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">BELUM MENGISI</div>
        <div class="v-h1" style="color:var(--status-crit-solid);">{{ $periode ? $partisipasi['total'] - $partisipasi['isi'] : '-' }}</div>
        <div style="font-size:12px;color:var(--status-crit-text);">perlu diingatkan</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">LOWONGAN TERBUKA</div>
        <div class="v-h1" style="color:var(--status-info-text);">{{ $lowonganAktif }}</div>
        <div style="font-size:12px;color:var(--status-info-text);">tampil di halaman publik</div>
    </div>
</div>

@if ($periode)
<div class="v-card">
    <div class="v-bar-row" style="grid-template-columns:minmax(120px,220px) 1fr 90px;">
        <span style="font-weight:600;">{{ $periode->nama_periode }}</span>
        <div class="v-bar"><span class="v-bar-fill" style="width:{{ $partisipasi['persen'] }}%;"></span></div>
        <span class="v-num">{{ $partisipasi['isi'] }}/{{ $partisipasi['total'] }}</span>
    </div>
    <div class="v-caption" style="margin-top:8px;">Periode berjalan {{ $periode->tanggal_mulai->translatedFormat('j M Y') }} sampai {{ $periode->tanggal_selesai->translatedFormat('j M Y') }}.</div>
</div>
@else
<div class="v-subbox">Belum ada periode aktif. <a href="{{ route('admin.data', 'periode') }}" style="text-decoration:underline;">Buat atau aktifkan periode survei</a> supaya alumni bisa mengisi kuesioner.</div>
@endif

<div class="v-table-card">
    <div class="v-table-wrap">
        <table class="v-table">
            <thead><tr><th>Jenis data</th><th style="width:120px;">Jumlah</th><th style="width:120px;"></th></tr></thead>
            <tbody>
            @foreach ($entitas as $slug => $e)
                <tr>
                    <td style="font-weight:500;">{{ $e['label'] }}</td>
                    <td class="font-mono">{{ $jumlah[$slug] }}</td>
                    <td style="text-align:right;"><a href="{{ route('admin.data', $slug) }}" class="v-btn v-btn-secondary v-btn-sm">Kelola</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
