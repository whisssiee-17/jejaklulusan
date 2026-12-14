<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Pengingat otomatis: setiap Senin 08.00, alumni yang sudah diingatkan <7 hari terakhir dilewati.
        // Butuh scheduler berjalan: `php artisan schedule:work` (lokal) atau cron `* * * * * php artisan schedule:run` (server).
        $schedule->command('jejak:kirim-pengingat --jeda=7')->weeklyOn(1, '08:00')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
