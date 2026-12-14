{{-- Diagram donat sebaran status alumni (CSS murni, tanpa library). Butuh: $status (kunci => jumlah) --}}
@php
    $warna = ['bekerja' => '#22C55E', 'wirausaha' => '#3D6BFF', 'studi_lanjut' => '#6B7399', 'mencari_kerja' => '#EAB308'];
    $total = max(1, (int) collect($status)->sum());
    $awal = 0; $potong = [];
    foreach (\App\Models\Alumni::STATUS as $k => $label) {
        $n = (int) ($status[$k] ?? 0);
        $akhir = $awal + $n / $total * 100;
        if ($n > 0) $potong[] = "{$warna[$k]} {$awal}% {$akhir}%";
        $awal = $akhir;
    }
    $gradien = $potong ? implode(', ', $potong) : 'var(--v-divider) 0% 100%';
@endphp
<div class="v-donut-wrap">
    <div class="v-donut" style="background:conic-gradient({{ $gradien }});" role="img" aria-label="Sebaran status alumni"></div>
    <div class="v-legend">
        @foreach (\App\Models\Alumni::STATUS as $k => $label)
            <div><i style="background:{{ $warna[$k] }};"></i>{{ $label }} <span class="font-mono" style="color:var(--v-text-sec);">({{ (int) ($status[$k] ?? 0) }})</span></div>
        @endforeach
    </div>
</div>
