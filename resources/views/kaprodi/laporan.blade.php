@extends('layouts.app')

@section('title', 'Laporan Alumni - JejakLulusan')
@section('breadcrumb', 'Kaprodi / Laporan Alumni')

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Laporan alumni</h1>
        <p class="v-sub" style="margin-top:4px;">{{ $rows->total() }} alumni sesuai filter. Kolom "Mengisi" mengacu pada {{ $aktif?->nama_periode ?? 'periode aktif (belum ada)' }}.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('kaprodi.ekspor', $f) }}" class="v-btn v-btn-primary v-btn-sm">Unduh Excel</a>
        <a href="{{ route('kaprodi.ekspor', $f + ['format' => 'csv']) }}" class="v-btn v-btn-secondary v-btn-sm">Unduh CSV</a>
    </div>
</div>

<form method="GET" class="v-toolbar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $f['q'] ?? '' }}" class="v-input" placeholder="Cari nama atau NIM" style="min-width:220px;">
        <select name="tahun" class="v-select" aria-label="Tahun lulus">
            <option value="">Semua tahun lulus</option>
            @foreach ($tahunList as $t)<option value="{{ $t }}" @selected(($f['tahun'] ?? '') == $t)>{{ $t }}</option>@endforeach
        </select>
        <select name="status" class="v-select" aria-label="Status">
            <option value="">Semua status</option>
            @foreach (\App\Models\Alumni::STATUS as $k => $label)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $label }}</option>@endforeach
        </select>
        <button class="v-btn v-btn-secondary v-btn-sm" style="height:42px;">Terapkan</button>
        @if (array_filter($f))<a href="{{ route('kaprodi.laporan') }}" class="v-btn v-btn-ghost v-btn-sm" style="height:42px;">Reset</a>@endif
    </div>
</form>

<div class="v-table-card">
    <div class="v-table-wrap">
        <table class="v-table">
            <thead>
                <tr>
                    <th>Alumni</th>
                    <th style="width:90px;">Lulus</th>
                    <th style="width:130px;">Status</th>
                    <th>Pekerjaan terakhir</th>
                    <th style="width:100px;">Tunggu</th>
                    <th style="width:120px;">Kesesuaian</th>
                    <th style="width:100px;">Mengisi</th>
                    <th style="width:140px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $a)
                @php
                    $k = $a->pekerjaan->first();
                    $editPayload = [
                        'nama_alumni' => $a->nama_alumni,
                        'tahun_lulus' => $a->tahun_lulus,
                        'status_saat_ini' => $a->status_saat_ini,
                        'perusahaan' => $k?->perusahaan ?? '',
                        'jabatan' => $k?->jabatan ?? '',
                        'waktu_tunggu_bulan' => $k?->waktu_tunggu_bulan,
                        'kesesuaian' => $k?->kesesuaian ?? '',
                    ];
                @endphp
                <tr>
                    <td><div style="font-weight:500;">{{ $a->nama_alumni }}</div><div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">{{ $a->nim }}</div></td>
                    <td class="font-mono">{{ $a->tahun_lulus }}</td>
                    <td><span class="v-chip {{ ['bekerja' => 'v-chip-acc', 'wirausaha' => 'v-chip-info', 'mencari_kerja' => 'v-chip-warn'][$a->status_saat_ini] }}">{{ $a->status_label }}</span></td>
                    <td style="font-size:13px;">@if ($k){{ $k->jabatan }}<div class="v-caption">{{ $k->perusahaan }}</div>@else<span class="v-caption">-</span>@endif</td>
                    <td class="font-mono" style="font-size:12px;">{{ $k && $k->waktu_tunggu_bulan !== null ? $k->waktu_tunggu_bulan . ' bln' : '-' }}</td>
                    <td>@if ($k)<span class="v-chip {{ ['sesuai' => 'v-chip-acc', 'sebagian' => 'v-chip-warn', 'tidak_sesuai' => 'v-chip-err'][$k->kesesuaian] }}">{{ \App\Models\PekerjaanAlumni::KESESUAIAN[$k->kesesuaian] }}</span>@else<span class="v-caption">-</span>@endif</td>
                    <td>@if ($aktif)<span class="v-chip {{ $a->sudah_mengisi ? 'v-chip-acc' : 'v-chip-warn' }}">{{ $a->sudah_mengisi ? 'Sudah' : 'Belum' }}</span>@else<span class="v-caption">-</span>@endif</td>
                    <td>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <button type="button" class="v-btn v-btn-secondary v-btn-sm"
                                    data-dialog-edit="laporanDialog"
                                    data-update-url="{{ route('kaprodi.laporan.update', $a->id) }}"
                                    data-values="{{ json_encode($editPayload) }}">Ubah</button>

                            <form method="POST" action="{{ route('kaprodi.laporan.destroy', $a->id) }}" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="v-btn v-btn-ghost v-btn-sm" data-delete-confirm>Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="v-empty">Tidak ada alumni yang cocok dengan filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>

<dialog id="laporanDialog" class="v-dialog" data-title-edit="Ubah data laporan alumni">
    <form method="POST" action="">
        @csrf
        @method('PUT')
        <div class="v-card-strip"><span data-dialog-title>Ubah data laporan alumni</span></div>
        <div class="v-dialog-body">
            <div class="v-field">
                <label class="v-label" for="l_nama">Nama alumni</label>
                <input id="l_nama" name="nama_alumni" class="v-input" required maxlength="120">
            </div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="l_tahun">Tahun lulus</label>
                    <input id="l_tahun" type="number" min="1990" max="2100" name="tahun_lulus" class="v-input" required>
                </div>
                <div class="v-field">
                    <label class="v-label" for="l_status">Status saat ini</label>
                    <select id="l_status" name="status_saat_ini" class="v-select">
                        @foreach (\App\Models\Alumni::STATUS as $k => $label)
                            <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="l_perusahaan">Perusahaan / instansi</label>
                    <input id="l_perusahaan" name="perusahaan" class="v-input" maxlength="120">
                </div>
                <div class="v-field">
                    <label class="v-label" for="l_jabatan">Jabatan</label>
                    <input id="l_jabatan" name="jabatan" class="v-input" maxlength="100">
                </div>
            </div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="l_tunggu">Waktu tunggu, bulan</label>
                    <input id="l_tunggu" type="number" min="0" max="120" name="waktu_tunggu_bulan" class="v-input">
                </div>
                <div class="v-field">
                    <label class="v-label" for="l_sesuai">Kesesuaian</label>
                    <select id="l_sesuai" name="kesesuaian" class="v-select">
                        <option value="">- Pilih -</option>
                        @foreach (\App\Models\PekerjaanAlumni::KESESUAIAN as $k => $label)
                            <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="v-dialog-foot">
            <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-dialog-close>Batal</button>
            <button type="submit" class="v-btn v-btn-primary v-btn-sm">Simpan perubahan</button>
        </div>
    </form>
</dialog>
@endsection