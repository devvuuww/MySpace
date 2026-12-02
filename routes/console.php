<?php

use Illuminate\Support\Facades\Schedule;

// For hosting later, the cron line is: * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1

// 1. Send classroom check-in reminders every minute (timezone Asia/Jakarta)
Schedule::command('emails:check-in-reminders')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

// 2. Flag approved classroom bookings where start_time + 30m has passed without check-in
Schedule::command('bookings:flag-no-shows')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

// 3. Dispatch GA daily morning recap email at 08:00 Asia/Jakarta on weekdays (RecapService also checks holidays)
Schedule::command('emails:daily-recap')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->weekdays();

// 4. Expire past blacklists daily in Asia/Jakarta
Schedule::command('blacklists:expire')
    ->daily()
    ->timezone('Asia/Jakarta');
