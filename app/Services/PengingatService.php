<?php

namespace App\Services;

use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Support\Statistik;

// Logika pengingat survei, dipakai tombol admin (manual) dan perintah terjadwal (otomatis)
class PengingatService
{
    public const PESAN_DEFAULT = 'Halo {nama}, program studi mengajak Anda mengisi {periode}. Cukup beberapa menit: masuk ke JejakLulusan dengan akun alumni Anda. Terima kasih!';

    /**
     * Kirim pengingat ke semua alumni yang belum mengisi periode aktif.
     *
     * @param  int  $jedaHari  Lewati alumni yang sudah diingatkan dalam N hari terakhir (0 = tidak ada jeda)
     * @return array{terkirim:int,antre:int,gagal:int}|null  null bila belum ada periode aktif
     */
    public static function kirimKePeriodeAktif(?string $templat = null, int $jedaHari = 0): ?array
    {
        $periode = PeriodeSurvei::aktif();
        if (!$periode) {
            return null;
        }

        $templat = trim((string) $templat) ?: self::PESAN_DEFAULT;
        $hitung = ['terkirim' => 0, 'antre' => 0, 'gagal' => 0];

        foreach (Statistik::belumMengisi($periode->id) as $alumni) {
            if ($jedaHari > 0 && PengingatSurvei::where('periode_id', $periode->id)
                ->where('alumni_id', $alumni->id)
                ->where('created_at', '>=', now()->subDays($jedaHari))
                ->exists()) {
                continue;
            }

            $pesan = strtr($templat, ['{nama}' => $alumni->nama_alumni, '{periode}' => $periode->nama_periode]);
            $status = FonnteService::kirim($alumni->no_whatsapp, $pesan);
            PengingatSurvei::create(['periode_id' => $periode->id, 'alumni_id' => $alumni->id, 'pesan' => $pesan, 'status' => $status]);
            $hitung[$status]++;
        }

        return $hitung;
    }
}
