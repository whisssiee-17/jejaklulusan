@extends('layouts.app')

@section('title', 'Kirim Pengingat - JejakLulusan')
@section('breadcrumb', 'Staff Prodi / Kirim Pengingat')

@php
    $contohAlumni = $belum->first();
    $batasLabel = $periode?->tanggal_selesai ? $periode->tanggal_selesai->translatedFormat('j F Y') : '-';
    $statusChip = [
        'terkirim' => ['label' => 'Terkirim', 'class' => 'v-chip-acc'],
        'antre' => ['label' => 'Antre', 'class' => 'v-chip-warn'],
        'gagal' => ['label' => 'Gagal', 'class' => 'v-chip-err'],
    ];
    $templatCepat = [
        [
            'nama' => 'Ajakan standar',
            'isi' => \App\Services\PengingatService::PESAN_DEFAULT,
        ],
        [
            'nama' => 'Pengingat batas waktu',
            'isi' => 'Halo {nama} ({nim}), pengisian {periode} ditutup pada {batas}. Mohon luangkan waktu sejenak untuk mengisi kuesioner di JejakLulusan. Terima kasih!',
        ],
        [
            'nama' => 'Singkat & ramah',
            'isi' => 'Halo {nama}, lulusan {tahun_lulus}. Kami menunggu partisipasi Anda pada {periode} di portal JejakLulusan sebelum {batas}.',
        ],
    ];
    $contohData = $contohAlumni ? [
        'nama' => $contohAlumni->nama_alumni,
        'nim' => $contohAlumni->nim,
        'tahun_lulus' => (string) $contohAlumni->tahun_lulus,
        'periode' => $periode->nama_periode,
        'batas' => $batasLabel,
    ] : null;
@endphp

@section('content')
<div class="v-page-header">
    <div>
        <h1 class="v-h2">Pengingat pengisian tracer study</h1>
        <p class="v-sub" style="margin-top:4px;">Kelola dan kirim pengingat kepada alumni yang belum mengisi periode aktif.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if ($periode && $riwayatStats['gagal'] > 0)
            <form method="POST" action="{{ route('admin.pengingat.ulang-gagal') }}" style="margin:0;">
                @csrf
                <button type="submit" class="v-btn v-btn-secondary">Kirim ulang gagal ({{ $riwayatStats['gagal'] }})</button>
            </form>
        @endif
        <a href="{{ route('admin.data', 'pengingat') }}" class="v-btn v-btn-secondary">Riwayat lengkap</a>
    </div>
</div>

@if (!$periode)
    <div class="v-subbox">Belum ada periode aktif. <a href="{{ route('admin.data', 'periode') }}" style="text-decoration:underline;">Aktifkan satu periode survei</a> lebih dulu.</div>
