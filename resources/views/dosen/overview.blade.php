@extends('layouts.app')

@section('title', 'Overview Lulusan - JejakLulusan')
@section('breadcrumb', 'Dosen / Overview Lulusan pendidikan ilmu komputer')

@section('content')
@php $isKaprodi = auth()->user()?->isKaprodi() ?? false; @endphp

<div class="v-page-header">
    <div>
        <h1 class="v-h2">Overview lulusan program studi</h1>
        <p class="v-sub" style="margin-top:4px;">Rekap tracer study untuk evaluasi kurikulum dan akreditasi. Data diperbarui langsung dari isian alumni.</p>
    </div>
    <a href="{{ $isKaprodi ? route('kaprodi.laporan') : route('dosen.laporan') }}" class="v-btn v-btn-primary">Buka laporan alumni</a>
</div>

@php $akt = $perPeriode->firstWhere('aktif', true); @endphp
<div class="v-grid-4">
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">TOTAL ALUMNI</div>
        <div class="v-h1">{{ $ringkasan['total_alumni'] }}</div>
        <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">terdata di database</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">PARTISIPASI PERIODE AKTIF</div>
        <div class="v-h1" style="color:var(--v-sage);">{{ $akt ? $akt->persen . '%' : '-' }}</div>
        <div style="font-size:12px;color:var(--v-sage);">{{ $akt ? "{$akt->isi} dari {$akt->total} alumni" : 'Belum ada periode aktif' }}</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">BEKERJA SESUAI BIDANG</div>
        <div class="v-h1" style="color:var(--status-info-text);">{{ $ringkasan['persen_sesuai'] }}%</div>
        <div style="font-size:12px;color:var(--status-info-text);">dari {{ $ringkasan['total_pekerjaan'] }} pekerjaan tercatat</div>
    </div>
    <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">RATA-RATA WAKTU TUNGGU</div>
        <div class="v-h1">{{ $ringkasan['rata_tunggu'] !== null ? number_format($ringkasan['rata_tunggu'], 1, ',', '.') : '-' }}</div>
        <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">bulan setelah lulus</div>
    </div>
</div>

<div class="v-grid-2">
    <div class="v-card">
        <div class="v-h4" style="margin-bottom:14px;">Partisipasi per periode</div>
        <div class="v-stack">
            @forelse ($perPeriode as $p)
                <div class="v-bar-row">
                    <span>{{ $p->nama }}@if ($p->aktif) <span class="v-chip v-chip-acc" style="margin-left:4px;">aktif</span>@endif</span>
                    <div class="v-bar"><span class="v-bar-fill" style="width:{{ $p->persen }}%;"></span></div>
                    <span class="v-num">{{ $p->persen }}%</span>
                </div>
            @empty
                <p class="v-empty">Belum ada periode survei.</p>
            @endforelse
        </div>
    </div>

    <div class="v-card">
        <div class="v-h4" style="margin-bottom:14px;">Sebaran status alumni</div>
        @include('partials.status-donut', ['status' => $ringkasan['status']])
    </div>
</div>

<div class="v-grid-2">
    <div class="v-card">
        <div class="v-h4" style="margin-bottom:14px;">Kesesuaian pekerjaan dengan prodi</div>
        <div class="v-stack">
            @foreach (['sesuai' => ['Sesuai', ''], 'sebagian' => ['Sebagian', 'warn'], 'tidak_sesuai' => ['Tidak sesuai', 'crit']] as $k => [$label, $kelas])
                @php $n = (int) ($ringkasan['kesesuaian'][$k] ?? 0); @endphp
                <div class="v-bar-row">
                    <span>{{ $label }}</span>
                    <div class="v-bar"><span class="v-bar-fill {{ $kelas }}" style="width:{{ $ringkasan['total_pekerjaan'] ? round($n / $ringkasan['total_pekerjaan'] * 100) : 0 }}%;"></span></div>
                    <span class="v-num">{{ $n }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="v-card">
        <div class="v-h4" style="margin-bottom:14px;">Penilaian alumni terhadap kurikulum (skala 1-5)</div>
        <div class="v-stack">
            @forelse ($skala as $s)
                <div>
                    <div style="font-size:13px;margin-bottom:4px;">{{ $s->teks_pertanyaan }} <span class="v-caption">({{ $s->periode->nama_periode }}, {{ $s->responden }} responden)</span></div>
                    <div class="v-bar-row" style="grid-template-columns:1fr 48px;">
                        <div class="v-bar"><span class="v-bar-fill navy" style="width:{{ round($s->rata / 5 * 100) }}%;"></span></div>
                        <span class="v-num">{{ number_format($s->rata, 2, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <p class="v-empty">Belum ada jawaban berskala.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="v-table-card">
    <div style="padding:16px 20px 0;"><div class="v-h4">Rekap per tahun lulus</div></div>
    <div class="v-table-wrap">
        <table class="v-table">
            <thead><tr><th>Tahun lulus</th><th>Jumlah alumni</th><th>Bekerja atau wirausaha</th><th>Rata-rata waktu tunggu</th></tr></thead>
            <tbody>
            @forelse ($perTahun as $tahun => $r)
                <tr>
                    <td class="font-mono" style="font-weight:600;">{{ $tahun }}</td>
                    <td class="font-mono">{{ $r->total }}</td>
                    <td>{{ $r->bekerja }} <span class="v-caption">({{ round($r->bekerja / $r->total * 100) }}%)</span></td>
                    <td class="font-mono">{{ $r->tunggu !== null ? number_format($r->tunggu, 1, ',', '.') . ' bulan' : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="v-empty">Belum ada data alumni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection