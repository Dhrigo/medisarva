<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily queue reset at midnight
Schedule::command('queue:reset-daily')
    ->daily()
    ->at('00:01')
    ->description('Reset daily queue numbers at midnight');

// // Schedule license key check every 10 minutes
// Schedule::command('license:check')
//     ->everyTenMinutes()
//     ->description('Check license key validity with license server every 10 minutes');

// Schedule license key check at midnight
Schedule::command('license:check')
    ->daily()
    ->at('00:00')
    ->description('Check license key validity with license server');
