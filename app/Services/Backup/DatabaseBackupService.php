<?php

namespace App\Services\Backup;

use App\Services\GoogleDriveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Backup database MySQL / MariaDB / PostgreSQL -> file .sql.gz -> Google Drive, dengan retensi N hari.
 *
 *  - MySQL: dump dibuat lewat PHP (PDO) sehingga tidak butuh mysqldump di server / container.
 *  - PostgreSQL: dump dibuat lewat `pg_dump` (wajib terpasang; path bisa diatur di config db_backup.pg_dump_path).
 *    File diberi header/footer yang sama dengan dump MySQL agar inspect() & restore tetap bisa membacanya.
 *  - Dump memakai snapshot konsisten (InnoDB) sehingga data antar tabel tetap sinkron walau aplikasi sedang dipakai.
 *  - Drive: satu folder datar <drive_path> (default "Backup_Database"), tanpa sub folder. Nama file:
 *    <database>_<tahun-bulan-hari>_<jam-menit-detik>.sql.gz
 *    contoh: Backup_Database/smart-school-id_2026-11-23_01-30-00.sql.gz
 *  - Retensi: setelah upload SUKSES, file backup lebih lama dari keep_days hari dihapus permanen (tidak lewat
 *    trash). Hanya file bernama persis pola di atas DAN bertanda appProperties milik aplikasi ini yang disentuh.
 */
class DatabaseBackupService
{
    /**
     * @return array{file:string,size:int,tables:int,rows:int,uploaded:bool,drive_url:?string,deleted_old:int}
     */
    public function run(bool $upload = true): array
    {
        $conn = DB::connection();

        if (!in_array($conn->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            throw new \RuntimeException('Backup hanya mendukung MySQL / MariaDB / PostgreSQL.');
        }

        $now    = Carbon::now();
        $dbName = $conn->getDatabaseName();
        $name   = sprintf('%s_%s.sql.gz', $dbName, $now->format('Y-m-d_H-i-s'));
        $dir    = rtrim((string) config('db_backup.local_path'), '/\\');

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Folder backup tidak dapat dibuat: {$dir}");
        }

        $this->pruneLocal($dir, $dbName, $now);

        $path  = $dir . DIRECTORY_SEPARATOR . $name;
        $stats = $conn->getDriverName() === 'pgsql' ? $this->dumpPostgres($path) : $this->dump($path);
        $size  = (int) filesize($path);

        $result = [
            'file'        => $name,
            'size'        => $size,
            'tables'      => $stats['tables'],
            'rows'        => $stats['rows'],
            'uploaded'    => false,
            'drive_url'   => null,
            'deleted_old' => 0,
        ];

        if (!$upload) {
            return $result;
        }

        // Bila upload gagal, file lokal DIBIARKAN (bukan hilang) dan dibersihkan otomatis setelah keep_days.
        $google   = app(GoogleDriveService::class);
        $folder   = trim((string) config('db_backup.drive_path'), '/');
        $folderId = $google->getOrCreatePath($folder);

        $uploaded = $google->uploadLargeFile($path, $name, 'application/gzip', $folderId, [
            'type'      => (string) config('db_backup.marker'),
            'database'  => $dbName,
            'backup_at' => $now->format('Y-m-d H:i:s'),
        ]);

        @unlink($path);

        $result['uploaded']  = true;
        $result['drive_url'] = $uploaded['url'] ?? null;

        // Pembersihan hanya setelah backup baru pasti tersimpan.
        try {
            $result['deleted_old'] = $this->pruneDrive($google, $dbName, $now);
        } catch (\Throwable $e) {
            report($e);   // gagal bersih-bersih tidak membatalkan backup yang sudah sukses
            Log::warning('Backup tersimpan, tetapi pembersihan backup lama di Drive gagal: ' . $e->getMessage());
        }

        return $result;
    }

    /* ------------------------------------------------------------------
     | Retensi
     * ------------------------------------------------------------------ */

