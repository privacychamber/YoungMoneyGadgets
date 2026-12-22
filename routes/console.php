<?php

use Illuminate\Support\Facades\Schedule;

// cPanel cron runs: * * * * * cd /home/USER/youngmoney && /PATH/TO/php artisan schedule:run >> storage/logs/cron.log 2>&1
Schedule::command('ym:expire-reservations')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('queue:work database --stop-when-empty --max-jobs=10 --max-time=40 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
