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
        $schedule->command('transactions:sync-pending-midtrans --limit=50')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        $schedule->command('transactions:expire-stale-pending --hours=24 --limit=100')
            ->hourly()
            ->withoutOverlapping();

        $schedule->command('backup:run --dir=./backups')
            ->dailyAt('02:00')
            ->withoutOverlapping();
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
