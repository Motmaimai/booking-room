<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chạy lệnh quét booking hằng ngày vào lúc 8h00 sáng
Schedule::command('booking:send-alerts')->dailyAt('08:00');
Schedule::command('checkinnao:send-inactivity-reminders')->weeklyOn(0, '08:00');
