<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('shifts:send-tomorrow-reminders')
    ->dailyAt('18:00');

Schedule::command('shifts:send-unavailable-date-reminders')
    ->monthlyOn(23, '18:00')
    ->withoutOverlapping();
