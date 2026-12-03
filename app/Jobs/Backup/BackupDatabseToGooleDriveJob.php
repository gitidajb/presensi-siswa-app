<?php

namespace App\Jobs\Backup;

use App\Services\Backup\DatabaseBackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Pembungkus antrean untuk backup database. Jadwal harian TIDAK memakai job ini, melainkan
 * perintah "backup:database" (lihat BackupSchedule), karena backup bisa berjalan lebih lama dari
 * retry_after antrean (90 detik) dan akan dianggap macet oleh worker. Job ini hanya untuk dispatch manual.
 */
class BackupDatabseToGooleDriveJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function handle(DatabaseBackupService $service): void
    {
        Log::info('Backup database selesai', $service->run());
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Backup database GAGAL: ' . $e->getMessage());
    }
}