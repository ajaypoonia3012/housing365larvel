<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('crm:generate-rent-charges')->monthlyOn(1, '02:00');
Schedule::command('crm:send-reminders')->dailyAt('09:00');
Schedule::command('crm:sync-mailbox')->everyFiveMinutes()->withoutOverlapping();
