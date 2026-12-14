@extends('layouts.app')

@section('title', $e['label'] . ' - JejakLulusan')
@section('breadcrumb', 'Staff Prodi / Data Master / ' . $e['label'])

@php
    // Menampilkan isi sel tabel sesuai tipe kolom
    $sel = function (string $k, $row) use ($e, $opsi) {
        $v = $row->{$k};
        $kolom = $e['kolom'][$k] ?? null;
        if ($kolom && $kolom['type'] === 'bool') return $v ? '<span class="v-chip v-chip-acc">Ya</span>' : '<span class="v-chip v-chip-neutral">Tidak</span>';
        if (isset($opsi[$k])) {
            $label = e($opsi[$k][$v] ?? $v);
            if ($k === 'status') return '<span class="v-chip ' . ['terkirim' => 'v-chip-acc', 'gagal' => 'v-chip-err', 'antre' => 'v-chip-warn'][$v] . '">' . $label . '</span>';
            if ($k === 'role') return '<span class="v-chip v-chip-neutral">' . $label . '</span>';
            return $label;
        }
        if ($v instanceof \Carbon\Carbon) return e($k === 'created_at' ? $v->translatedFormat('j M Y H:i') : $v->translatedFormat('j M Y'));
        return e(\Illuminate\Support\Str::limit((string) $v, 70));
    };
    $judulKolom = fn ($k) => $e['kolom'][$k]['label'] ?? ($k === 'created_at' ? 'Dibuat' : $k);
@endphp

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">{{ $e['label'] }}</h1>
        <p class="v-sub" style="margin-top:4px;">Tambah, ubah, dan hapus data. Total {{ $rows->total() }} data.</p>
    </div>
    <button type="button" class="v-btn v-btn-primary" data-dialog-new="crudDialog">Tambah data</button>
</div>

@if ($slug === 'alumni')
<div class="v-card" style="padding:16px 18px;">
    <div class="v-h4">Impor alumni dari Excel</div>
    <p class="v-sub" style="font-size:12px;margin:4px 0 10px;">Format XLSX, XLS, atau CSV. Kolom: nim, nama_lengkap, tahun_lulus, email, no_whatsapp, status. Setiap alumni baru otomatis dibuatkan akun (username dan password awal = NIM).</p>
    <form action="{{ route('admin.import') }}" method="POST" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
        @csrf
        <input type="file" name="excel_file" accept=".xlsx,.xls,.csv" class="v-input" style="flex:1;min-width:220px;" required>
        <a href="{{ route('admin.template') }}" class="v-btn v-btn-secondary v-btn-sm">Unduh template</a>
        <button type="submit" class="v-btn v-btn-primary v-btn-sm">Impor alumni</button>
    </form>
</div>
@endif

<form method="GET" class="v-toolbar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $cari }}" class="v-input" placeholder="Cari {{ strtolower($e['label']) }}" style="min-width:260px;">
        <button class="v-btn v-btn-secondary v-btn-sm" style="height:42px;">Cari</button>
        @if ($cari)<a href="{{ route('admin.data', $slug) }}" class="v-btn v-btn-ghost v-btn-sm" style="height:42px;">Reset</a>@endif
    </div>
</form>

<div class="v-table-card">
    <div class="v-table-wrap">
        <table class="v-table">
            <thead>
                <tr>
                    @foreach ($e['tampil'] as $k)<th>{{ $judulKolom($k) }}</th>@endforeach
                    <th style="width:170px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                @php
                    $nilai = [];
                    foreach ($e['kolom'] as $k => $c) {
                        if ($c['type'] === 'password' || !empty($c['auto'])) continue;
                        $v = $row->{$k};
                        $nilai[$k] = $v instanceof \Carbon\Carbon ? $v->format('Y-m-d') : (is_bool($v) ? (int) $v : $v);
                    }
                @endphp
                <tr>
                    @foreach ($e['tampil'] as $k)<td>{!! $sel($k, $row) !!}</td>@endforeach
                    <td>
                        <div class="v-actions">
                            <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-dialog-edit="crudDialog"
                                    data-update-url="{{ route('admin.data.update', [$slug, $row->id]) }}"
                                    data-values="{{ json_encode($nilai) }}">Ubah</button>
                            <form method="POST" action="{{ route('admin.data.destroy', [$slug, $row->id]) }}" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="v-btn v-btn-err-outline v-btn-sm" data-delete-confirm>Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($e['tampil']) + 1 }}" class="v-empty">{{ $cari ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data. Tambahkan yang pertama lewat tombol di atas.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>

<dialog id="crudDialog" class="v-dialog" data-store-url="{{ route('admin.data.store', $slug) }}"
        data-title-new="Tambah {{ strtolower($e['label']) }}" data-title-edit="Ubah {{ strtolower($e['label']) }}">
    <form method="POST" action="{{ route('admin.data.store', $slug) }}">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="v-card-strip"><span data-dialog-title>Tambah {{ strtolower($e['label']) }}</span></div>
        <div class="v-dialog-body">
            @foreach ($e['kolom'] as $k => $c)
                @continue(!empty($c['auto']))
                @php $wajib = $c['required'] ?? true; @endphp
                @if ($c['type'] === 'bool')
                    <label class="v-check-row">
                        <input type="hidden" name="{{ $k }}" value="0">
                        <input type="checkbox" name="{{ $k }}" value="1" data-default-checked>
                        <span>{{ $c['label'] }}</span>
                    </label>
                @else
                    <div class="v-field">
                        <label class="v-label" for="f_{{ $k }}">{{ $c['label'] }}@if (!$wajib && $c['type'] !== 'password') <span class="v-caption">(opsional)</span>@endif</label>
                        @if ($c['type'] === 'textarea')
                            <textarea id="f_{{ $k }}" name="{{ $k }}" rows="3" class="v-textarea" @required($wajib)></textarea>
                        @elseif (in_array($c['type'], ['select', 'ref'], true))
                            <select id="f_{{ $k }}" name="{{ $k }}" class="v-select" @required($wajib)>
                                @unless ($wajib)<option value="">(kosong)</option>@endunless
                                @foreach ($opsi[$k] as $ov => $ol)<option value="{{ $ov }}">{{ $ol }}</option>@endforeach
                            </select>
                        @elseif ($c['type'] === 'password')
                            <input id="f_{{ $k }}" type="password" name="{{ $k }}" class="v-input" minlength="6" autocomplete="new-password" required placeholder="Minimal 6 karakter. Saat mengubah, kosongkan jika tidak diganti">
                        @else
                            <input id="f_{{ $k }}" type="{{ $c['type'] }}" name="{{ $k }}" class="v-input" @required($wajib)>
                        @endif
                    </div>
                @endif
            @endforeach
            @if ($slug === 'pengingat')
                <div class="v-subbox" style="font-size:12px;color:var(--v-text-sec);padding:10px 12px;">
                    Status pengingat ditentukan otomatis saat disimpan (mengikuti status pengiriman WhatsApp / mode antre).
                </div>
            @endif
        </div>
        <div class="v-dialog-foot">
            <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-dialog-close>Batal</button>
            <button type="submit" class="v-btn v-btn-primary v-btn-sm">Simpan</button>
        </div>
    </form>
</dialog>
@endsection
