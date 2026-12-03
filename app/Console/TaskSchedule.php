<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;

/**
 * The application's scheduled tasks. The dashboard reads whatever is registered
 * on the Schedule at runtime; this is simply where this app registers its own.
 */
class TaskSchedule
{
    public function __invoke(Schedule $schedule): void
    {
        $schedule->command('jobs:watch')->everyMinute()->name('Watch for missed runs')->withoutOverlapping(5);
        $schedule->command('jobs:prune-history')->dailyAt('03:30')->name('Prune run history');

        $schedule->command('demo:heartbeat')->everyFiveMinutes()->name('Heartbeat');
        $schedule->command('demo:sync-feed')->everyFifteenMinutes()->name('Sync partner feed');
        $schedule->command('demo:rotate-exports')->dailyAt('02:00')->name('Rotate export files');
        $schedule->command('reports:digest daily')->dailyAt('06:00')->name('Daily digest');
        $schedule->command('reports:digest weekly')->weeklyOn(1, '07:00')->name('Weekly digest');

        $schedule->call(function () {
            Cache::put('dashboard:warm', now()->toIso8601String(), 3600);
            echo 'Cache warmed at '.now()->toTimeString();
        })->hourly()->name('Warm cache');
    }
}
