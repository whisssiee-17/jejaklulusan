<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

// Integrasi API eksternal: Fonnte (WhatsApp gateway). Tanpa token, pengingat hanya dicatat dengan status "antre".
class FonnteService
{
    public static function normalisasiNomor(?string $nomor): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $nomor);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    public static function linkWa(?string $nomor, string $pesan): ?string
    {
        $target = self::normalisasiNomor($nomor);
        if (!$target) {
            return null;
        }

        return 'https://wa.me/' . $target . '?text=' . rawurlencode($pesan);
    }

    public static function kirim(?string $nomor, string $pesan): string
    {
        $token = config('services.fonnte.token');
        if (!$token || !$nomor) {
            return 'antre';
        }

        try {
            $res = Http::timeout(15)->withHeaders(['Authorization' => $token])->asForm()
                ->post('https://api.fonnte.com/send', ['target' => $nomor, 'message' => $pesan]);

            return $res->successful() && $res->json('status') ? 'terkirim' : 'gagal';
        } catch (\Throwable $e) {
            return 'gagal';
        }
    }
}
