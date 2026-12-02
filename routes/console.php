<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('backup:clean')->dailyAt('01:00');
Schedule::command('backup:run')->dailyAt('01:30');
// DEPLOY NOTE (Linux): crontab ->  * * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
// DEPLOY NOTE (Windows): Task Scheduler, every minute: php.exe C:\inetpub\app\artisan schedule:run
