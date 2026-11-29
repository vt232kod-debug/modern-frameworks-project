<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. A single system cron entry runs the Laravel scheduler every minute:
|   * * * * * cd /path/to/Laravel && php artisan schedule:run >> /dev/null 2>&1
| For local development: php artisan schedule:work
*/

Schedule::command('orders:expire-reservations')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/scheduler.log'));

Schedule::command('promo-codes:deactivate')
    ->dailyAt('00:05')
    ->appendOutputTo(storage_path('logs/scheduler.log'));
