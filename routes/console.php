<?php

use Illuminate\Support\Facades\Schedule;

/*
| Runs from the cPanel cron job, once a minute:
|   cd /home1/sa1792a1/public_html && php artisan schedule:run
|
| Shared hosting has no background worker, so the scheduler sends the queued
| emails every minute and stops when the queue is empty.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping()
    ->name('send-queued-emails');
