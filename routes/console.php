<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup otomatis tiap tengah malam; perintahnya sendiri memeriksa pengaturan (nonaktif/harian/mingguan)
Schedule::command('backup:run')->dailyAt('00:00');