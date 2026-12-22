<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sources:refresh')
    ->dailyAt('02:00')
    ->timezone('Europe/Moscow')
    ->withoutOverlapping(180)
    ->appendOutputTo(storage_path('logs/sources-refresh.log'));

Schedule::command('blog:sync-max --pages=2')
    ->dailyAt('03:00')
    ->timezone('Europe/Moscow')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/blog-sync-max.log'));

Schedule::command('metrika:refresh-live-pickers')
    ->everyTwoMinutes()
    ->timezone('Europe/Moscow')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/metrika-live-pickers.log'));

Schedule::command('notifications:process --sync')
    ->dailyAt('10:15')
    ->timezone('Europe/Moscow')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/notifications-process.log'));

Schedule::command('notifications:send-queued')
    ->everyMinute()
    ->timezone('Europe/Moscow')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/notifications-send-queued.log'));
