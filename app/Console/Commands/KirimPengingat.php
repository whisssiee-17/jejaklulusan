<?php

namespace App\Console\Commands;

use App\Models\PeriodeSurvei;
use App\Services\PengingatService;
use Illuminate\Console\Command;

// Pengingat otomatis untuk alumni yang belum mengisi periode survei aktif.
// Dijadwalkan mingguan di App\Console\Kernel. Manual: php artisan jejak:kirim-pengingat --jeda=7
class KirimPengingat extends Command
{
    protected $signature = 'jejak:kirim-pengingat {--jeda=7 : Lewati alumni yang sudah diingatkan dalam N hari terakhir} {--pesan= : Templat pesan, kosongkan untuk pesan bawaan}';

    protected $description = 'Kirim pengingat otomatis ke alumni yang belum mengisi periode survei aktif';

    public function handle(): int
    {
        $periode = PeriodeSurvei::aktif();
        if (!$periode) {
            $this->warn('Belum ada periode survei aktif. Tidak ada pengingat yang dikirim.');
            return self::SUCCESS;
        }

        if ($periode->tanggal_selesai && now()->startOfDay()->gt($periode->tanggal_selesai)) {
            $this->warn("Periode \"{$periode->nama_periode}\" sudah lewat tanggal selesai. Tidak ada pengingat yang dikirim.");
            return self::SUCCESS;
        }

        $hitung = PengingatService::kirimKePeriodeAktif($this->option('pesan'), max(0, (int) $this->option('jeda')));

        $this->info("Pengingat \"{$periode->nama_periode}\": {$hitung['terkirim']} terkirim, {$hitung['antre']} dicatat (antre), {$hitung['gagal']} gagal, {$hitung['dilewati']} dilewati (jeda).");
        return self::SUCCESS;
    }
}
