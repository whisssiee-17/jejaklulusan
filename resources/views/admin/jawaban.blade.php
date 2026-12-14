@extends('layouts.app')

@section('title', $e['label'] . ' - JejakLulusan')
@section('breadcrumb', 'Staff Prodi / Data Master / ' . $e['label'])

@php
    // Struktur pertanyaan per periode untuk modal Tambah, Ubah, dan Detail
    $skemaPeriode = $periodeList->mapWithKeys(function ($p) {
        return [
            $p->id => [
                'id' => $p->id,
                'nama' => $p->nama_periode,
                'aktif' => (bool) $p->is_aktif,
                'pertanyaan' => $p->pertanyaan->values()->map(fn ($q) => [
                    'id' => $q->id,
                    'teks' => $q->teks_pertanyaan,
                    'jenis' => $q->jenis_jawaban,
                    'opsi' => $q->daftarOpsi(),
                ])->all(),
            ],
        ];
    })->all();

    $periodeDefault = $periodeList->firstWhere('is_aktif', true)?->id ?? $periodeList->first()?->id;
@endphp

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">{{ $e['label'] }}</h1>
        <p class="v-sub" style="margin-top:4px;">Jawaban setiap alumni digabung per periode pengisian. Total {{ $rows->total() }} pengisian.</p>
    </div>
    <button type="button" class="v-btn v-btn-primary" data-jawaban-new>Tambah data</button>
</div>

<form method="GET" action="{{ route('admin.data', 'jawaban') }}" class="v-toolbar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="search" name="q" value="{{ $cari }}" class="v-input" placeholder="Cari nama alumni, NIM, periode, atau jawaban" style="min-width:280px;">
        <select name="periode" class="v-select">
            <option value="">Semua periode</option>
            @foreach ($periodeList as $p)
                <option value="{{ $p->id }}" @selected((int) $periodeFilter === (int) $p->id)>{{ $p->nama_periode }}</option>
            @endforeach
        </select>
        <button class="v-btn v-btn-secondary v-btn-sm" style="height:42px;">Cari</button>
        @if ($cari !== '' || $periodeFilter)
            <a href="{{ route('admin.data', 'jawaban') }}" class="v-btn v-btn-ghost v-btn-sm" style="height:42px;">Reset</a>
        @endif
    </div>
</form>

<div class="v-table-card">
    <div class="v-table-wrap">
        <table class="v-table">
            <thead>
                <tr>
                    <th style="width:190px;">Alumni</th>
                    <th style="width:170px;">Periode</th>
                    <th>Jawaban</th>
                    <th style="width:140px;">Terakhir Submit</th>
                    <th style="width:220px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                @php
                    $totalPertanyaan = $row->periode?->pertanyaan?->count() ?? 0;
                    $terjawab = $row->daftar_jawaban->count();
                    $lengkap = $totalPertanyaan > 0 && $terjawab >= $totalPertanyaan;
                    $jawabanMap = $row->daftar_jawaban->mapWithKeys(fn ($j) => [$j->pertanyaan_id => $j->isi_jawaban])->all();
                    $payload = [
                        'id' => $row->rep_id,
                        'alumni_id' => $row->alumni_id,
                        'alumni_label' => $row->alumni ? "{$row->alumni->nim} - {$row->alumni->nama_alumni}" : "Alumni #{$row->alumni_id}",
                        'periode_id' => $row->periode_id,
                        'periode_label' => $row->periode?->nama_periode ?? "Periode #{$row->periode_id}",
                        'waktu' => $row->terakhir_submit_at?->translatedFormat('j M Y H:i') ?? '-',
                        'jawaban' => $jawabanMap,
                        'update_url' => route('admin.data.update', ['jawaban', $row->rep_id]),
                    ];
                @endphp
                <tr>
                    <td style="vertical-align:top;">
                        <div style="font-weight:600;">{{ $row->alumni?->nama_alumni ?? '-' }}</div>
                        <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);margin-top:2px;">{{ $row->alumni?->nim ?? '-' }}</div>
                    </td>
                    <td style="vertical-align:top;">
                        <div style="font-weight:500;">{{ $row->periode?->nama_periode ?? '-' }}</div>
                        <div style="margin-top:6px;">
                            <span class="v-chip {{ $lengkap ? 'v-chip-acc' : 'v-chip-info' }}">
                                {{ $terjawab }}{{ $totalPertanyaan ? "/{$totalPertanyaan}" : '' }} dijawab
                            </span>
                        </div>
                    </td>
                    <td style="vertical-align:top;">
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            @foreach ($row->daftar_jawaban as $j)
                                <div style="{{ !$loop->last ? 'padding-bottom:8px;border-bottom:1px solid var(--v-divider);' : '' }}">
                                    <div style="font-size:12px;color:var(--v-text-sec);line-height:1.35;">
                                        {{ $loop->iteration }}. {{ $j->pertanyaan?->teks_pertanyaan ?? 'Pertanyaan' }}
                                    </div>
                                    <div style="font-size:13px;font-weight:500;margin-top:2px;white-space:pre-line;">{{ \Illuminate\Support\Str::limit($j->isi_jawaban, 140) }}@if ($j->pertanyaan?->jenis_jawaban === 'skala') <span class="v-caption">/ 5</span>@endif</div>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td class="font-mono" style="font-size:12px;color:var(--v-text-sec);vertical-align:top;white-space:nowrap;">
                        {{ $row->terakhir_submit_at?->translatedFormat('j M Y H:i') ?? '-' }}
                    </td>
                    <td style="vertical-align:top;">
                        <div class="v-actions">
                            <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-jawaban-detail="{{ json_encode($payload) }}">Detail</button>
                            <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-jawaban-edit="{{ json_encode($payload) }}">Ubah</button>
                            <form method="POST" action="{{ route('admin.data.destroy', ['jawaban', $row->rep_id]) }}" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="v-btn v-btn-err-outline v-btn-sm" data-delete-confirm>Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="v-empty">
                        {{ ($cari !== '' || $periodeFilter) ? 'Tidak ada jawaban yang cocok dengan filter pencarian.' : 'Belum ada jawaban survei. Tambahkan lewat tombol di atas.' }}
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>

