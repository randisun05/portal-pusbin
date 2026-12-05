<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Integrasi PUSBIN (INTEGRASI.md A7): jadwal per dataset diatur di konsol (integrasi_dataset.jadwal_cron).
        $schedule->command('integrasi:kirim')->everyMinute()->withoutOverlapping();
        $schedule->command('integrasi:sinkron-referensi --usulkan=POR')->dailyAt('01:30')->withoutOverlapping();
        $schedule->command('integrasi:normalisasi-kegiatan')->dailyAt('01:45')->withoutOverlapping();
        $schedule->command('integrasi:normalisasi-peserta')->dailyAt('01:50')->withoutOverlapping();
        $schedule->command('integrasi:sinkron-jadwal-ukom')->hourly()->withoutOverlapping();
        $schedule->command('integrasi:rekonsiliasi')->dailyAt('03:00');
        $schedule->command('integrasi:pangkas-log')->dailyAt('02:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
