<?php

namespace App\Console\Schedules;

use Illuminate\Support\Facades\Schedule;

class BackupSchedule
{
    public static function register(): void
    {
        // Backup database harian (dini hari) -> Google Drive, simpan 7 hari. Jam & lama simpan: config/db_backup.php.
        // Memakai command (bukan job antrean): backup bisa lebih lama dari retry_after antrean (90 detik).
        Schedule::command('backup:database')
            ->dailyAt((string) config('db_backup.time', '01:30'))
            ->withoutOverlapping()
            ->runInBackground()
            ->name('backup:database')
            ->description('Backup database ke Google Drive');
    }
}