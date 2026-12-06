<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Cadangan harian berjalan tanpa campur tangan admin desa. Berkas disimpan
 * di storage/app/cadangan dan hanya dapat diunduh dari halaman Pengaturan
 * oleh Admin Desa.
 */
Schedule::command('dasawisma:cadangan --keep=14')
    ->dailyAt('23:30')
    ->withoutOverlapping()
    ->onOneServer();
