<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('error-log:prune --days=60')->weekly();

// Activity Log mencatat semua transaksi; hapus entri lebih tua dari config activitylog.clean_after_days (365 hari).
// --force wajib: tanpa itu perintah meminta konfirmasi di APP_ENV=production dan gagal di cron.
Schedule::command('activitylog:clean --force')->weekly();

// Support Service: tagih di awal periode (tanggal 1) dan pengingat perpanjangan kontrak.
Schedule::command('service:activate-periods')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('service:renewal-reminders')->dailyAt('07:00')->withoutOverlapping();

// Pengecekan harian invoice mendekati atau melewati jatuh tempo, email ringkasan ke Finance (SRS 3.12).
Schedule::command('invoice:due-reminders')->dailyAt('07:00')->withoutOverlapping();
