<?php

use Illuminate\Console\Scheduling\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled work (cron)
|--------------------------------------------------------------------------
| One system cron entry drives all of this:
|
|   * * * * * cd /path-to-nexora && php artisan schedule:run >> /dev/null 2>&1
*/

return function (Schedule $schedule) {

    /* ---- Data pipeline ---- */

    $schedule->command('nexora:sync-sources')
        ->hourly()
        ->withoutOverlapping(30)
        ->onOneServer()
        ->appendOutputTo(storage_path('logs/scheduler.log'));

    $schedule->job(new App\Jobs\EvaluateAlertRules)
        ->everyThirtyMinutes()
        ->withoutOverlapping();

    $schedule->command('nexora:generate-insights --range=7d')
        ->dailyAt('05:30')
        ->onOneServer();

    $schedule->command('nexora:build-forecasts --days=90')
        ->dailyAt('06:00')
        ->onOneServer()
        ->runInBackground();

    /* ---- Customer communication ---- */

    $schedule->command('nexora:weekly-digest')
        ->weeklyOn(1, '08:00')          // Monday morning
        ->onOneServer();

    $schedule->command('nexora:run-scheduled-reports')
        ->everyFifteenMinutes()
        ->withoutOverlapping();

    $schedule->command('nexora:publish-posts')
        ->everyFiveMinutes();

    /* ---- Billing ---- */

    $schedule->command('nexora:process-renewals')
        ->dailyAt('02:00')
        ->onOneServer()
        ->emailOutputOnFailure(config('nexora.brand.support'));

    $schedule->command('nexora:invoice-reminders')
        ->dailyAt('09:00')
        ->onOneServer();

    /* ---- Housekeeping ---- */

    $schedule->command('nexora:prune-records')
        ->dailyAt('03:15')
        ->onOneServer();

    $schedule->command('queue:prune-batches --hours=48')->daily();
    $schedule->command('queue:prune-failed --hours=336')->daily();
    $schedule->command('auth:clear-resets')->everyFifteenMinutes();
    $schedule->command('model:prune')->daily();
};