    /** Hapus permanen backup di Drive yang tanggalnya lebih lama dari keep_days. Mengembalikan jumlah file dihapus. */
    protected function pruneDrive(GoogleDriveService $google, string $dbName, Carbon $now): int
    {
        $keep    = max(1, (int) config('db_backup.keep_days', 7));
        $cutoff  = $now->copy()->startOfDay()->subDays($keep - 1)->toDateString();   // tanggal tertua yang masih disimpan
        $pattern = '/^' . preg_quote($dbName, '/') . '_(\d{4}-\d{2}-\d{2})_\d{2}-\d{2}-\d{2}\.sql\.gz$/';

        $deleted = 0;
        $parents = [];

        foreach ($google->findByAppProperty('type', (string) config('db_backup.marker')) as $file) {
            if (!preg_match($pattern, (string) $file['name'], $m)) {
                continue;
            }

            if ($m[1] >= $cutoff) {
                continue;   // masih dalam masa simpan
            }

            $google->delete($file['id']);
            $deleted++;

            if (!empty($file['parents'][0])) {
                $parents[$file['parents'][0]] = true;
            }
        }

        // Folder bulan / tahun yang kosong ikut dibuang (hanya folder bernama angka).
        foreach (array_keys($parents) as $folderId) {
            $google->deleteEmptyFolderChain($folderId, 2);
        }

        return $deleted;
    }

