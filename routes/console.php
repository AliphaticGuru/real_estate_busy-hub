<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cron-friendly commands for one-container hosting: the host runs
// `php artisan schedule:run` once a minute.
if ((string) config('queue.default') !== 'sync') {
    Schedule::command('queue:work --stop-when-empty --max-time=50')
        ->everyMinute()
        ->withoutOverlapping();
}

if (config('app.backup_mode') === 'direct') {
    Schedule::exec('/usr/local/bin/backup.sh')
        ->dailyAt('02:15')
        ->withoutOverlapping();
}
