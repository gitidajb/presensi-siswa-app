<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database
                            {--no-upload : Hanya buat file backup di server, tidak diunggah ke Google Drive}';

    protected $description = 'Backup database ke file .sql.gz lalu unggah ke Google Drive; backup lebih lama dari DB_BACKUP_KEEP_DAYS (default 7) hari dihapus permanen';

    public function handle(DatabaseBackupService $service): int
    {
        try {
            $r = $service->run(!$this->option('no-upload'));
        } catch (\Throwable $e) {
            Log::error('Backup database GAGAL: ' . $e->getMessage(), ['exception' => $e]);
            $this->error('Backup gagal: ' . $e->getMessage());

            return self::FAILURE;
        }

        Log::info('Backup database selesai', $r);

        $this->table(
            ['File', 'Ukuran', 'Tabel', 'Baris', 'Di Drive', 'Backup lama dihapus'],
            [[
                $r['file'],
                number_format($r['size'] / 1048576, 2) . ' MB',
                $r['tables'],
                $r['rows'],
                $r['uploaded'] ? 'ya' : 'tidak',
                $r['deleted_old'],
            ]]
        );

        return self::SUCCESS;
    }
}
