<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('transactions:sync-pending-midtrans --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('transactions:expire-stale-pending --hours=24 --limit=100')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('backup:run --dir=./backups')
    ->dailyAt('02:00')
    ->withoutOverlapping();
