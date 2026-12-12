<?php

// routes/console.php
declare(strict_types=1);
use App\Jobs\HolidayAlertJob;
use App\Jobs\WeeklyReminderJob;
use Illuminate\Support\Facades\Schedule;

// 1. Weekly Reminder Job: Every Thursday at 3:00 PM (15:00)
Schedule::job(new WeeklyReminderJob)
    ->weekly()
    ->thursdays()
    ->at('15:00')
    ->timezone('Africa/Cairo');
// 2. Holiday Alert Job: Daily at 8:00 AM
Schedule::job(new HolidayAlertJob)
    ->dailyAt('08:00')
    ->timezone('Africa/Cairo');
// 3. Send scheduled notifications whose time has come
Schedule::command('notifications:dispatch-due')
    ->everyMinute()
    ->withoutOverlapping();
// 4. Re-subscribe any device that missed the topic subscription
Schedule::command('devices:subscribe-topic')
    ->weekly()
    ->sundays()
    ->at('03:30')
    ->timezone('Africa/Cairo');
// 5. delete devices inactive for 60 days, with their notification events
Schedule::command('devices:prune-inactive')
    ->dailyAt('04:10')
    ->timezone('Africa/Cairo')
    ->withoutOverlapping();
