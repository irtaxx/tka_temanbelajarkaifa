<?php

use App\Services\AttemptService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('ujian:finalisasi', function (AttemptService $service) {
    $n = $service->finalizeExpired();
    $this->info("$n sesi ujian yang waktunya habis telah dikumpulkan otomatis.");
})->purpose('Kumpulkan otomatis sesi ujian yang waktunya sudah habis');

// cPanel Cron Job: * * * * * cd /home/USER/tka && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('ujian:finalisasi')->everyMinute()->withoutOverlapping();
