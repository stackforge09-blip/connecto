<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('privacy:purge-inquiry-data')->daily();
Schedule::command('subscriptions:notify')->dailyAt('09:00')->withoutOverlapping(15);
