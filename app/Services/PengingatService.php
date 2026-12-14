<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Support\Statistik;

// Logika pengingat survei, dipakai tombol admin (manual) dan perintah terjadwal (otomatis)
class PengingatService
{
    public const PESAN_DEFAULT = 'Halo {nama}, program studi mengajak Anda mengisi {periode}. Cukup beberapa menit: masuk ke JejakLulusan dengan akun alumni Anda. Terima kasih!';

    public static function formatPesan(?string $templat, Alumni $alumni, PeriodeSurvei $periode): string
    {
        $isi = trim((string) $templat) ?: self::PESAN_DEFAULT;

        return strtr($isi, [
            '{nama}' => $alumni->nama_alumni,
            '{nim}' => $alumni->nim,
            '{tahun_lulus}' => (string) $alumni->tahun_lulus,
            '{periode}' => $periode->nama_periode,
            '{batas}' => $periode->tanggal_selesai ? $periode->tanggal_selesai->translatedFormat('j F Y') : '-',
        ]);
    }

    /**
     * Kirim pengingat ke alumni yang belum mengisi periode aktif.
     *
     * @param  int  $jedaHari  Lewati alumni yang sudah diingatkan dalam N hari terakhir (0 = tidak ada jeda)
     * @param  array<int>|null  $alumniIds  Batasi hanya untuk ID alumni tertentu (null = semua yang belum mengisi)
     * @return array{terkirim:int,antre:int,gagal:int,dilewati:int}|null  null bila belum ada periode aktif
     */
    public static function kirimKePeriodeAktif(?string $templat = null, int $jedaHari = 0, ?array $alumniIds = null): ?array
    {
        $periode = PeriodeSurvei::aktif();
        if (!$periode) {
            return null;
        }

        $hitung = ['terkirim' => 0, 'antre' => 0, 'gagal' => 0, 'dilewati' => 0];
        $target = Statistik::belumMengisi($periode->id);
        if ($alumniIds !== null) {
            $idMap = array_flip(array_map('intval', $alumniIds));
            $target = $target->filter(fn ($a) => isset($idMap[(int) $a->id]));
        }

        $sudahBaruIni = $jedaHari > 0
            ? PengingatSurvei::where('periode_id', $periode->id)
                ->where('created_at', '>=', now()->subDays($jedaHari))
                ->pluck('alumni_id')
                ->flip()
            : collect();

        foreach ($target as $alumni) {
            if ($sudahBaruIni->has($alumni->id)) {
                $hitung['dilewati']++;
                continue;
            }

            $pesan = self::formatPesan($templat, $alumni, $periode);
            $status = FonnteService::kirim($alumni->no_whatsapp, $pesan);
            PengingatSurvei::create([
                'periode_id' => $periode->id,
                'alumni_id' => $alumni->id,
                'pesan' => $pesan,
                'status' => $status,
            ]);
            $hitung[$status]++;
        }

        return $hitung;
    }

    public static function kirimUlang(PengingatSurvei $pengingat): string
    {
        $pengingat->loadMissing('alumni');
        $status = FonnteService::kirim($pengingat->alumni?->no_whatsapp, $pengingat->pesan);
        $pengingat->update(['status' => $status]);

        return $status;
    }
}
