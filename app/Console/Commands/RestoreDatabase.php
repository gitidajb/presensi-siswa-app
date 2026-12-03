<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackupService;
use App\Services\Backup\DatabaseRestoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RestoreDatabase extends Command
{
    protected $signature = 'backup:restore
                            {file? : Nama file backup di Google Drive (lihat --list). Kosong = pilih dari daftar}
                            {--list : Tampilkan daftar backup di Google Drive lalu selesai}
                            {--latest : Pakai backup terbaru}
                            {--path= : Pulihkan dari file .sql.gz di server (tanpa Google Drive)}
                            {--fresh : Hapus SEMUA tabel lebih dulu, hasil persis sama dengan isi backup}
                            {--no-safety : Lewati backup pengaman database saat ini}
                            {--force : Lewati konfirmasi (untuk skrip)}';

    protected $description = 'Pulihkan database dari backup di Google Drive (atau file .sql.gz lokal). MENIMPA data yang ada.';

    public function handle(DatabaseRestoreService $restore, DatabaseBackupService $backup): int
    {
        $db = DB::connection()->getDatabaseName();

        if ($this->option('list')) {
            return $this->showList($restore);
        }

        /* ---- 1. Tentukan sumber file ---- */
        $downloaded = false;

        if ($path = $this->option('path')) {
            if (!is_file($path)) {
                $this->error("File tidak ditemukan: {$path}");

                return self::FAILURE;
            }

            $local = $path;
        } else {
            try {
                $files = $restore->listDriveBackups();
            } catch (\Throwable $e) {
                $this->error('Gagal membaca daftar backup dari Google Drive: ' . $e->getMessage());

                return self::FAILURE;
            }

            if (!$files) {
                $this->error('Tidak ada backup di Google Drive.');

                return self::FAILURE;
            }

            $picked = $this->pick($files);

            if (!$picked) {
                return self::FAILURE;
            }

            $this->info("Mengunduh {$picked['name']} ...");

            try {
                $local      = $restore->download($picked);
                $downloaded = true;
            } catch (\Throwable $e) {
                $this->error('Gagal mengunduh backup: ' . $e->getMessage());

                return self::FAILURE;
            }
        }

        $cleanup = function () use ($downloaded, $local) {
            if ($downloaded && is_file($local)) {
                @unlink($local);
            }
        };

        /* ---- 2. Periksa file sebelum menyentuh data ---- */
        try {
            $info = $restore->inspect($local);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            $cleanup();

            return self::FAILURE;
        }

        $this->line('');
        $this->line('File     : ' . basename($local));
        $this->line("Isi      : database `{$info['database']}`, {$info['tables']} tabel, {$info['rows']} baris");
        $this->line("Tujuan   : database `{$db}`");

        if ($info['database'] !== $db) {
            $this->warn("Nama database di backup (`{$info['database']}`) berbeda dengan database tujuan (`{$db}`).");
        }

        /* ---- 3. Konfirmasi ---- */
        if (!$this->option('force')) {
            $this->warn('Seluruh data di database tujuan akan DITIMPA dan semua pengguna harus login ulang.');

            if ($this->ask("Ketik nama database [{$db}] untuk melanjutkan") !== $db) {
                $this->error('Dibatalkan.');
                $cleanup();

                return self::FAILURE;
            }
        }

        /* ---- 4. Backup pengaman ---- */
        $safety = null;

        if (!$this->option('no-safety')) {
            $this->info('Membuat backup pengaman database saat ini ...');

            try {
                $r      = $backup->run(false);
                $dir    = rtrim((string) config('db_backup.local_path'), '/\\');
                $safety = $dir . DIRECTORY_SEPARATOR . 'pre-restore_' . $r['file'];

                rename($dir . DIRECTORY_SEPARATOR . $r['file'], $safety);

                $this->line("Backup pengaman: {$safety}");
            } catch (\Throwable $e) {
                $this->error('Backup pengaman gagal: ' . $e->getMessage());
                $this->line('Pemulihan dibatalkan. Gunakan --no-safety bila tetap ingin melanjutkan tanpa pengaman.');
                $cleanup();

                return self::FAILURE;
            }
        }

        /* ---- 5. Pulihkan (aplikasi masuk mode maintenance selama proses) ---- */
        $downByUs = false;

        if (!app()->isDownForMaintenance()) {
            $this->call('down', ['--retry' => 60]);
            $downByUs = true;
        }

        $started = microtime(true);

        try {
            $result = $restore->restore($local, (bool) $this->option('fresh'), fn ($t) => $this->line("  - tabel {$t}"));
        } catch (\Throwable $e) {
            Log::error('Pemulihan database GAGAL: ' . $e->getMessage(), ['exception' => $e]);
            $this->error('Pemulihan gagal: ' . $e->getMessage());
            $this->warn('Database mungkin sudah terpulihkan sebagian.');

            if ($safety) {
                $this->line("Kembalikan kondisi sebelumnya dengan:\n  php artisan backup:restore --path=\"{$safety}\" --fresh --force --no-safety");
            }

            return self::FAILURE;
        } finally {
            if ($downByUs) {
                $this->call('up');
            }

            $cleanup();
        }

        $seconds = round(microtime(true) - $started, 1);

        Log::info('Pemulihan database selesai', ['file' => basename($local)] + $result);

        $this->info("Selesai: {$result['tables']} tabel dipulihkan, {$result['statements']} perintah SQL, {$seconds} detik.");
        $this->line('Bila kode aplikasi lebih baru dari backup, jalankan: php artisan migrate --force');

        return self::SUCCESS;
    }

    protected function showList(DatabaseRestoreService $restore): int
    {
        try {
            $files = $restore->listDriveBackups();
        } catch (\Throwable $e) {
            $this->error('Gagal membaca daftar backup: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (!$files) {
            $this->warn('Belum ada backup di Google Drive.');

            return self::SUCCESS;
        }

        $this->table(
            ['No', 'Nama file', 'Tanggal', 'Ukuran'],
            array_map(fn ($f, $i) => [
                $i + 1,
                $f['name'],
                $f['at']->translatedFormat('l, d F Y H:i:s'),
                number_format($f['size'] / 1048576, 2) . ' MB',
            ], $files, array_keys($files))
        );

        return self::SUCCESS;
    }

    /** Pilih backup: argumen nama file, --latest, atau pilihan interaktif. */
    protected function pick(array $files): ?array
    {
        if ($name = $this->argument('file')) {
            foreach ($files as $f) {
                if ($f['name'] === $name) {
                    return $f;
                }
            }

            $this->error("Backup bernama \"{$name}\" tidak ditemukan. Lihat daftar dengan: php artisan backup:restore --list");

            return null;
        }

        if ($this->option('latest')) {
            return $files[0];
        }

        if (!$this->input->isInteractive()) {
            $this->error('Sebutkan nama file atau gunakan --latest.');

            return null;
        }

        $labels = array_map(
            fn ($f) => $f['name'] . '  (' . $f['at']->format('d-m-Y H:i') . ', ' . number_format($f['size'] / 1048576, 1) . ' MB)',
            $files
        );

        $chosen = $this->choice('Pilih backup yang akan dipulihkan', $labels, 0);

        return $files[array_search($chosen, $labels, true)] ?? null;
    }
}
