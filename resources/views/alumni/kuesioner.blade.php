@extends('layouts.app')

@section('title', 'Kuesioner - JejakLulusan')
@section('breadcrumb', 'Alumni / Kuesioner Tracer Study')

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Kuesioner tracer study</h1>
        <p class="v-sub" style="margin-top:4px;">
            @if ($periode){{ $periode->nama_periode }} • dibuka sampai {{ $periode->tanggal_selesai->translatedFormat('j F Y') }}. Jawaban bisa diubah selama periode berjalan.
            @else Belum ada survei yang dibuka.@endif
        </p>
    </div>
</div>

@if ($periode && $pertanyaan->isNotEmpty())
<form method="POST" action="{{ route('alumni.kuesioner.store') }}" class="v-card-stripped">
    @csrf
    <div class="v-card-strip"><span>{{ $periode->nama_periode }}</span><span class="font-mono" style="font-size:11px;">{{ $jawab->count() }}/{{ $pertanyaan->count() }} terjawab</span></div>
    <div class="v-card-body" style="padding-top:8px;">
        @foreach ($pertanyaan as $p)
            @php $v = $jawab[$p->id] ?? ''; $nama = "j[{$p->id}]"; @endphp
            <div class="v-q">
                <label class="v-label" for="q{{ $p->id }}" style="font-size:14px;">{{ $loop->iteration }}. {{ $p->teks_pertanyaan }}</label>
                @if ($p->jenis_jawaban === 'skala')
                    <div class="v-scale" role="radiogroup" aria-label="{{ $p->teks_pertanyaan }}">
                        @for ($i = 1; $i <= 5; $i++)
                            <label><input type="radio" name="{{ $nama }}" value="{{ $i }}" @checked($v == $i)> {{ $i }}</label>
                        @endfor
                    </div>
                    <div class="v-caption">1 = sangat kurang, 5 = sangat baik</div>
                @elseif ($p->jenis_jawaban === 'pilihan')
                    <select id="q{{ $p->id }}" name="{{ $nama }}" class="v-select">
                        <option value="">Pilih jawaban</option>
                        @foreach ($p->daftarOpsi() as $o)<option @selected($v === $o)>{{ $o }}</option>@endforeach
                    </select>
                @else
                    <textarea id="q{{ $p->id }}" name="{{ $nama }}" rows="3" maxlength="1000" class="v-textarea">{{ $v }}</textarea>
                @endif
            </div>
        @endforeach
        <div style="padding-top:12px;"><button type="submit" class="v-btn v-btn-primary">Simpan jawaban</button></div>
    </div>
</form>
@elseif ($periode)
    <div class="v-subbox">Periode ini belum punya pertanyaan. Hubungi staf prodi.</div>
@endif

@if ($riwayat->isNotEmpty())
<div class="v-table-card">
    <div style="padding:16px 20px 0;"><div class="v-h4">Riwayat jawaban sebelumnya</div></div>
    <div class="v-table-wrap">
        <table class="v-table">
            <thead><tr><th style="width:170px;">Periode</th><th>Pertanyaan</th><th>Jawaban</th></tr></thead>
            <tbody>
            @foreach ($riwayat as $j)
                <tr>
                    <td class="font-mono" style="font-size:12px;">{{ $j->pertanyaan->periode->nama_periode }}</td>
                    <td style="font-size:13px;">{{ $j->pertanyaan->teks_pertanyaan }}</td>
                    <td style="font-weight:500;">{{ $j->isi_jawaban }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
