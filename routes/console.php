<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cek setiap jam; pengiriman ke masing-masing admin tetap dibatasi minimal jeda 5 jam sekali
Schedule::command('care:send-wa-digest')->hourly();
