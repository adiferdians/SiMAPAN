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
        // Pengingat untuk petugas rapat. Butuh scheduler aktif: php artisan schedule:run tiap menit
        // (Linux/aaPanel: cron "* * * * * cd /path/simapan && php artisan schedule:run"; Windows: Task Scheduler).
        $schedule->command('risalah:kirim-pengingat')->dailyAt('15:00');              // H-1
        $schedule->command('risalah:kirim-pengingat --sejam')->everyFiveMinutes();    // 1 jam sebelum rapat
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
