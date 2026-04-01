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
        $schedule->command('app:sync-google-sheet')->everyTenMinutes();
        $schedule->command('app:check-low-stock-products')->dailyAt('02:00');
        $schedule->command('app:check-losing-products')->dailyAt('03:00');
        $schedule->command('app:check-call-counter')->dailyAt('04:00');
        $schedule->command('app:send-order-reminders')->everyFifteenMinutes();
        $schedule->command('app:check-reconfirmed-orders')->hourly();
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
