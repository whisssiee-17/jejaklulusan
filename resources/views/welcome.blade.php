@extends('layouts.guest')

@section('title', 'JejakLulusan - Tracer Study Program Studi')

@section('content')
<section class="v-hero">
    <h1>Ke mana lulusan kita melangkah setelah wisuda?</h1>
    <p>JejakLulusan mengumpulkan kabar alumni program studi, dari pekerjaan pertama sampai penilaian mereka terhadap kurikulum, supaya prodi bisa terus berbenah.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('register') }}" class="v-btn v-btn-primary">Daftar sebagai alumni</a>
        <a href="{{ route('login') }}" class="v-btn v-btn-secondary" style="background:transparent;color:#fff;border-color:#475569;">Masuk</a>
        <a href="{{ route('lowongan') }}" class="v-btn v-btn-secondary" style="background:transparent;color:#fff;border-color:#475569;">Lihat lowongan</a>
    </div>
</section>

<section>
    <h2 class="v-h3" style="margin-bottom:14px;">Gambaran lulusan saat ini</h2>
    <div class="v-grid-3">
        <div class="v-card" style="display:flex;flex-direction:column;gap:6px;">
            <div style="font-size:12px;font-weight:600;color:var(--v-text-sec);">ALUMNI TERDATA</div>
            <div class="v-h1">{{ $ringkasan['total_alumni'] }}</div>
        </div>
        <div class="v-card" style="display:flex;flex-direction:column;gap:6px;">
            <div style="font-size:12px;font-weight:600;color:var(--v-text-sec);">BEKERJA SESUAI BIDANG PRODI</div>
            <div class="v-h1" style="color:var(--v-sage);">{{ $ringkasan['persen_sesuai'] }}%</div>
            <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">dari {{ $ringkasan['total_pekerjaan'] }} pekerjaan tercatat</div>
        </div>
        <div class="v-card" style="display:flex;flex-direction:column;gap:6px;">
            <div style="font-size:12px;font-weight:600;color:var(--v-text-sec);">RATA-RATA WAKTU TUNGGU KERJA</div>
            <div class="v-h1">{{ $ringkasan['rata_tunggu'] !== null ? number_format($ringkasan['rata_tunggu'], 1, ',', '.') : '-' }}</div>
            <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">bulan setelah lulus</div>
        </div>
    </div>
</section>

<section class="v-card">
    <h2 class="v-h4" style="margin-bottom:16px;">Sebaran status alumni</h2>
    @include('partials.status-donut', ['status' => $ringkasan['status']])
</section>

<section class="v-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:6px;">
        <h2 class="v-h4">Lowongan terbaru</h2>
        <a href="{{ route('lowongan') }}" class="v-btn v-btn-ghost v-btn-sm">Semua lowongan</a>
    </div>
    @forelse ($lowongan as $l)
        <div class="v-item-row">
            <div style="font-weight:600;">{{ $l->judul }}</div>
            <div class="v-sub" style="font-size:13px;">{{ $l->perusahaan }} • buka sampai {{ $l->batas_pendaftaran->translatedFormat('j F Y') }}</div>
        </div>
    @empty
        <p class="v-empty">Belum ada lowongan yang dibuka.</p>
    @endforelse
</section>
@endsection
