@extends('layouts.app')

@section('title', 'Kirim Pengingat - JejakLulusan')
@section('breadcrumb', 'Admin (Staf Prodi) / Kirim Pengingat')

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Pengingat pengisian tracer study</h1>
        <p class="v-sub" style="margin-top:4px;">Kirim pengingat ke alumni yang belum mengisi kuesioner periode aktif.</p>
    </div>
    <a href="{{ route('admin.data', 'pengingat') }}" class="v-btn v-btn-secondary">Riwayat pengingat</a>
</div>

@if (!$periode)
    <div class="v-subbox">Belum ada periode aktif. <a href="{{ route('admin.data', 'periode') }}" style="text-decoration:underline;">Aktifkan satu periode survei</a> lebih dulu.</div>
@else
    <div class="v-subbox" style="font-size:13px;">
        <strong>{{ $periode->nama_periode }}</strong>: {{ $belum->count() }} alumni belum mengisi.
        @if ($tokenAda)
            Pesan dikirim lewat WhatsApp (Fonnte).
        @else
            Token Fonnte belum diisi di file <span class="font-mono">.env</span> (FONNTE_TOKEN), jadi pengingat hanya dicatat dengan status "antre" dan tampil di lonceng notifikasi alumni.
        @endif
    </div>

    @if ($belum->isNotEmpty())
    <form method="POST" action="{{ route('admin.pengingat.kirim') }}" class="v-card-stripped">
        @csrf
        <div class="v-card-strip"><span>Isi pesan</span></div>
        <div class="v-card-body" style="display:flex;flex-direction:column;gap:14px;">
            <div class="v-field">
                <label class="v-label" for="pesan">Pesan <span class="v-caption">(gunakan {nama} dan {periode})</span></label>
                <textarea id="pesan" name="pesan" rows="4" maxlength="500" class="v-textarea">{{ old('pesan', $pesan) }}</textarea>
            </div>
            <div><button type="submit" class="v-btn v-btn-primary">Kirim ke {{ $belum->count() }} alumni</button></div>
        </div>
    </form>

    <div class="v-table-card">
        <div class="v-table-wrap">
            <table class="v-table">
                <thead><tr><th>NIM</th><th>Nama</th><th>Tahun lulus</th><th>WhatsApp</th></tr></thead>
                <tbody>
                @foreach ($belum as $a)
                    <tr>
                        <td class="font-mono">{{ $a->nim }}</td>
                        <td style="font-weight:500;">{{ $a->nama_alumni }}</td>
                        <td class="font-mono">{{ $a->tahun_lulus }}</td>
                        <td class="font-mono" style="{{ $a->no_whatsapp ? '' : 'color:var(--status-crit-text);' }}">{{ $a->no_whatsapp ?: 'belum ada nomor' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
        <div class="v-subbox" style="border-color:var(--v-sage);background:var(--status-acc-bg);color:var(--status-acc-text);">✓ Semua alumni sudah mengisi {{ $periode->nama_periode }}.</div>
    @endif
@endif
@endsection
