<?php

use Illuminate\Support\Facades\Schedule;

/*
| Runs from the Hostinger cron job, once a minute:
|   cd /home/USER/domains/hennabox.shop/public_html && php artisan schedule:run
|
| Shared hosting has no background worker, so the scheduler sends the queued
| emails every minute and stops when the queue is empty.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping()
    ->name('send-queued-emails');