    /** Bersihkan file backup lokal yang tertinggal (mis. upload gagal) setelah keep_days. */
    protected function pruneLocal(string $dir, string $dbName, Carbon $now): void
    {
        $keep    = max(1, (int) config('db_backup.keep_days', 7));
        $cutoff  = $now->copy()->startOfDay()->subDays($keep - 1)->toDateString();
        $pattern = '/^' . preg_quote($dbName, '/') . '_(\d{4}-\d{2}-\d{2})_\d{2}-\d{2}-\d{2}\.sql\.gz$/';

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.sql.gz') ?: [] as $file) {
            if (preg_match($pattern, basename($file), $m) && $m[1] < $cutoff) {
                @unlink($file);
            }
        }
    }

    /* ------------------------------------------------------------------
     | Dump
     * ------------------------------------------------------------------ */

    /** @return array{tables:int,rows:int} */
    protected function dump(string $path): array
    {
        $conn   = DB::connection();
        $pdo    = $conn->getPdo();
        $dbName = $conn->getDatabaseName();
        $chunk  = max(50, (int) config('db_backup.chunk_rows', 500));
        $skip   = array_map('strtolower', (array) config('db_backup.exclude_data', []));

        $gz = gzopen($path, 'wb6');

        if (!$gz) {
            throw new \RuntimeException("File backup tidak dapat dibuat: {$path}");
        }

        $tables = 0;
        $rows   = 0;

        try {
            // Snapshot konsisten: semua tabel dibaca pada satu titik waktu yang sama.
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

            gzwrite($gz, "-- Backup database `{$dbName}`\n-- Dibuat: " . Carbon::now()->toDateTimeString() . "\n\n");
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            foreach ($conn->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
                $table = (string) array_values((array) $row)[0];
                $tables++;

                $create = (array) $conn->select("SHOW CREATE TABLE `{$table}`")[0];

                gzwrite($gz, "-- Tabel `{$table}`\nDROP TABLE IF EXISTS `{$table}`;\n" . $create['Create Table'] . ";\n\n");

                if (in_array(strtolower($table), $skip, true)) {
                    continue;
                }

                $rows += $this->dumpRows($gz, $conn, $pdo, $table, $chunk);
            }

            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n\n-- Selesai: {$tables} tabel, {$rows} baris\n");
        } finally {
            try {
                $pdo->exec('COMMIT');
            } catch (\Throwable $e) {
                // koneksi sudah putus: tidak ada yang perlu di-commit
            }

            gzclose($gz);
        }

        if (!is_file($path) || filesize($path) < 100) {
            throw new \RuntimeException('File backup kosong / tidak valid.');
        }

        return ['tables' => $tables, 'rows' => $rows];
    }

    /** Tulis INSERT semua baris satu tabel. Memakai keyset (per primary key) agar tetap cepat di tabel besar. */
    protected function dumpRows($gz, $conn, \PDO $pdo, string $table, int $chunk): int
    {
        $pkCols = array_map(
            fn ($k) => (string) ((array) $k)['Column_name'],
            $conn->select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'")
        );

        $keyset = count($pkCols) === 1 ? $pkCols[0] : null;
        $order  = $pkCols ? ' ORDER BY ' . implode(', ', array_map(fn ($c) => "`{$c}`", $pkCols)) : '';

        $total  = 0;
        $last   = null;
        $offset = 0;

        while (true) {
            if ($keyset) {
                $where = $last !== null ? " WHERE `{$keyset}` > " . $pdo->quote((string) $last) : '';
                $sql   = "SELECT * FROM `{$table}`{$where}{$order} LIMIT {$chunk}";
            } else {
                $sql = "SELECT * FROM `{$table}`{$order} LIMIT {$chunk} OFFSET {$offset}";
            }

            $batch = $conn->select($sql);

            if (!$batch) {
                break;
            }

            $first   = (array) $batch[0];
            $columns = implode(',', array_map(fn ($c) => "`{$c}`", array_keys($first)));
            $values  = [];

            foreach ($batch as $r) {
                $values[] = '(' . implode(',', array_map(fn ($v) => $this->sqlValue($pdo, $v), (array) $r)) . ')';
            }

            gzwrite($gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n" . implode(",\n", $values) . ";\n");

            $total += count($batch);
            $offset += $chunk;

            if ($keyset) {
                $last = ((array) end($batch))[$keyset];
            }

            if (count($batch) < $chunk) {
                break;
            }
        }

        gzwrite($gz, "\n");

        return $total;
    }

    protected function sqlValue(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $value = (string) $value;

        // Data biner (bukan UTF-8 valid) ditulis sebagai literal heksadesimal agar tidak rusak.
        if ($value !== '' && !mb_check_encoding($value, 'UTF-8')) {
            return '0x' . bin2hex($value);
        }

        return $pdo->quote($value);
    }

    /**
     * Dump PostgreSQL lewat pg_dump (satu transaksi = snapshot konsisten), dikompres ke .sql.gz.
     * Diberi header/footer yang sama dengan dump MySQL.
     *
     * @return array{tables:int,rows:int}
     */
    protected function dumpPostgres(string $path): array
    {
        $conn   = DB::connection();
        $cfg    = $conn->getConfig();
        $dbName = $conn->getDatabaseName();
        $bin    = (string) config('db_backup.pg_dump_path', 'pg_dump');

        $cmd = [
            $bin, '--no-owner', '--no-privileges', '--clean', '--if-exists',
            '--host', (string) ($cfg['host'] ?? '127.0.0.1'),
            '--port', (string) ($cfg['port'] ?? 5432),
            '--username', (string) ($cfg['username'] ?? ''),
            '--dbname', $dbName,
        ];

        foreach ((array) config('db_backup.exclude_data', []) as $table) {
            $cmd[] = '--exclude-table-data=' . $table;
        }

        $errFile = tempnam(sys_get_temp_dir(), 'pgdump_err_');
        $env     = array_merge(getenv() ?: [], ['PGPASSWORD' => (string) ($cfg['password'] ?? '')]);
        $proc    = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['file', $errFile, 'w']], $pipes, null, $env);

        if (!is_resource($proc)) {
            @unlink($errFile);
            throw new \RuntimeException("pg_dump tidak dapat dijalankan ({$bin}). Pastikan postgresql-client terpasang.");
        }

        $gz = gzopen($path, 'wb6');

        if (!$gz) {
            proc_close($proc);
            @unlink($errFile);
            throw new \RuntimeException("File backup tidak dapat dibuat: {$path}");
        }

        try {
            gzwrite($gz, "-- Backup database `{$dbName}`\n-- Dibuat: " . Carbon::now()->toDateTimeString() . "\n\n");

            while (!feof($pipes[1])) {
                $chunk = fread($pipes[1], 1048576);

                if ($chunk === false) {
                    break;
                }

                if ($chunk !== '') {
                    gzwrite($gz, $chunk);
                }
            }

            fclose($pipes[1]);
            $exit = proc_close($proc);

            if ($exit !== 0) {
                throw new \RuntimeException('pg_dump gagal: ' . trim((string) @file_get_contents($errFile)));
            }

            $tables = (int) $conn->selectOne(
                "SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = current_schema() AND table_type = 'BASE TABLE'"
            )->c;
            $rows = (int) $conn->selectOne('SELECT COALESCE(SUM(n_live_tup), 0) AS c FROM pg_stat_user_tables')->c;   // perkiraan

            gzwrite($gz, "\n-- Selesai: {$tables} tabel, {$rows} baris\n");
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($path);
            @unlink($errFile);

            throw $e;
        }

        gzclose($gz);
        @unlink($errFile);

        return ['tables' => $tables, 'rows' => $rows];
    }
}
