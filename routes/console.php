<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule Daily Highlights Digest to Telegram Marketing Channel every day at 20:00 (VN time)
Schedule::command('telegram:send-digest')->dailyAt('20:00')->timezone('Asia/Ho_Chi_Minh');