{{-- Dialog Detail Jawaban Gabungan --}}
<dialog id="jawabanDetailDialog" class="v-dialog" style="width:min(680px, calc(100vw - 32px));">
    <form method="dialog">
        <div class="v-card-strip">
            <span>Detail Jawaban Tracer Study</span>
            <span class="font-mono" style="font-size:11px;" data-detail-waktu></span>
        </div>
        <div class="v-dialog-body">
            <div class="v-subbox" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;">
                <div>
                    <div style="font-size:12px;color:var(--v-text-sec);">Alumni</div>
                    <div style="font-weight:600;" data-detail-alumni></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--v-text-sec);">Periode</div>
                    <div style="font-weight:600;" data-detail-periode></div>
                </div>
            </div>
            <div data-detail-list style="display:flex;flex-direction:column;"></div>
        </div>
        <div class="v-dialog-foot">
            <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-detail-to-edit>Ubah jawaban</button>
            <button type="button" class="v-btn v-btn-primary v-btn-sm" data-dialog-close>Tutup</button>
        </div>
    </form>
</dialog>

{{-- Dialog Tambah / Ubah Jawaban Gabungan per Sekali Submit --}}
<dialog id="jawabanDialog" class="v-dialog" style="width:min(680px, calc(100vw - 32px));"
        data-store-url="{{ route('admin.data.store', 'jawaban') }}">
    <form method="POST" action="{{ route('admin.data.store', 'jawaban') }}">
        @csrf
        <input type="hidden" name="_method" value="POST">
        <input type="hidden" name="grouped_submit" value="1">
        <div class="v-card-strip"><span data-jawaban-title>Tambah jawaban tracer study</span></div>
        <div class="v-dialog-body">
            <div data-jawaban-create-fields style="display:flex;flex-direction:column;gap:14px;">
                <div class="v-field">
                    <label class="v-label" for="j_alumni_id">Alumni</label>
                    <select id="j_alumni_id" name="alumni_id" class="v-select" required>
                        <option value="">Pilih alumni</option>
                        @foreach ($alumniList as $a)
                            <option value="{{ $a->id }}">{{ $a->nim }} - {{ $a->nama_alumni }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="v-field">
                    <label class="v-label" for="j_periode_id">Periode Survei</label>
                    <select id="j_periode_id" name="periode_id" class="v-select" required>
                        @foreach ($periodeList as $p)
                            <option value="{{ $p->id }}" @selected((int) $periodeDefault === (int) $p->id)>{{ $p->nama_periode }}{{ $p->is_aktif ? ' (Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div data-jawaban-edit-summary class="v-subbox" style="display:none;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;">
                <div>
                    <div style="font-size:12px;color:var(--v-text-sec);">Alumni</div>
                    <div style="font-weight:600;" data-edit-alumni></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--v-text-sec);">Periode</div>
                    <div style="font-weight:600;" data-edit-periode></div>
                </div>
            </div>

            <div data-jawaban-questions style="display:flex;flex-direction:column;"></div>
        </div>
        <div class="v-dialog-foot">
            <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-dialog-close>Batal</button>
            <button type="submit" class="v-btn v-btn-primary v-btn-sm">Simpan semua jawaban</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const skemaPeriode = @json($skemaPeriode);
    const defaultPeriodeId = @json($periodeDefault);

    const detailDialog = document.getElementById('jawabanDetailDialog');
    const detailAlumni = detailDialog?.querySelector('[data-detail-alumni]');
    const detailPeriode = detailDialog?.querySelector('[data-detail-periode]');
    const detailWaktu = detailDialog?.querySelector('[data-detail-waktu]');
    const detailList = detailDialog?.querySelector('[data-detail-list]');
    const detailToEditBtn = detailDialog?.querySelector('[data-detail-to-edit]');

    const formDialog = document.getElementById('jawabanDialog');
    const form = formDialog?.querySelector('form');
    const methodInput = form?.querySelector('input[name="_method"]');
    const titleEl = formDialog?.querySelector('[data-jawaban-title]');
    const createFields = formDialog?.querySelector('[data-jawaban-create-fields]');
    const editSummary = formDialog?.querySelector('[data-jawaban-edit-summary]');
    const editAlumniEl = formDialog?.querySelector('[data-edit-alumni]');
    const editPeriodeEl = formDialog?.querySelector('[data-edit-periode]');
    const alumniSelect = document.getElementById('j_alumni_id');
    const periodeSelect = document.getElementById('j_periode_id');
    const questionsWrap = formDialog?.querySelector('[data-jawaban-questions]');

    let currentDetailPayload = null;

    const buatInfoKosong = (pesan) => {
        const box = document.createElement('div');
        box.className = 'v-subbox';
        box.style.fontSize = '13px';
        box.style.color = 'var(--v-text-sec)';
        box.textContent = pesan;
        return box;
    };

    const renderPertanyaanForm = (periodeId, nilaiMap = {}) => {
        if (!questionsWrap) return;
        questionsWrap.innerHTML = '';

        const periode = skemaPeriode[periodeId];
        if (!periode || !periode.pertanyaan || periode.pertanyaan.length === 0) {
            questionsWrap.appendChild(buatInfoKosong('Periode ini belum memiliki pertanyaan kuesioner.'));
            return;
        }

        periode.pertanyaan.forEach((p, idx) => {
            const qWrap = document.createElement('div');
            qWrap.className = 'v-q';

            const label = document.createElement('label');
            label.className = 'v-label';
            label.textContent = `${idx + 1}. ${p.teks}`;
            qWrap.appendChild(label);

            const fieldName = `j[${p.id}]`;
            const nilaiAwal = Object.prototype.hasOwnProperty.call(nilaiMap, p.id) ? String(nilaiMap[p.id]) : '';

            if (p.jenis === 'skala') {
                const scaleRow = document.createElement('div');
                scaleRow.className = 'v-scale';
                const radios = [];

                for (let i = 1; i <= 5; i++) {
                    const lbl = document.createElement('label');
                    const input = document.createElement('input');
                    input.type = 'radio';
                    input.name = fieldName;
                    input.value = String(i);
                    if (nilaiAwal === String(i)) input.checked = true;
                    radios.push(input);
                    lbl.appendChild(input);
                    lbl.appendChild(document.createTextNode(` ${i}`));
                    scaleRow.appendChild(lbl);
                }

                const clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'v-btn v-btn-ghost v-btn-sm';
                clearBtn.textContent = 'Kosongkan';
                clearBtn.addEventListener('click', () => {
                    radios.forEach((r) => { r.checked = false; });
                });
                scaleRow.appendChild(clearBtn);
                qWrap.appendChild(scaleRow);

                const cap = document.createElement('div');
                cap.className = 'v-caption';
                cap.textContent = '1 = sangat kurang, 5 = sangat baik';
                qWrap.appendChild(cap);
            } else if (p.jenis === 'pilihan') {
                const select = document.createElement('select');
                select.name = fieldName;
                select.className = 'v-select';

                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '(Kosongkan / belum dijawab)';
                select.appendChild(emptyOpt);

                (p.opsi || []).forEach((o) => {
                    const opt = document.createElement('option');
                    opt.value = o;
                    opt.textContent = o;
                    if (nilaiAwal === o) opt.selected = true;
                    select.appendChild(opt);
                });

                qWrap.appendChild(select);
            } else {
                const textarea = document.createElement('textarea');
                textarea.name = fieldName;
                textarea.rows = 2;
                textarea.maxLength = 2000;
                textarea.className = 'v-textarea';
                textarea.placeholder = 'Kosongkan jika belum dijawab';
                textarea.value = nilaiAwal;
                qWrap.appendChild(textarea);
            }

            questionsWrap.appendChild(qWrap);
        });
    };

    const bukaTambah = () => {
        if (!formDialog || !form) return;
        form.action = formDialog.getAttribute('data-store-url');
        if (methodInput) methodInput.value = 'POST';
        if (titleEl) titleEl.textContent = 'Tambah jawaban tracer study';
        if (createFields) createFields.style.display = 'flex';
        if (editSummary) editSummary.style.display = 'none';
        if (alumniSelect) {
            alumniSelect.disabled = false;
            alumniSelect.required = true;
            alumniSelect.value = '';
        }
        if (periodeSelect) {
            periodeSelect.disabled = false;
            periodeSelect.required = true;
            if (defaultPeriodeId) periodeSelect.value = String(defaultPeriodeId);
        }
        renderPertanyaanForm(periodeSelect?.value || defaultPeriodeId, {});
        formDialog.showModal();
    };

    const bukaUbah = (payload) => {
        if (!formDialog || !form || !payload) return;
        form.action = payload.update_url;
        if (methodInput) methodInput.value = 'PUT';
        if (titleEl) titleEl.textContent = 'Ubah jawaban tracer study';
        if (createFields) createFields.style.display = 'none';
        if (editSummary) editSummary.style.display = 'flex';
        if (editAlumniEl) editAlumniEl.textContent = payload.alumni_label;
        if (editPeriodeEl) editPeriodeEl.textContent = payload.periode_label;
        if (alumniSelect) {
            alumniSelect.disabled = true;
            alumniSelect.required = false;
        }
        if (periodeSelect) {
            periodeSelect.disabled = true;
            periodeSelect.required = false;
        }
        renderPertanyaanForm(payload.periode_id, payload.jawaban || {});
        formDialog.showModal();
    };

    const bukaDetail = (payload) => {
        if (!detailDialog || !payload) return;
        currentDetailPayload = payload;
        if (detailAlumni) detailAlumni.textContent = payload.alumni_label;
        if (detailPeriode) detailPeriode.textContent = payload.periode_label;
        if (detailWaktu) detailWaktu.textContent = payload.waktu;

        if (detailList) {
            detailList.innerHTML = '';
            const periode = skemaPeriode[payload.periode_id];
            const pertanyaan = periode?.pertanyaan || [];

            if (pertanyaan.length === 0) {
                detailList.appendChild(buatInfoKosong('Tidak ada pertanyaan pada periode ini.'));
            } else {
                pertanyaan.forEach((p, idx) => {
                    const item = document.createElement('div');
                    item.className = 'v-q';

                    const qText = document.createElement('div');
                    qText.style.fontSize = '12px';
                    qText.style.color = 'var(--v-text-sec)';
                    qText.textContent = `${idx + 1}. ${p.teks}`;
                    item.appendChild(qText);

                    const val = Object.prototype.hasOwnProperty.call(payload.jawaban || {}, p.id)
                        ? String(payload.jawaban[p.id])
                        : '';

                    const aText = document.createElement('div');
                    aText.style.fontSize = '14px';
                    aText.style.whiteSpace = 'pre-line';
                    if (val !== '') {
                        aText.style.fontWeight = '500';
                        aText.textContent = p.jenis === 'skala' ? `${val} / 5` : val;
                    } else {
                        aText.style.color = 'var(--v-text-sec)';
                        aText.style.fontStyle = 'italic';
                        aText.textContent = 'Belum dijawab';
                    }
                    item.appendChild(aText);
                    detailList.appendChild(item);
                });
            }
        }

        detailDialog.showModal();
    };

    periodeSelect?.addEventListener('change', () => {
        renderPertanyaanForm(periodeSelect.value, {});
    });

    document.querySelectorAll('[data-jawaban-new]').forEach((btn) => {
        btn.addEventListener('click', bukaTambah);
    });

    document.querySelectorAll('[data-jawaban-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                bukaUbah(JSON.parse(btn.getAttribute('data-jawaban-edit')));
            } catch {
                window.tampilkanToast?.('Data jawaban tidak valid.');
            }
        });
    });

    document.querySelectorAll('[data-jawaban-detail]').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                bukaDetail(JSON.parse(btn.getAttribute('data-jawaban-detail')));
            } catch {
                window.tampilkanToast?.('Data detail tidak valid.');
            }
        });
    });

    detailToEditBtn?.addEventListener('click', () => {
        detailDialog?.close();
        if (currentDetailPayload) bukaUbah(currentDetailPayload);
    });
});
</script>
@endsection
