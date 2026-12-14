@extends('layouts.app')

@section('title', 'Riwayat Pekerjaan - JejakLulusan')
@section('breadcrumb', 'Alumni / Riwayat Pekerjaan')

@section('content')
@php
    $isGuest = auth()->user()?->isTamu() ?? false;
@endphp

<div class="v-page-header">
    <div>
        <h1 class="v-h2">Riwayat pekerjaan</h1>
        <p class="v-sub" style="margin-top:4px;">{{ $isGuest ? 'Daftar riwayat pekerjaan alumni pada mode tamu.' : 'Catat pekerjaan Anda, termasuk lama menunggu dan kecocokannya dengan program studi.' }}</p>
    </div>
    @if (!$isGuest)
        <button type="button" class="v-btn v-btn-primary" data-dialog-new="jobDialog">Tambah pekerjaan</button>
    @endif
</div>

<div class="v-table-card">
    <div class="v-table-wrap">
        <table class="v-table">
            <thead>
                <tr>
                    <th>Perusahaan</th>
                    <th>Jabatan</th>
                    <th style="width:120px;">Mulai</th>
                    <th style="width:100px;">Tunggu</th>
                    <th style="width:130px;">Kesesuaian</th>
                    @if (!$isGuest)
                        <th style="width:170px;"></th>
                    @endif
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $p)
                <tr>
                    <td style="font-weight:500;">{{ $p->perusahaan }}</td>
                    <td>{{ $p->jabatan }}</td>
                    <td class="font-mono" style="font-size:12px;">{{ $p->tanggal_mulai?->translatedFormat('M Y') ?? '-' }}</td>
                    <td class="font-mono" style="font-size:12px;">{{ $p->waktu_tunggu_bulan !== null ? $p->waktu_tunggu_bulan . ' bulan' : '-' }}</td>
                    <td><span class="v-chip {{ ['sesuai' => 'v-chip-acc', 'sebagian' => 'v-chip-warn', 'tidak_sesuai' => 'v-chip-err'][$p->kesesuaian] }}">{{ \App\Models\PekerjaanAlumni::KESESUAIAN[$p->kesesuaian] }}</span></td>
                    @if (!$isGuest)
                        <td>
                            <div class="v-actions">
                                <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-dialog-edit="jobDialog"
                                        data-update-url="{{ route('alumni.pekerjaan.update', $p->id) }}"
                                        data-values="{{ json_encode($p->only(['perusahaan', 'jabatan', 'tanggal_mulai', 'waktu_tunggu_bulan', 'kesesuaian'])) }}">Ubah</button>
                                <form method="POST" action="{{ route('alumni.pekerjaan.destroy', $p->id) }}" style="margin:0;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="v-btn v-btn-err-outline v-btn-sm" data-delete-confirm>Hapus</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $isGuest ? 5 : 6 }}" class="v-empty">{{ $isGuest ? 'Belum ada pekerjaan tercatat.' : 'Belum ada pekerjaan tercatat. Klik "Tambah pekerjaan" untuk memulai.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if (!$isGuest)
<dialog id="jobDialog" class="v-dialog" data-store-url="{{ route('alumni.pekerjaan.store') }}" data-title-new="Tambah pekerjaan" data-title-edit="Ubah pekerjaan">
    <form method="POST" action="{{ route('alumni.pekerjaan.store') }}">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="v-card-strip"><span data-dialog-title>Tambah pekerjaan</span></div>
        <div class="v-dialog-body">
            <div class="v-field"><label class="v-label" for="j_perusahaan">Perusahaan / instansi</label><input id="j_perusahaan" name="perusahaan" class="v-input" required maxlength="120"></div>
            <div class="v-field"><label class="v-label" for="j_jabatan">Jabatan</label><input id="j_jabatan" name="jabatan" class="v-input" required maxlength="100"></div>
            <div class="v-grid-2" style="gap:14px;">
                <div class="v-field"><label class="v-label" for="j_mulai">Tanggal mulai <span class="v-caption">(opsional)</span></label><input id="j_mulai" type="date" name="tanggal_mulai" class="v-input"></div>
                <div class="v-field"><label class="v-label" for="j_tunggu">Waktu tunggu, bulan <span class="v-caption">(opsional)</span></label><input id="j_tunggu" type="number" min="0" max="120" name="waktu_tunggu_bulan" class="v-input"></div>
            </div>
            <div class="v-field">
                <label class="v-label" for="j_sesuai">Kesesuaian dengan program studi</label>
                <select id="j_sesuai" name="kesesuaian" class="v-select">
                    @foreach (\App\Models\PekerjaanAlumni::KESESUAIAN as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="v-dialog-foot">
            <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-dialog-close>Batal</button>
            <button type="submit" class="v-btn v-btn-primary v-btn-sm">Simpan</button>
        </div>
    </form>
</dialog>
@endif
@endsection