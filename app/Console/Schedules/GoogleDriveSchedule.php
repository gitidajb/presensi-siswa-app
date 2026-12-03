<?php

namespace App\Console\Schedules;

use Illuminate\Support\Facades\Schedule;

class GoogleDriveSchedule
{
    public static function register(): void
    {
        // Menjaga token tetap segar & memunculkan masalah koneksi di log sebelum ada yang mengunggah file.
        Schedule::command('google:status')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->name('google:status')
            ->description('Cek koneksi Google Drive');
    }
}