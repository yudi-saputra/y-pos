<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup database harian (docs/04-ARCHITECTURE.md §7–8). Butuh cron di server:
//   * * * * * cd /var/www/ypos && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('ypos:backup-db')
    ->dailyAt('01:15')
    ->withoutOverlapping()
    ->onOneServer();
