<?php

namespace App\Support;

use App\Models\Alumni;
use App\Models\PekerjaanAlumni;
use Illuminate\Support\Collection;

// Perhitungan rekap yang dipakai halaman guest, admin, dan Kaprodi
class Statistik
{
    /** Alumni yang sudah menjawab minimal satu pertanyaan pada periode tertentu */
    private static function sudahMengisi(int $periodeId)
    {
        return fn ($q) => $q->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', $periodeId));
    }

    /** @return array{isi:int,total:int,persen:int} */
    public static function partisipasi(?int $periodeId): array
    {
        $total = Alumni::count();
        $isi = $periodeId ? Alumni::whereHas('jawaban', self::sudahMengisi($periodeId))->count() : 0;

        return ['isi' => $isi, 'total' => $total, 'persen' => $total ? (int) round($isi / $total * 100) : 0];
    }

    public static function belumMengisi(int $periodeId): Collection
    {
        return Alumni::whereDoesntHave('jawaban', self::sudahMengisi($periodeId))->orderBy('nama_alumni')->get();
    }

    /** Ringkasan umum: status alumni, kesesuaian pekerjaan, rata-rata waktu tunggu */
    public static function ringkasan(): array
    {
        $status = Alumni::selectRaw('status_saat_ini, COUNT(*) n')->groupBy('status_saat_ini')->pluck('n', 'status_saat_ini');
        $kesesuaian = PekerjaanAlumni::selectRaw('kesesuaian, COUNT(*) n')->groupBy('kesesuaian')->pluck('n', 'kesesuaian');
        $totalKerja = (int) $kesesuaian->sum();

        return [
            'total_alumni' => Alumni::count(),
            'status' => $status,
            'kesesuaian' => $kesesuaian,
            'total_pekerjaan' => $totalKerja,
            'persen_sesuai' => $totalKerja ? (int) round(($kesesuaian['sesuai'] ?? 0) / $totalKerja * 100) : 0,
            'rata_tunggu' => PekerjaanAlumni::whereNotNull('waktu_tunggu_bulan')->avg('waktu_tunggu_bulan'),
        ];
    }
}
