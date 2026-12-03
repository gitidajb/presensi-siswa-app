<?php

namespace App\Console\Commands;

use App\Services\GoogleDriveService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GoogleDriveStatus extends Command
{
    protected $signature = 'google:status';

    protected $description = 'Cek koneksi Google Drive (memperbarui token bila perlu). Dijadwalkan harian agar refresh token tidak dianggap tidak terpakai.';

    public function handle(GoogleDriveService $google): int
    {
        try {
            $info = $google->ping();
        } catch (\Throwable $e) {
            Log::error('Google Drive TIDAK terhubung: ' . $e->getMessage());
            $this->error('Google Drive tidak terhubung: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Terhubung sebagai ' . ($info['email'] ?? '-') . ' (' . ($info['name'] ?? '-') . ')');

        return self::SUCCESS;
    }
}