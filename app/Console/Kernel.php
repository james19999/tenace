<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Models\CourierLiveLocation;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('service-cases:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('customer-loyalty:recalculate')->dailyAt('02:15')->withoutOverlapping();
        $schedule->command('finance:backup')->dailyAt('01:45')->withoutOverlapping();
        $schedule->command('finance:notify-loan-due')->dailyAt('08:00')->withoutOverlapping();
        $schedule->command('finance:send-daily-summary')->dailyAt('20:00')->timezone('Africa/Lome')->withoutOverlapping();
        $schedule->command('couriers:purge-location-history')->dailyAt('00:05')->timezone('Africa/Lome')->withoutOverlapping();
        $schedule->command('attendance:morning-summary')->dailyAt('09:15')->timezone('Africa/Lome')->withoutOverlapping();
        $schedule->command('attendance:close-forgotten')->dailyAt('23:59')->timezone('Africa/Lome')->withoutOverlapping();
        $schedule->command('couriers:deactivate-for-night')->dailyAt('00:00')->timezone('Africa/Lome')->withoutOverlapping();
        $schedule->call(fn () => CourierLiveLocation::query()->where('recorded_at', '<', now()->subMinutes(3))->delete())
            ->everyMinute()->name('couriers:purge-expired-live-locations')->withoutOverlapping();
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
