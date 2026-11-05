<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('booking:send-alerts')->dailyAt('08:00');
Schedule::command('checkinnao:send-inactivity-reminders')->weeklyOn(0, '08:00');
Schedule::command('notifications:send-unread-emails')->hourly();
Schedule::command('places:send-milestones')->dailyAt('08:00');

// Telegram — tổng hợp tương tác cộng đồng & nhắc booking chờ xác nhận quá hạn
Schedule::command('telegram:community-digest')->hourly()->withoutOverlapping();
Schedule::command('telegram:pending-bookings')->hourly()->withoutOverlapping();
