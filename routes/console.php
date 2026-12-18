<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat kontrak yang akan berakhir, setiap hari pukul 07.00
Schedule::command('hrms:contract-reminders')->dailyAt('07:00');
