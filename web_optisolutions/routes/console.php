<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Order matters: sentiment first (reviews whose live analysis failed would otherwise
// stay pending), then issue categories, then the daily recurring-complaint check.
Schedule::command('feedback:analyze')->hourly()->withoutOverlapping();
Schedule::command('issues:analyze')->hourlyAt(20)->withoutOverlapping();
Schedule::command('issues:recurring --notify')->dailyAt('07:00')->timezone('Asia/Manila')->withoutOverlapping();

// Emails patients ~30 minutes before their visit asking them to confirm they are coming.
Schedule::command('visits:send-reminders')->everyMinute()->withoutOverlapping();