@else
    <div class="v-grid-4">
        <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
            <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">BELUM MENGISI</div>
            <div class="v-h1" style="color:var(--status-crit-solid);">{{ $belum->count() }}</div>
            <div style="font-size:12px;color:var(--v-text-sec);">{{ $periode->nama_periode }} • {{ $belumPernah }} belum diingatkan</div>
        </div>
        <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
            <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">KONTAK WHATSAPP</div>
            <div class="v-h1" style="color:var(--v-sage);">{{ $punyaWa }}</div>
            <div style="font-size:12px;color:var(--v-text-sec);">{{ $tanpaWa }} alumni belum ada nomor WA</div>
        </div>
        <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
            <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">RIWAYAT PERIODE INI</div>
            <div class="v-h1">{{ $riwayatStats['total'] }}</div>
            <div style="font-size:12px;color:var(--v-text-sec);">{{ $riwayatStats['terkirim'] }} terkirim · {{ $riwayatStats['antre'] }} antre · {{ $riwayatStats['gagal'] }} gagal</div>
        </div>
        <div class="v-card" style="display:flex;flex-direction:column;gap:8px;">
            <div style="font-size:12px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);">GATEWAY WHATSAPP</div>
            <div class="v-h3" style="margin-top:4px;color:{{ $tokenAda ? 'var(--v-sage)' : 'var(--status-warn-text)' }};">
                {{ $tokenAda ? 'Fonnte Aktif' : 'Mode Antre' }}
            </div>
            <div style="font-size:12px;color:var(--v-text-sec);">
                {{ $tokenAda ? 'Pesan dikirim otomatis via WhatsApp dan portal.' : 'Tanpa FONNTE_TOKEN, tampil di portal & bisa chat manual.' }}
            </div>
        </div>
    </div>

    @if ($belum->isNotEmpty())
    <form method="POST" action="{{ route('admin.pengingat.kirim') }}" id="formPengingat" style="display:flex;flex-direction:column;gap:20px;">
        @csrf
        <input type="hidden" name="pilih_target" value="1">

        <div class="v-card-stripped">
            <div class="v-card-strip">
                <span>Susun pesan pengingat</span>
                <span class="font-mono" style="font-size:11px;" id="charCounter">0 / 500</span>
            </div>
            <div class="v-card-body" style="display:flex;flex-direction:column;gap:14px;">
                <div>
                    <div class="v-caption" style="margin-bottom:6px;">Templat cepat</div>
                    <div class="v-filter-row">
                        @foreach ($templatCepat as $idx => $tpl)
                            <button type="button" class="v-filter-chip {{ $idx === 0 ? 'active' : '' }}" data-template-btn data-template="{{ $tpl['isi'] }}">{{ $tpl['nama'] }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="v-field">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                        <label class="v-label" for="pesan">Isi pesan</label>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                            <span class="v-caption">Sisipkan:</span>
                            @foreach (['{nama}', '{nim}', '{tahun_lulus}', '{periode}', '{batas}'] as $var)
                                <button type="button" class="v-btn v-btn-ghost v-btn-sm" style="height:26px;padding:0 8px;font-size:11px;" data-insert-var="{{ $var }}">{{ $var }}</button>
                            @endforeach
                        </div>
                    </div>
                    <textarea id="pesan" name="pesan" rows="4" maxlength="500" class="v-textarea">{{ old('pesan', $pesan) }}</textarea>
                </div>

                <div class="v-subbox" style="padding:12px 14px;">
                    <div style="font-size:11px;font-weight:600;letter-spacing:0.5px;color:var(--v-text-sec);margin-bottom:4px;">PRATINJAU PESAN (CONTOH: {{ strtoupper($contohAlumni->nama_alumni) }})</div>
                    <div id="previewPesan" style="font-size:13px;white-space:pre-line;"></div>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-top:4px;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <label for="jeda_hari" class="v-caption" style="white-space:nowrap;">Jeda pengiriman:</label>
                        <select id="jeda_hari" name="jeda_hari" class="v-select" style="width:auto;min-width:250px;height:38px;">
                            <option value="0" @selected((int) old('jeda_hari', 0) === 0)>Kirim semua yang dipilih (tanpa jeda)</option>
                            <option value="3" @selected((int) old('jeda_hari', 0) === 3)>Lewati yang diingatkan &lt; 3 hari</option>
                            <option value="7" @selected((int) old('jeda_hari', 0) === 7)>Lewati yang diingatkan &lt; 7 hari</option>
                            <option value="14" @selected((int) old('jeda_hari', 0) === 14)>Lewati yang diingatkan &lt; 14 hari</option>
                        </select>
                    </div>
                    <button type="submit" class="v-btn v-btn-primary" id="submitPengingatBtn">
                        Kirim ke <span data-selected-count>{{ $belum->count() }}</span> alumni terpilih
                    </button>
                </div>
            </div>
        </div>

        <div class="v-table-card">
            <div style="padding:16px 20px;border-bottom:1px solid var(--v-border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <div>
                    <div class="v-h4">Daftar target alumni ({{ $belum->count() }})</div>
                    <div class="v-caption">Centang alumni yang ingin dikirimi pengingat.</div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="search" id="filterCari" class="v-input" placeholder="Cari NIM atau nama..." style="width:200px;height:36px;">
                    <select id="filterTahun" class="v-select" style="width:auto;min-width:130px;height:36px;">
                        <option value="">Semua tahun</option>
                        @foreach ($tahunList as $thn)
                            <option value="{{ $thn }}">Lulus {{ $thn }}</option>
                        @endforeach
                    </select>
                    <select id="filterStatus" class="v-select" style="width:auto;min-width:170px;height:36px;">
                        <option value="">Semua status</option>
                        <option value="belum">Belum pernah diingatkan</option>
                        <option value="sudah">Sudah pernah diingatkan</option>
                        <option value="punya_wa">Punya nomor WA</option>
                        <option value="tanpa_wa">Tanpa nomor WA</option>
                    </select>
                </div>
            </div>

            <div style="padding:10px 20px;background:var(--v-subtle);border-bottom:1px solid var(--v-border);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-select-mode="visible">Pilih terlihat</button>
                    <button type="button" class="v-btn v-btn-secondary v-btn-sm" data-select-mode="belum">Pilih yang belum diingatkan</button>
                    <button type="button" class="v-btn v-btn-ghost v-btn-sm" data-select-mode="none">Kosongkan</button>
                </div>
                <span class="v-caption" id="visibleInfo">Menampilkan {{ $belum->count() }} dari {{ $belum->count() }} alumni</span>
            </div>

            <div class="v-table-wrap">
                <table class="v-table">
                    <thead>
                        <tr>
                            <th style="width:44px;"><input type="checkbox" id="checkAllVisible" checked aria-label="Pilih semua alumni terlihat" style="width:16px;height:16px;accent-color:var(--v-sage);"></th>
                            <th>Alumni</th>
                            <th style="width:110px;">Tahun lulus</th>
                            <th>WhatsApp</th>
                            <th style="width:210px;">Riwayat periode ini</th>
                            <th style="width:120px;"></th>
                        </tr>
                    </thead>
                    <tbody id="targetBody">
                    @foreach ($belum as $a)
                        @php
                            $terakhir = $a->pengingat_terakhir;
                            $chip = $terakhir ? ($statusChip[$terakhir->status] ?? ['label' => $terakhir->status, 'class' => 'v-chip-neutral']) : null;
                            $pesanPreview = \App\Services\PengingatService::formatPesan($pesan, $a, $periode);
                            $waLink = \App\Services\FonnteService::linkWa($a->no_whatsapp, $pesanPreview);
                        @endphp
                        <tr class="target-row"
                            data-nama="{{ strtolower($a->nama_alumni) }}"
                            data-nim="{{ strtolower($a->nim) }}"
                            data-tahun="{{ $a->tahun_lulus }}"
                            data-pernah="{{ $a->jumlah_pengingat > 0 ? '1' : '0' }}"
                            data-wa="{{ $a->no_whatsapp ? '1' : '0' }}">
                            <td>
                                <input type="checkbox" name="alumni_ids[]" value="{{ $a->id }}" class="target-check"
                                       @checked(!is_array(old('alumni_ids')) || in_array((string) $a->id, array_map('strval', old('alumni_ids', [])), true))
                                       style="width:16px;height:16px;accent-color:var(--v-sage);">
                            </td>
                            <td>
                                <div style="font-weight:600;">{{ $a->nama_alumni }}</div>
                                <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">{{ $a->nim }}</div>
                            </td>
                            <td class="font-mono">{{ $a->tahun_lulus }}</td>
                            <td class="font-mono" style="font-size:13px;{{ $a->no_whatsapp ? '' : 'color:var(--status-crit-text);' }}">
                                {{ $a->no_whatsapp ?: 'belum ada nomor' }}
                            </td>
                            <td>
                                @if ($terakhir)
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <span class="v-chip {{ $chip['class'] }}">{{ $chip['label'] }}</span>
                                        <span class="font-mono" style="font-size:11px;color:var(--v-text-sec);">{{ $a->jumlah_pengingat }}x</span>
                                    </div>
                                    <div class="v-caption" style="margin-top:3px;">{{ $terakhir->created_at->diffForHumans() }}</div>
                                @else
                                    <span class="v-chip v-chip-neutral">Belum pernah</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                @if ($waLink)
                                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="v-btn v-btn-ghost v-btn-sm"
                                       data-wa-link
                                       data-nama="{{ $a->nama_alumni }}"
                                       data-nim="{{ $a->nim }}"
                                       data-tahun="{{ $a->tahun_lulus }}"
                                       data-nomor="{{ \App\Services\FonnteService::normalisasiNomor($a->no_whatsapp) }}">Chat WA</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
    @else
        <div class="v-subbox" style="border-color:var(--v-sage);background:var(--status-acc-bg);color:var(--status-acc-text);">✓ Semua alumni sudah mengisi {{ $periode->nama_periode }}.</div>
    @endif

    @if ($riwayatTerbaru->isNotEmpty())
    <div class="v-table-card">
        <div style="padding:16px 20px;border-bottom:1px solid var(--v-border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
                <div class="v-h4">Riwayat pengingat terbaru</div>
                <div class="v-caption">8 catatan pengingat terakhir pada {{ $periode->nama_periode }}.</div>
            </div>
            <a href="{{ route('admin.data', 'pengingat') }}" class="v-btn v-btn-ghost v-btn-sm">Lihat semua</a>
        </div>
        <div class="v-table-wrap">
            <table class="v-table">
                <thead>
                    <tr>
                        <th style="width:190px;">Penerima</th>
                        <th>Pesan</th>
                        <th style="width:110px;">Status</th>
                        <th style="width:140px;">Waktu</th>
                        <th style="width:120px;"></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($riwayatTerbaru as $r)
                    @php $chip = $statusChip[$r->status] ?? ['label' => $r->status, 'class' => 'v-chip-neutral']; @endphp
                    <tr>
                        <td>
                            <div style="font-weight:500;">{{ $r->alumni?->nama_alumni ?? '-' }}</div>
                            <div class="font-mono" style="font-size:12px;color:var(--v-text-sec);">{{ $r->alumni?->nim ?? '-' }}</div>
                        </td>
                        <td style="font-size:13px;">{{ \Illuminate\Support\Str::limit($r->pesan, 100) }}</td>
                        <td><span class="v-chip {{ $chip['class'] }}">{{ $chip['label'] }}</span></td>
                        <td class="font-mono" style="font-size:12px;color:var(--v-text-sec);">{{ $r->created_at->translatedFormat('j M Y H:i') }}</td>
                        <td style="text-align:right;">
                            @if ($r->status === 'gagal' || ($tokenAda && $r->status === 'antre'))
                                <form method="POST" action="{{ route('admin.pengingat.ulang', $r->id) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="v-btn v-btn-secondary v-btn-sm">Kirim ulang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endif

@if ($periode && $belum->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', () => {
    const textarea = document.getElementById('pesan');
    const previewEl = document.getElementById('previewPesan');
    const counterEl = document.getElementById('charCounter');
    const submitBtn = document.getElementById('submitPengingatBtn');
    const countSpan = submitBtn?.querySelector('[data-selected-count]');

    const filterCari = document.getElementById('filterCari');
    const filterTahun = document.getElementById('filterTahun');
    const filterStatus = document.getElementById('filterStatus');
    const checkAll = document.getElementById('checkAllVisible');
    const visibleInfo = document.getElementById('visibleInfo');

    const rows = Array.from(document.querySelectorAll('.target-row'));
    const contoh = @json($contohData);

    const formatTeks = (tpl, data) => {
        const isi = (tpl || '').trim() || @json(\App\Services\PengingatService::PESAN_DEFAULT);
        return isi
            .replaceAll('{nama}', data.nama)
            .replaceAll('{nim}', data.nim)
            .replaceAll('{tahun_lulus}', data.tahun_lulus)
            .replaceAll('{periode}', data.periode)
            .replaceAll('{batas}', data.batas);
    };

    const perbaruiPratinjau = () => {
        const val = textarea?.value || '';
        if (counterEl) counterEl.textContent = `${val.length} / 500`;
        if (previewEl) previewEl.textContent = formatTeks(val, contoh);

        document.querySelectorAll('[data-wa-link]').forEach((a) => {
            const nomor = a.getAttribute('data-nomor');
            if (!nomor) return;
            const teks = formatTeks(val, {
                nama: a.getAttribute('data-nama') || '',
                nim: a.getAttribute('data-nim') || '',
                tahun_lulus: a.getAttribute('data-tahun') || '',
                periode: contoh.periode,
                batas: contoh.batas,
            });
            a.href = `https://wa.me/${nomor}?text=${encodeURIComponent(teks)}`;
        });
    };

    const perbaruiHitungan = () => {
        const terpilih = rows.filter((r) => r.querySelector('.target-check')?.checked).length;
        if (countSpan) countSpan.textContent = String(terpilih);
        if (submitBtn) submitBtn.disabled = terpilih === 0;

        const terlihat = rows.filter((r) => r.style.display !== 'none');
        if (checkAll) {
            const semuaTerlihatDicentang = terlihat.length > 0 && terlihat.every((r) => r.querySelector('.target-check')?.checked);
            checkAll.checked = semuaTerlihatDicentang;
        }
        if (visibleInfo) {
            visibleInfo.textContent = `Menampilkan ${terlihat.length} dari ${rows.length} alumni (${terpilih} dipilih)`;
        }
    };

    const terapkanFilter = () => {
        const q = (filterCari?.value || '').trim().toLowerCase();
        const thn = filterTahun?.value || '';
        const st = filterStatus?.value || '';

        rows.forEach((row) => {
            const nama = row.getAttribute('data-nama') || '';
            const nim = row.getAttribute('data-nim') || '';
            const tahun = row.getAttribute('data-tahun') || '';
            const pernah = row.getAttribute('data-pernah') === '1';
            const wa = row.getAttribute('data-wa') === '1';

            let cocok = true;
            if (q && !nama.includes(q) && !nim.includes(q)) cocok = false;
            if (thn && tahun !== thn) cocok = false;
            if (st === 'belum' && pernah) cocok = false;
            if (st === 'sudah' && !pernah) cocok = false;
            if (st === 'punya_wa' && !wa) cocok = false;
            if (st === 'tanpa_wa' && wa) cocok = false;

            row.style.display = cocok ? '' : 'none';
        });

        perbaruiHitungan();
    };

    document.querySelectorAll('[data-template-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-template-btn]').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            if (textarea) {
                textarea.value = btn.getAttribute('data-template') || '';
                perbaruiPratinjau();
            }
        });
    });

    document.querySelectorAll('[data-insert-var]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!textarea) return;
            const token = btn.getAttribute('data-insert-var') || '';
            const start = textarea.selectionStart ?? textarea.value.length;
            const end = textarea.selectionEnd ?? textarea.value.length;
            textarea.value = textarea.value.slice(0, start) + token + textarea.value.slice(end);
            textarea.focus();
            textarea.setSelectionRange(start + token.length, start + token.length);
            perbaruiPratinjau();
        });
    });

    document.querySelectorAll('[data-select-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-select-mode');
            rows.forEach((row) => {
                const cb = row.querySelector('.target-check');
                if (!cb) return;
                if (mode === 'none') {
                    cb.checked = false;
                } else if (mode === 'visible') {
                    if (row.style.display !== 'none') cb.checked = true;
                } else if (mode === 'belum') {
                    cb.checked = row.getAttribute('data-pernah') === '0';
                }
            });
            perbaruiHitungan();
        });
    });

    checkAll?.addEventListener('change', () => {
        rows.forEach((row) => {
            if (row.style.display === 'none') return;
            const cb = row.querySelector('.target-check');
            if (cb) cb.checked = checkAll.checked;
        });
        perbaruiHitungan();
    });

    rows.forEach((row) => {
        row.querySelector('.target-check')?.addEventListener('change', perbaruiHitungan);
    });

    textarea?.addEventListener('input', perbaruiPratinjau);
    filterCari?.addEventListener('input', terapkanFilter);
    filterTahun?.addEventListener('change', terapkanFilter);
    filterStatus?.addEventListener('change', terapkanFilter);

    perbaruiPratinjau();
    perbaruiHitungan();
});
</script>
@endif
@endsection
